<?php

require_once __DIR__ . '/../Security/Bootstrap.php';

/**
 * Fase 7 - OAuth 2.0 de Google en PHP puro.
 *
 * Construye la URL de autorización, intercambia el code_ por un token
 * de acceso (endpoint de token) y obtiene el perfil del usuario
 * (OpenID Connect userinfo). El estado (state) y nonce se guardan en
 * sesión para mitigar CSRF de login (login CSRF attack).
 *
 * Uso:
 *   $svc = new GoogleAuthService();
 *   if ($svc->estaConfigurado()) {
 *       header('Location: ' . $svc->obtenerUrlAutorizacion());
 *   }
 *   $res = $svc->procesarCallback($code, $state);
 */
class GoogleAuthService
{
    private const AUTORIZACION = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN = 'https://oauth2.googleapis.com/token';
    private const USERINFO = 'https://openidconnect.googleapis.com/v1/userinfo';
    private const SCOPE = 'openid email profile';
    private const CLAVE_SESION = '__dachi_google_oauth';
    private const ESTADO_MINUTOS = 10;

    private array $config;
    private int $timeout = 10;

    public function __construct(?array $config = null)
    {
        $this->config = $config ?? (SecurityBootstrap::config()['google'] ?? []);
    }

    public function estaConfigurado(): bool
    {
        return ($this->config['client_id'] ?? '') !== ''
            && ($this->config['client_secret'] ?? '') !== '';
    }

    /**
     * URI de redirección registrada en Google Cloud Console. Debe coincidir
     * exactamente con la configurada allí.
     */
    public function redirectUri(): string
    {
        if (!empty($this->config['redirect_uri'])) {
            return (string) $this->config['redirect_uri'];
        }

        $esHttps = SecurityHeaders::esHttps()
            || !empty((SecurityBootstrap::config()['https']['force'] ?? false));
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $esquema = $esHttps ? 'https' : 'http';

        return $esquema . '://' . $host . '/public/auth/google_callback.php';
    }

    /**
     * URL para mandar al navegador a Google. Guarda state + nonce en sesión.
     */
    public function obtenerUrlAutorizacion(): string
    {
        $estado = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $_SESSION[self::CLAVE_SESION] = [
            'state' => $estado,
            'nonce' => $nonce,
            'creado' => time(),
        ];

        $params = [
            'client_id' => $this->config['client_id'],
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'state' => $estado,
            'nonce' => $nonce,
            'access_type' => 'online',
            'prompt' => 'select_account',
            'include_granted_scopes' => 'true',
        ];

        return self::AUTORIZACION . '?' . http_build_query($params);
    }

    /**
     * Procesa el callback de Google.
     *
     * @return array{status:string,usuario?:array,message?:string}
     */
    public function procesarCallback(string $code, string $state): array
    {
        $guardado = $_SESSION[self::CLAVE_SESION] ?? null;
        unset($_SESSION[self::CLAVE_SESION]);

        if (!is_array($guardado)
            || !hash_equals((string) ($guardado['state'] ?? ''), $state)
            || (int) ($guardado['creado'] ?? 0) < time() - self::ESTADO_MINUTOS * 60) {
            return [
                'status' => 'error',
                'message' => 'La solicitud expiró o fue manipulada. Intenta de nuevo.',
            ];
        }

        $token = $this->intercambiarCodigo($code);
        if ($token === null) {
            return ['status' => 'error', 'message' => 'Google rechazó la autorización.'];
        }

        $perfil = $this->obtenerPerfil((string) $token['access_token']);
        if ($perfil === null
            || empty($perfil['sub'])
            || empty($perfil['email'])
            || !filter_var($perfil['email'], FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => 'No pudimos obtener tu perfil de Google.'];
        }

        $nombre = trim((string) ($perfil['given_name'] ?? ''));
        $apellido = trim((string) ($perfil['family_name'] ?? ''));

        return [
            'status' => 'success',
            'usuario' => [
                'google_id' => (string) $perfil['sub'],
                'correo' => mb_strtolower(trim((string) $perfil['email'])),
                'nombre' => mb_substr($nombre === '' ? 'Usuario' : $nombre, 0, 60),
                'apellido' => mb_substr($apellido, 0, 60),
            ],
        ];
    }

    private function intercambiarCodigo(string $code): ?array
    {
        $ch = curl_init(self::TOKEN);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => $this->config['client_id'],
                'client_secret' => $this->config['client_secret'],
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
            ]),
        ]);
        $respuesta = curl_exec($ch);
        curl_close($ch);

        if (!is_string($respuesta) || $respuesta === '') {
            return null;
        }

        $datos = json_decode($respuesta, true);
        if (!is_array($datos) || empty($datos['access_token'])) {
            return null;
        }

        return $datos;
    }

    private function obtenerPerfil(string $accessToken): ?array
    {
        $ch = curl_init(self::USERINFO);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
        ]);
        $respuesta = curl_exec($ch);
        curl_close($ch);

        if (!is_string($respuesta) || $respuesta === '') {
            return null;
        }

        $datos = json_decode($respuesta, true);
        return is_array($datos) ? $datos : null;
    }
}