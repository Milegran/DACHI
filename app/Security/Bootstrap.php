<?php

require_once __DIR__ . '/SecurityHeaders.php';
require_once __DIR__ . '/SecuritySession.php';
require_once __DIR__ . '/RememberMe.php';
require_once __DIR__ . '/Csrf.php';

/**
 * Bootstrap central de seguridad DACHI.
 *
 * Punto unico de arranque de cada peticion: fuerza HTTPS (opcional),
 * envia cabeceras de seguridad y configura la sesion con cookies
 * endurecidas (HttpOnly, Secure, SameSite) antes de session_start().
 *
 * Uso en cualquier punto de entrada:
 *   require_once __DIR__ . '/app/Security/Bootstrap.php';
 *   SecurityBootstrap::sessionStart();
 */
class SecurityBootstrap
{
    private static bool $inicializado = false;

    public static function init(?array $config = null): void
    {
        if (self::$inicializado) {
            return;
        }
        self::$inicializado = true;

        $config = $config ?? self::config();

        // Fuerza HTTPS si esta habilitado (redireccion 301). Nunca en local.
        if (!empty($config['https']['force']) && !SecurityHeaders::esHttps() && !self::esLocal()) {
            $host = $_SERVER['HTTP_HOST'] ?? '';
            $uri = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: https://' . $host . $uri, true, 301);
            exit;
        }

        // Cabeceras de seguridad.
        SecurityHeaders::aplicar($config);

        // Endurecimiento php.ini por peticion.
        ini_set('display_errors', !empty($config['env']['show_errors']) ? '1' : '0');
        ini_set('display_startup_errors', '0');
        ini_set('log_errors', !empty($config['env']['log_errors']) ? '1' : '0');

        // Configurar la sesion ANTES de session_start().
        self::configurarSesion($config);
    }

    /**
     * Inicia la sesion con la configuracion segura de cookies y aplica la
     * politica de ciclo de vida: fixation, timeouts y registro en
     * auth_sessions (Fase 1).
     */
    public static function sessionStart(?array $config = null): void
    {
        self::init($config);
        $config = $config ?? self::config();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Fase 3 - "Recordarme": restaura al usuario desde la cookie cuando
        // no hay sesion previa. No hace nada si no existe la cookie.
        if (empty($_SESSION['usuario'])) {
            (new RememberMe())->comprobar();
        }

        SecuritySession::verificar($config);
    }

    /**
     * Fase 4 - Middleware de proteccion de peticiones POST.
     *
     * Devuelve null si la peticion puede seguir, o un arreglo de error listo
     * para json_encode cuando la bloquea:
     *   - CSRF invalido ('csrf' => true)
     *   - Accion sensible con re-verificacion caducada ('reauth' => true)
     *
     * Las acciones aún no migradas van en 'csrf.excluir_acciones' de
     * security.php; al migrar su vista se agrega `<?= Csrf::campo() ?>` y se
     * las quita de la lista.
     */
    public static function protegerPost(?array $config = null): ?array
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return null;
        }
        $config = $config ?? self::config();
        $csrf = $config['csrf'] ?? [];
        $accion = (string) ($_POST['accion'] ?? '');

        if (!empty($csrf['enabled'])
            && $accion !== ''
            && !in_array($accion, $csrf['excluir_acciones'] ?? [], true)
            && !Csrf::validar()) {
            return [
                'status' => 'error',
                'message' => 'Token de seguridad expirado. Recarga la pagina e intenta de nuevo.',
                'csrf' => true,
            ];
        }

        if (in_array($accion, $csrf['sensitive_acciones'] ?? [], true)
            && SecuritySession::necesitaReautenticacion($config)) {
            return [
                'status' => 'error',
                'message' => 'Por tu seguridad, ingresa nuevamente tu contrasena para continuar.',
                'reauth' => true,
            ];
        }

        return null;
    }

    /**
     * Destruye la sesion de forma segura: revoca el registro en
     * auth_sessions, limpia el arreglo, elimina la cookie del navegador y
     * destruye el ID en el servidor.
     */
    public static function destroy(): void
    {
        SecuritySession::revocarActual();
        (new RememberMe())->revocar();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                !empty($params['secure']),
                !empty($params['httponly'])
            );
        }

        session_destroy();
    }

    /**
     * Lee la configuracion central de seguridad.
     */
    public static function config(): array
    {
        return require __DIR__ . '/../Config/security.php';
    }

    public static function esLocal(): bool
    {
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        return str_ends_with($host, '.local')
            || str_contains($host, 'localhost')
            || str_contains($host, '127.0.0.1')
            || str_contains($host, '[::1]');
    }

    private static function configurarSesion(array $config): void
    {
        $s = $config['session'];
        $secure = !empty($config['https']['force']) || SecurityHeaders::esHttps();

        ini_set('session.use_strict_mode', !empty($s['use_strict_mode']) ? '1' : '0');
        ini_set('session.use_only_cookies', !empty($s['use_only_cookies']) ? '1' : '0');
        ini_set('session.use_trans_sid', !empty($s['use_trans_sid']) ? '1' : '0');
        ini_set('session.gc_maxlifetime', (string) $s['gc_maxlifetime']);
        ini_set('session.sid_length', (string) $s['sid_length']);
        ini_set('session.sid_bits_per_character', (string) $s['sid_bits_per_character']);
        ini_set('session.cookie_httponly', !empty($s['httponly']) ? '1' : '0');
        ini_set('session.cookie_secure', $secure ? '1' : '0');
        ini_set('session.cookie_samesite', $s['samesite']);

        if ($s['name'] !== '' && session_name() !== $s['name'] && session_status() === PHP_SESSION_NONE) {
            session_name($s['name']);
        }

        session_set_cookie_params([
            'lifetime' => (int) $s['lifetime'],
            'path' => $s['path'],
            'domain' => $s['domain'],
            'secure' => $secure,
            'httponly' => !empty($s['httponly']),
            'samesite' => $s['samesite'],
        ]);
    }
}