<?php

require_once __DIR__ . '/../Core/Database.php';
require_once __DIR__ . '/Cifrado.php';
require_once __DIR__ . '/Totp.php';

/**
 * Autenticacion multifactor (TOTP + codigos de respaldo).
 *
 * - El secreto TOTP se guarda cifrado (AES-256-GCM) en usuarios.mfa_secret.
 * - Los codigos de respaldo se guardan como password_hash (un solo uso).
 * - El login queda en estado "pendiente" hasta validar el segundo factor
 *   (ver public/api/auth.php, accion mfa_verificar).
 * - Los roles listados en security.php ['mfa']['roles_obligatorios']
 *   deben activar MFA antes de usar el sistema.
 */
final class MfaService
{
    public const SESION_PENDIENTE = '__dachi_mfa_pendiente';
    private const SESION_ENROLAMIENTO = '__dachi_mfa_enrolamiento';
    private const MAX_INTENTOS = 5;
    private const VIGENCIA_PENDIENTE = 300; // 5 minutos para escribir el codigo

    private mysqli $conn;

    public function __construct(?mysqli $conn = null)
    {
        $this->conn = $conn ?? Database::getInstance()->connection();
    }

    // ---------------------------------------------------------------
    // Estado
    // ---------------------------------------------------------------

    public function estaHabilitado(int $idUsuario): bool
    {
        $fila = $this->fila($idUsuario);
        return $fila !== null && (int) $fila['mfa_habilitado'] === 1 && !empty($fila['mfa_secret']);
    }

    public function codigosRestantes(int $idUsuario): int
    {
        $fila = $this->fila($idUsuario);
        $lista = json_decode((string) ($fila['mfa_recovery'] ?? '[]'), true);
        return is_array($lista) ? count($lista) : 0;
    }

    public static function rolObligatorio(string $rol): bool
    {
        $config = SecurityBootstrap::config();
        $roles = $config['mfa']['roles_obligatorios'] ?? [];
        $rol = strtolower(trim($rol)) === 'admin' ? 'administrador' : strtolower(trim($rol));
        return in_array($rol, $roles, true);
    }

    // ---------------------------------------------------------------
    // Enrolamiento
    // ---------------------------------------------------------------

    /** Genera (o reutiliza) el secreto pendiente de confirmar en la sesion. */
    public function secretoEnrolamiento(): string
    {
        $pendiente = $_SESSION[self::SESION_ENROLAMIENTO] ?? null;
        if (is_array($pendiente) && ($pendiente['expira'] ?? 0) > time()) {
            return (string) $pendiente['secreto'];
        }
        $secreto = Totp::generarSecreto();
        $_SESSION[self::SESION_ENROLAMIENTO] = ['secreto' => $secreto, 'expira' => time() + 900];
        return $secreto;
    }

    /**
     * Confirma el enrolamiento con un codigo de la app. Devuelve los codigos
     * de respaldo en claro (se muestran UNA sola vez) o null si falla.
     */
    public function confirmarEnrolamiento(int $idUsuario, string $codigo): ?array
    {
        $pendiente = $_SESSION[self::SESION_ENROLAMIENTO] ?? null;
        if (!is_array($pendiente) || ($pendiente['expira'] ?? 0) < time()) {
            return null;
        }
        $paso = Totp::verificar((string) $pendiente['secreto'], $codigo);
        if ($paso === null) {
            return null;
        }

        [$claros, $hashes] = $this->nuevosCodigosRespaldo();
        $secretoCifrado = Cifrado::cifrar((string) $pendiente['secreto']);
        $recovery = json_encode($hashes);

        $stmt = $this->conn->prepare(
            "UPDATE usuarios
                SET mfa_secret = ?, mfa_habilitado = 1, mfa_recovery = ?, mfa_ultimo_paso = ?, mfa_activado_en = NOW()
              WHERE id = ?"
        );
        $stmt->bind_param('ssii', $secretoCifrado, $recovery, $paso, $idUsuario);
        $stmt->execute();
        $stmt->close();

        unset($_SESSION[self::SESION_ENROLAMIENTO]);
        $this->auditar($idUsuario, 'mfa_activado', 'Verificacion en dos pasos activada');
        return $claros;
    }

    public function desactivar(int $idUsuario): void
    {
        $stmt = $this->conn->prepare(
            "UPDATE usuarios
                SET mfa_secret = NULL, mfa_habilitado = 0, mfa_recovery = NULL, mfa_ultimo_paso = NULL, mfa_activado_en = NULL
              WHERE id = ?"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $stmt->close();
        $this->auditar($idUsuario, 'mfa_desactivado', 'Verificacion en dos pasos desactivada');
    }

    public function regenerarCodigos(int $idUsuario): array
    {
        [$claros, $hashes] = $this->nuevosCodigosRespaldo();
        $recovery = json_encode($hashes);
        $stmt = $this->conn->prepare("UPDATE usuarios SET mfa_recovery = ? WHERE id = ? AND mfa_habilitado = 1");
        $stmt->bind_param('si', $recovery, $idUsuario);
        $stmt->execute();
        $stmt->close();
        $this->auditar($idUsuario, 'mfa_codigos', 'Codigos de respaldo regenerados');
        return $claros;
    }

    // ---------------------------------------------------------------
    // Verificacion (login y acciones sensibles)
    // ---------------------------------------------------------------

    /**
     * Verifica un codigo TOTP o un codigo de respaldo (que se consume).
     */
    public function verificarCodigo(int $idUsuario, string $codigo): bool
    {
        $fila = $this->fila($idUsuario);
        if ($fila === null || (int) $fila['mfa_habilitado'] !== 1) {
            return false;
        }
        $codigo = trim($codigo);

        $secreto = Cifrado::descifrar((string) $fila['mfa_secret']);
        if ($secreto !== null && $secreto !== '') {
            $ultimo = $fila['mfa_ultimo_paso'] !== null ? (int) $fila['mfa_ultimo_paso'] : null;
            $paso = Totp::verificar($secreto, $codigo, $ultimo);
            if ($paso !== null) {
                $stmt = $this->conn->prepare("UPDATE usuarios SET mfa_ultimo_paso = ? WHERE id = ?");
                $stmt->bind_param('ii', $paso, $idUsuario);
                $stmt->execute();
                $stmt->close();
                return true;
            }
        }

        // Codigo de respaldo: formato XXXX-XXXX.
        $normalizado = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo) ?? '');
        if (strlen($normalizado) !== 8) {
            return false;
        }
        $hashes = json_decode((string) ($fila['mfa_recovery'] ?? '[]'), true);
        if (!is_array($hashes)) {
            return false;
        }
        foreach ($hashes as $indice => $hash) {
            if (is_string($hash) && password_verify($normalizado, $hash)) {
                unset($hashes[$indice]);
                $restantes = json_encode(array_values($hashes));
                $stmt = $this->conn->prepare("UPDATE usuarios SET mfa_recovery = ? WHERE id = ?");
                $stmt->bind_param('si', $restantes, $idUsuario);
                $stmt->execute();
                $stmt->close();
                $this->auditar($idUsuario, 'mfa_respaldo', 'Acceso con codigo de respaldo');
                return true;
            }
        }
        return false;
    }

    /** Deja el login en espera del segundo factor. */
    public static function iniciarPendiente(array $usuario, bool $recordar, string $origen): void
    {
        session_regenerate_id(true);
        $_SESSION[self::SESION_PENDIENTE] = [
            'usuario' => $usuario,
            'recordar' => $recordar,
            'origen' => $origen,
            'expira' => time() + self::VIGENCIA_PENDIENTE,
            'intentos' => 0,
        ];
    }

    /**
     * Valida el codigo del login pendiente.
     * Devuelve ['status' => 'success', 'usuario' => [...], 'recordar' => bool, 'origen' => string]
     * o ['status' => 'error', 'message' => ..., 'reiniciar' => bool].
     */
    public function completarPendiente(string $codigo): array
    {
        $pendiente = $_SESSION[self::SESION_PENDIENTE] ?? null;
        if (!is_array($pendiente) || ($pendiente['expira'] ?? 0) < time()) {
            unset($_SESSION[self::SESION_PENDIENTE]);
            return ['status' => 'error', 'message' => 'La verificacion expiro. Inicia sesion de nuevo.', 'reiniciar' => true];
        }

        $idUsuario = (int) ($pendiente['usuario']['id'] ?? 0);
        if ($idUsuario > 0 && $this->verificarCodigo($idUsuario, $codigo)) {
            unset($_SESSION[self::SESION_PENDIENTE]);
            session_regenerate_id(true);
            $this->auditar($idUsuario, 'mfa_login', 'Segundo factor verificado');
            return [
                'status' => 'success',
                'usuario' => $pendiente['usuario'],
                'recordar' => !empty($pendiente['recordar']),
                'origen' => (string) ($pendiente['origen'] ?? 'password'),
            ];
        }

        $pendiente['intentos'] = (int) $pendiente['intentos'] + 1;
        if ($pendiente['intentos'] >= self::MAX_INTENTOS) {
            unset($_SESSION[self::SESION_PENDIENTE]);
            if ($idUsuario > 0) {
                $this->auditar($idUsuario, 'mfa_bloqueo', 'Demasiados codigos incorrectos');
            }
            return ['status' => 'error', 'message' => 'Demasiados intentos. Inicia sesion de nuevo.', 'reiniciar' => true];
        }
        $_SESSION[self::SESION_PENDIENTE] = $pendiente;
        $restantes = self::MAX_INTENTOS - $pendiente['intentos'];
        return ['status' => 'error', 'message' => "Codigo incorrecto. Te quedan {$restantes} intentos.", 'reiniciar' => false];
    }

    // ---------------------------------------------------------------
    // Internos
    // ---------------------------------------------------------------

    private function fila(int $idUsuario): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT mfa_secret, mfa_habilitado, mfa_recovery, mfa_ultimo_paso FROM usuarios WHERE id = ? LIMIT 1"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $fila ?: null;
    }

    private function nuevosCodigosRespaldo(): array
    {
        $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $claros = [];
        $hashes = [];
        for ($i = 0; $i < 8; $i++) {
            $codigo = '';
            for ($j = 0; $j < 8; $j++) {
                $codigo .= $alfabeto[random_int(0, strlen($alfabeto) - 1)];
            }
            $claros[] = substr($codigo, 0, 4) . '-' . substr($codigo, 4);
            $hashes[] = password_hash($codigo, PASSWORD_DEFAULT);
        }
        return [$claros, $hashes];
    }

    private function auditar(int $idUsuario, string $tipo, string $detalle): void
    {
        try {
            require_once __DIR__ . '/../Repositories/SecurityRepository.php';
            (new SecurityRepository())->eventoRegistrar($idUsuario, $tipo, $detalle);
        } catch (\Throwable $e) {
            // La auditoria nunca debe impedir la autenticacion.
        }
    }
}
