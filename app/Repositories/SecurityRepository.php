<?php

require_once __DIR__ . '/../Core/Database.php';

/**
 * Repositorio de la capa de seguridad.
 *
 * Todas las consultas son preparadas/parametrizadas (SQLi-safe). Da acceso
 * a sesiones activas, intentos de login, tokens "Recordarme" y eventos de
 * auditoria. Las columnas se crean en la migracion 007.
 */
class SecurityRepository
{
    private mysqli $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->connection();
    }

    // ---------------------------------------------------------------
    // Sesiones activas (auth_sessions)
    // ---------------------------------------------------------------

    public function sesionActivaGuardar(
        int $idUsuario,
        string $tokenHash,
        string $ip,
        string $userAgent,
        string $dispositivo,
        string $ahora,
        string $expiraEn
    ): void {
        $stmt = $this->conn->prepare(
            "INSERT INTO auth_sessions
               (token_hash, id_usuario, ip, user_agent, dispositivo, creada_en, ultima_actividad, expira_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
               id_usuario = VALUES(id_usuario),
               ip = VALUES(ip),
               user_agent = VALUES(user_agent),
               dispositivo = VALUES(dispositivo),
               ultima_actividad = VALUES(ultima_actividad),
               expira_en = VALUES(expira_en),
               revocada = 0"
        );
        $stmt->bind_param(
            'sissssss',
            $tokenHash,
            $idUsuario,
            $ip,
            $userAgent,
            $dispositivo,
            $ahora,
            $ahora,
            $expiraEn
        );
        $stmt->execute();
        $stmt->close();
    }

    public function sesionActivaBuscar(string $tokenHash): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, id_usuario, ip, user_agent, dispositivo, creada_en,
                    ultima_actividad, expira_en, revocada
               FROM auth_sessions WHERE token_hash = ? LIMIT 1"
        );
        $stmt->bind_param('s', $tokenHash);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ?: null;
    }

    public function sesionActivaTocar(int $id, string $ahora, string $expiraEn): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE auth_sessions SET ultima_actividad = ?, expira_en = ? WHERE id = ?"
        );
        $stmt->bind_param('ssi', $ahora, $expiraEn, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function sesionActivaRevocar(int $id): void
    {
        $stmt = $this->conn->prepare("UPDATE auth_sessions SET revocada = 1 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }

    public function sesionesActivasPorUsuario(int $idUsuario): array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, ip, dispositivo, ultima_actividad, expira_en, revocada
               FROM auth_sessions WHERE id_usuario = ? ORDER BY ultima_actividad DESC"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $filas;
    }

    /**
     * true si el usuario ya tiene registrado un inicio desde esta
     * combinacion IP + User-Agent (dispositivo/navegador conocido).
     */
    public function dispositivoConocido(int $idUsuario, string $ip, string $userAgent): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT 1 FROM auth_sessions WHERE id_usuario = ? AND ip = ? AND user_agent = ? LIMIT 1"
        );
        $stmt->bind_param('iss', $idUsuario, $ip, $userAgent);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_row() !== null;
        $stmt->close();

        return $existe;
    }

    /**
     * Revoca TODAS las sesiones de un usuario excepto la actual.
     */
    public function sesionesRevocarTodasMenos(int $idUsuario, ?int $exceptoId = null): void
    {
        if ($exceptoId !== null) {
            $stmt = $this->conn->prepare(
                "UPDATE auth_sessions SET revocada = 1 WHERE id_usuario = ? AND id <> ?"
            );
            $stmt->bind_param('ii', $idUsuario, $exceptoId);
        } else {
            $stmt = $this->conn->prepare("UPDATE auth_sessions SET revocada = 1 WHERE id_usuario = ?");
            $stmt->bind_param('i', $idUsuario);
        }
        $stmt->execute();
        $stmt->close();
    }

    /**
     * Limpia filas de auth_sessions que ya expiraron y los desechos
     * revocados viejos (7 dias de retencion para auditoria).
     */
    public function sesionesActivasLimpiar(): void
    {
        $this->conn->query(
            "DELETE FROM auth_sessions WHERE expira_en < NOW()"
        );
        $this->conn->query(
            "DELETE FROM auth_sessions
              WHERE revocada = 1 AND ultima_actividad < NOW() - INTERVAL 7 DAY"
        );
    }

    // ---------------------------------------------------------------
    // Rate limiting (login_attempts) - bucket por cuenta y por IP
    // ---------------------------------------------------------------

    public function intentosRegistrar(string $bucket, int $ventanaSegundos, string $ahora): int
    {
        // Reinicia la ventana si ya caduco.
        $this->conn->query(
            "DELETE FROM login_attempts WHERE ventana_desde < (NOW() - INTERVAL "
            . (int) $ventanaSegundos . ' SECOND)'
        );

        $stmt = $this->conn->prepare(
            "INSERT INTO login_attempts (bucket, contador, ventana_desde)
             VALUES (?, 1, NOW())
             ON DUPLICATE KEY UPDATE contador = contador + 1"
        );
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
        $stmt->close();

        return $this->intentosContar($bucket, $ventanaSegundos);
    }

    public function intentosContar(string $bucket, int $ventanaSegundos): int
    {
        $stmt = $this->conn->prepare(
            "SELECT contador FROM login_attempts
              WHERE bucket = ?
                AND ventana_desde >= (NOW() - INTERVAL ? SECOND)
              LIMIT 1"
        );
        $stmt->bind_param('si', $bucket, $ventanaSegundos);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ? (int) $fila['contador'] : 0;
    }

    public function intentosLimpiar(string $bucket): void
    {
        $stmt = $this->conn->prepare("DELETE FROM login_attempts WHERE bucket = ?");
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
        $stmt->close();
    }

    // ---------------------------------------------------------------
    // Tokens "Recordarme" (remember_tokens)
    // ---------------------------------------------------------------

    public function rememberCrear(int $idUsuario, string $selector, string $tokenHash, string $expiraEn): void
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO remember_tokens (id_usuario, selector, token_hash, creado_en, expira_en)
             VALUES (?, ?, ?, NOW(), ?)"
        );
        $stmt->bind_param('isss', $idUsuario, $selector, $tokenHash, $expiraEn);
        $stmt->execute();
        $stmt->close();
    }

    public function rememberBuscarPorSelector(string $selector): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, id_usuario, token_hash, expira_en, revocado
               FROM remember_tokens WHERE selector = ? LIMIT 1"
        );
        $stmt->bind_param('s', $selector);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ?: null;
    }

    /**
     * Rotacion: al usar un token se cambia su hash (single-use) y se
     * renueva la vigencia. Detecta reuso/robo en la capa de servicio.
     */
    public function rememberRotar(int $id, string $nuevoHash, string $expiraEn): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE remember_tokens SET token_hash = ?, usado_en = NOW(), expira_en = ? WHERE id = ?"
        );
        $stmt->bind_param('ssi', $nuevoHash, $expiraEn, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function rememberRevocar(int $id): void
    {
        $stmt = $this->conn->prepare("UPDATE remember_tokens SET revocado = 1 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }

    public function rememberRevocarPorUsuario(int $idUsuario): void
    {
        $stmt = $this->conn->prepare("UPDATE remember_tokens SET revocado = 1 WHERE id_usuario = ?");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    // ---------------------------------------------------------------
    // Auditoria (security_events)
    // ---------------------------------------------------------------

    public function eventoRegistrar(?int $idUsuario, string $evento, string $detalle = ''): void
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO security_events (id_usuario, evento, detalle, ip, user_agent, creado_en)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
        $detalle = substr($detalle, 0, 255);
        $stmt->bind_param('issss', $idUsuario, $evento, $detalle, $ip, $ua);
        $stmt->execute();
        $stmt->close();
    }

    // ---------------------------------------------------------------
    // Estado de la cuenta (usuarios)
    // ---------------------------------------------------------------

    public function usuarioIdPorCorreo(string $correo): ?int
    {
        $stmt = $this->conn->prepare("SELECT id FROM usuarios WHERE correo = ? LIMIT 1");
        $stmt->bind_param('s', $correo);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ? (int) $fila['id'] : null;
    }

    /**
     * Datos de sesion del usuario en el mismo formato que entrega
     * AuthService::formatearUsuarioSesion (sin el hash de contrasena).
     */
    public function usuarioDatosSesion(int $idUsuario): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT u.id, u.nombre, u.apellido, u.correo, u.telefono, r.nom_rol
               FROM usuarios u
               INNER JOIN rol r ON u.id_rol = r.id
              WHERE u.id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ?: null;
    }

    public function usuarioFallosIncrementar(int $idUsuario): void
    {
        $stmt = $this->conn->prepare("UPDATE usuarios SET fallos_login = fallos_login + 1 WHERE id = ?");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function usuarioBloquear(int $idUsuario, string $bloqueadoHasta): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE usuarios SET fallos_login = 0, bloqueado_hasta = ? WHERE id = ?"
        );
        $stmt->bind_param('si', $bloqueadoHasta, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function usuarioDesbloquear(int $idUsuario): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE usuarios SET fallos_login = 0, bloqueado_hasta = NULL WHERE id = ?"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function usuarioMarcarContrasenaCambiada(int $idUsuario): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE usuarios SET contrasena_cambiada_en = NOW(), fallos_login = 0, bloqueado_hasta = NULL WHERE id = ?"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    // ---------------------------------------------------------------
    // Google OAuth 2.0 (Fase 7)
    // ---------------------------------------------------------------

    public function usuarioIdRol(string $nomRol): ?int
    {
        $stmt = $this->conn->prepare("SELECT id FROM rol WHERE nom_rol = ? LIMIT 1");
        $stmt->bind_param('s', $nomRol);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ? (int) $fila['id'] : null;
    }

    public function usuarioIdPorGoogle(string $googleId): ?int
    {
        $stmt = $this->conn->prepare("SELECT id FROM usuarios WHERE google_id = ? LIMIT 1");
        $stmt->bind_param('s', $googleId);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ? (int) $fila['id'] : null;
    }

    public function usuarioVincularGoogle(int $idUsuario, string $googleId): void
    {
        $stmt = $this->conn->prepare("UPDATE usuarios SET google_id = ? WHERE id = ?");
        $stmt->bind_param('si', $googleId, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function usuarioCrearConGoogle(string $googleId, string $nombre, string $apellido, string $correo, int $idRol): int
    {
        $hash = password_hash('dachi-google-' . bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        $telefono = '';
        $stmt = $this->conn->prepare(
            "INSERT INTO usuarios (id_rol, nombre, apellido, correo, `contraseña`, telefono, google_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('issssss', $idRol, $nombre, $apellido, $correo, $hash, $telefono, $googleId);
        $stmt->execute();
        $id = (int) $this->conn->insert_id;
        $stmt->close();

        return $id;
    }

    public function usuarioEstado(int $idUsuario): ?string
    {
        $stmt = $this->conn->prepare("SELECT estado FROM usuarios WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $fila ? (string) $fila['estado'] : null;
    }
}