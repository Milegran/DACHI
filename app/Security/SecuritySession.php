<?php

require_once __DIR__ . '/../Repositories/SecurityRepository.php';
require_once __DIR__ . '/Notificador.php';

/**
 * Fase 1 - Ciclo de vida de sesion: fixation, timeouts y auth_sessions.
 *
 * Este servicio se ejecuta en cada peticion despues de session_start() y
 * NO toca la logica de negocio (AuthService/Facade se usan sin cambios).
 *
 * 1. Session fixation: regenera el ID unica vez por inicio de sesion.
 * 2. Timeouts: idle deslizante (4 h) y techo absoluto (24 h).
 * 3. Registro en auth_sessions: crea/toca la fila del dispositivo y
 *    detecta revocacion remota ("cerrar sesion en todos los dispositivos").
 */
class SecuritySession
{
    private const CLAVE_FIJACION = '__dachi_fijacion';
    private const CLAVE_CREADA = '__dachi_creada';
    private const CLAVE_ACTIVIDAD = '__dachi_actividad';
    private const CLAVE_REAUTH = '__dachi_reauth';

    /**
     * Punto de entrada: verifica y mantiene la sesion activa.
     * Solo actua cuando ya hay un usuario autenticado.
     */
    public static function verificar(array $config): void
    {
        if (empty($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
            return;
        }

        $timeouts = $config['timeouts'];

        // 1. Session fixation: el ID solo puede regenerarse al iniciar sesion.
        if (empty($_SESSION[self::CLAVE_FIJACION])) {
            session_regenerate_id(true);
            $_SESSION[self::CLAVE_FIJACION] = true;
            if (empty($_SESSION[self::CLAVE_CREADA])) {
                $_SESSION[self::CLAVE_CREADA] = time();
            }
        }
        if (empty($_SESSION[self::CLAVE_CREADA])) {
            $_SESSION[self::CLAVE_CREADA] = time();
        }

        // 2. Timeouts (estilo e-commerce, sin molestar cortando pronto).
        $creada = (int) $_SESSION[self::CLAVE_CREADA];
        $actividad = (int) ($_SESSION[self::CLAVE_ACTIVIDAD] ?? $creada);
        $idleSeg = (int) $timeouts['idle_minutes'] * 60;
        $absSeg = (int) $timeouts['absolute_hours'] * 3600;

        if ((time() - $actividad) > $idleSeg || (time() - $creada) > $absSeg) {
            self::invalidar();
            return;
        }

        // Ventana deslizante: la actividad se renueva en cada peticion valida.
        $_SESSION[self::CLAVE_ACTIVIDAD] = time();

        // 3. Registro de la sesion activa (auth_sessions).
        self::registrarActiva($absSeg);
    }

    /**
     * Revoca la sesion actual en auth_sessions (usado por el logout).
     * Tolerante a fallos: si la base no responde, el logout continua.
     */
    public static function revocarActual(): void
    {
        try {
            if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') {
                return;
            }
            $tokenHash = hash('sha256', session_id());
            $repo = new SecurityRepository();
            $fila = $repo->sesionActivaBuscar($tokenHash);
            if ($fila !== null) {
                $repo->sesionActivaRevocar((int) $fila['id']);
            }
        } catch (\Throwable $e) {
            // Sin consecuencias para el logout del usuario.
        }
    }

    /**
     * Limpia los datos de la sesion actual dejandola sin usuario.
     * No destruye la cookie ni el archivo: cada pagina detecta la ausencia
     * de $_SESSION['usuario'] y redirige a index.php de forma natural.
     */
    public static function invalidar(): void
    {
        $_SESSION = [];
    }

    // ---------------------------------------------------------------
    // Fase 4 - Re-verificacion en acciones sensibles
    // ---------------------------------------------------------------

    /**
     * Marca el momento en que el usuario acaba de re-verificar su
     * contrasena (accion reauth o inmediatamente despues de loguearse).
     */
    public static function marcarReautenticado(): void
    {
        $_SESSION[self::CLAVE_REAUTH] = time();
    }

    /**
     * true si la re-verificacion caduco y una accion sensible debe exigir
     * volver a ingresar la contrasena.
     */
    public static function necesitaReautenticacion(array $config): bool
    {
        $minutos = (int) ($config['timeouts']['sensitive_reauthenticate_minutes'] ?? 15);
        $ultima = (int) ($_SESSION[self::CLAVE_REAUTH] ?? 0);

        return (time() - $ultima) > $minutos * 60;
    }

    /**
     * Fase 4 - Cerrar sesion en TODOS los demas dispositivos: revoca sus
     * filas de auth_sessions y sus tokens "Recordarme". Este dispositivo
     * conserva su sesion.
     */
    public static function cerrarOtrasSesiones(): void
    {
        try {
            $usuario = $_SESSION['usuario'] ?? null;
            if (!is_array($usuario) || empty($usuario['id'])) {
                return;
            }

            $repo = new SecurityRepository();
            $tokenHash = hash('sha256', session_id());
            $fila = $repo->sesionActivaBuscar($tokenHash);
            $idActual = $fila !== null ? (int) $fila['id'] : null;

            $repo->sesionesRevocarTodasMenos((int) $usuario['id'], $idActual);
            $repo->rememberRevocarPorUsuario((int) $usuario['id']);
            $repo->eventoRegistrar((int) $usuario['id'], 'sesiones_cerradas', 'Cierre de sesion en otros dispositivos');
        } catch (\Throwable $e) {
            // Si la base falla no se puede cerrar; no romper la peticion.
        }
    }

    // ---------------------------------------------------------------
    // Fase 5 - Registro de nuevos dispositivos/IP y cambios de contrasena
    // ---------------------------------------------------------------

    /**
     * Clasifica el dispositivo/navegador de la peticion actual.
     */
    public static function detectarDispositivo(): string
    {
        $ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if (str_contains($ua, 'bot') || str_contains($ua, 'spider') || str_contains($ua, 'crawler')) {
            return 'Bot';
        }
        if (str_contains($ua, 'iphone') || str_contains($ua, 'ipad') || str_contains($ua, 'android')) {
            return 'Movil/Tablet';
        }
        return 'Escritorio';
    }

    /**
     * Al iniciar sesion: si esta combinacion IP+navegador no se habia
     * registrado antes para el usuario, se audita y se notifica por correo.
     * Se llama DESPUES de login exitoso. Nunca interrumpe el login.
     */
    public static function registrarLoginNuevoDispositivo(int $idUsuario, string $correo): void
    {
        try {
            $repo = new SecurityRepository();
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

            if ($repo->dispositivoConocido($idUsuario, $ip, $ua)) {
                return;
            }

            $disp = self::detectarDispositivo();
            // Registra esta IP+navegador como dispositivo conocido: deja
            // asentada la sesion actual (idempotente por token). Con esto,
            // proximos logins identicos ya no generan alertas.
            $repo->sesionActivaGuardar(
                $idUsuario,
                hash('sha256', session_id()),
                $ip,
                $ua,
                $disp,
                date('Y-m-d H:i:s'),
                self::expiracion(86400)
            );
            $repo->eventoRegistrar($idUsuario, 'login_nuevo_dispositivo', "IP $ip | $disp");
            Notificador::notificarNuevoLogin($correo, $ip, $disp);
        } catch (\Throwable $e) {
            // Auditoria/correo no deben romper el login.
        }
    }

    /**
     * Post-cambio de contrasena (recuperacion o accion de cuenta):
     * marca el cambio, revoca todas las demas sesiones y tokens
     * persistentes, audita y notifica al usuario.
     */
    public static function despuesCambioContrasena(int $idUsuario, string $correo): void
    {
        try {
            $repo = new SecurityRepository();
            $repo->usuarioMarcarContrasenaCambiada($idUsuario);
            $repo->sesionesRevocarTodasMenos($idUsuario);
            $repo->rememberRevocarPorUsuario($idUsuario);
            $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
            $disp = self::detectarDispositivo();
            $repo->eventoRegistrar($idUsuario, 'contrasena_cambiada', "IP $ip | $disp");
            Notificador::notificarCambioContrasena($correo, $ip, $disp);
        } catch (\Throwable $e) {
            // No debe romper el flujo de recuperacion de contrasena.
        }
    }

    private static function registrarActiva(int $absSeg): void
    {
        try {
            $repo = new SecurityRepository();
            $tokenHash = hash('sha256', session_id());
            $fila = $repo->sesionActivaBuscar($tokenHash);

            if ($fila !== null) {
                // Sesion revocada de forma remota: invalidamos al usuario.
                if (!empty($fila['revocada'])) {
                    self::invalidar();
                    return;
                }
                $repo->sesionActivaTocar(
                    (int) $fila['id'],
                    date('Y-m-d H:i:s'),
                    self::expiracion($absSeg)
                );
                return;
            }

            $usuario = $_SESSION['usuario'];
            $repo->sesionActivaGuardar(
                (int) $usuario['id'],
                $tokenHash,
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                self::detectarDispositivo(),
                date('Y-m-d H:i:s'),
                self::expiracion($absSeg)
            );
            $repo->sesionesActivasLimpiar();
        } catch (\Throwable $e) {
            // Sin base de datos no bloqueamos la pagina; los timeouts PHP
            // siguen funcionando como red de respaldo.
        }
    }

    private static function expiracion(int $segundosDesdeAhora): string
    {
        return date('Y-m-d H:i:s', time() + $segundosDesdeAhora);
    }
}