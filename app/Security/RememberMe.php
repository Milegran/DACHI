<?php

require_once __DIR__ . '/../Repositories/SecurityRepository.php';
require_once __DIR__ . '/Bootstrap.php';

/**
 * Fase 3 - "Recordarme": tokens persistentes rotativos (selector + hash).
 *
 * Flujo:
 *   emitir():  tras un login exitoso con "Recordarme" marcado.
 *   comprobar(): en cada peticion sin sesion, intenta restaurar al usuario.
 *   revocar(): en el logout.
 *
 * Seguridad:
 *   - La cookie guarda "selector:token". Solo el hash SHA-256 del token se
 *     guarda en la base (recordar_tokens.token_hash); el selector es un
 *     indice publico de búsqueda.
 *   - Single use con rotación: cada uso revoca el token anterior y emite
 *     uno nuevo (ventana de 30 dias deslizante).
 *   - Reuso de un token revocado/expirado = posible robo de cookie: se
 *     revoca TODO para ese usuario (tokens + sesiones) y se audita
 *     'remember_reuso'.
 *   - Cookie HttpOnly + SameSite=Lax + Secure (bajo HTTPS).
 */
class RememberMe
{
    public const COOKIE = 'dachi_remember_me';
    private const SEPARADOR = ':';

    private SecurityRepository $repo;
    private array $config;
    private int $diasVigencia;
    private bool $cookieSecure;

    public function __construct()
    {
        $this->repo = new SecurityRepository();
        $this->config = SecurityBootstrap::config();
        $this->diasVigencia = max(1, (int) ($this->config['timeouts']['remember_me_days'] ?? 30));
        $this->cookieSecure = !empty($this->config['https']['force']) || SecurityHeaders::esHttps();
    }

    /**
     * Emite un token "Recordarme" para el usuario. Revoca tokens anteriores
     * (un solo token activo a la vez) y devuelve el par selector:token,
     * que es exactamente el valor de la cookie.
     */
    public function emitir(int $idUsuario): string
    {
        $this->repo->rememberRevocarPorUsuario($idUsuario);

        $par = $this->nuevoPar();
        $this->repo->rememberCrear($idUsuario, $par['selector'], $par['hash'], $this->expiracionDB());

        $this->plantarCookie($par['selector'], $par['token']);

        return $par['selector'] . self::SEPARADOR . $par['token'];
    }

    /**
     * Intenta restaurar la sesion desde la cookie. Devuelve true si el
     * usuario quedo autenticado. Tolerante a fallos (no rompe la pagina).
     */
    public function comprobar(): bool
    {
        try {
            $cookie = $this->leerCookie();
            if ($cookie === null) {
                return false;
            }

            $fila = $this->repo->rememberBuscarPorSelector($cookie['selector']);
            if ($fila === null) {
                $this->limpiarCookie();
                return false;
            }

            // Reuso detectado: token revocado o hash invalido.
            if (!empty($fila['revocado']) || !hash_equals($fila['token_hash'], hash('sha256', $cookie['token']))) {
                $idUsuario = (int) $fila['id_usuario'];
                $this->repo->rememberRevocarPorUsuario($idUsuario);
                $this->repo->sesionesRevocarTodasMenos($idUsuario);
                $this->repo->eventoRegistrar($idUsuario, 'remember_reuso', 'Reuso de token Recordarme');
                $this->limpiarCookie();
                return false;
            }

            // Token expirado: se descarta sin marcar robo.
            if (strtotime($fila['expira_en']) < time()) {
                $this->repo->rememberRevocar((int) $fila['id']);
                $this->limpiarCookie();
                return false;
            }

            // Válido: rotacion (single use) + ventana deslizante.
            $this->rotar((int) $fila['id_usuario']);

            $usuario = $this->repo->usuarioDatosSesion((int) $fila['id_usuario']);
            if ($usuario === null) {
                $this->limpiarCookie();
                return false;
            }

            $_SESSION['usuario'] = [
                'id' => (int) $usuario['id'],
                'nombre' => $usuario['nombre'],
                'apellido' => $usuario['apellido'],
                'correo' => $usuario['correo'],
                'telefono' => $usuario['telefono'] ?? '',
                'nom_rol' => strtolower(trim($usuario['nom_rol'] ?? '')),
            ];

            return true;
        } catch (\Throwable $e) {
            // Base no disponible: no autenticar por ahora, no sabotear la pagina.
            return false;
        }
    }

    /**
     * Apaga "Recordarme": revoca los tokens del usuario y borra la cookie.
     * Debe llamarse ANTES de limpiar $_SESSION (necesita el id del usuario).
     */
    public function revocar(): void
    {
        $usuario = $_SESSION['usuario'] ?? null;
        if (is_array($usuario) && isset($usuario['id'])) {
            try {
                $this->repo->rememberRevocarPorUsuario((int) $usuario['id']);
            } catch (\Throwable $e) {
                // El logout continua aunque la base falle.
            }
        }
        $this->limpiarCookie();
    }

    // ---------------------------------------------------------------
    // Internos
    // ---------------------------------------------------------------

    private function nuevoPar(): array
    {
        $selector = bin2hex(random_bytes(10)); // 20 hex
        $token = bin2hex(random_bytes(32));
        return [
            'selector' => $selector,
            'token' => $token,
            'hash' => hash('sha256', $token),
        ];
    }

    /**
     * Rota el token usado: revoca el anterior y crea uno nuevo en DB y
     * cookie. El selector viejo queda revocado: rejugarlo se detecta como
     * reuso (single use).
     */
    private function rotar(int $idUsuario): void
    {
        $this->repo->rememberRevocarPorUsuario($idUsuario);

        $par = $this->nuevoPar();
        $this->repo->rememberCrear($idUsuario, $par['selector'], $par['hash'], $this->expiracionDB());

        $this->plantarCookie($par['selector'], $par['token']);
    }

    private function leerCookie(): ?array
    {
        $valor = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($valor) || $valor === '') {
            return null;
        }
        $partes = explode(self::SEPARADOR, $valor, 2);
        if (count($partes) !== 2 || $partes[0] === '' || $partes[1] === '') {
            return null;
        }
        return ['selector' => $partes[0], 'token' => $partes[1]];
    }

    private function plantarCookie(string $selector, string $token): void
    {
        $vigencia = $this->diasVigencia * 86400;
        setcookie(self::COOKIE, $selector . self::SEPARADOR . $token, [
            'expires' => time() + $vigencia,
            'path' => (string) ($this->config['session']['path'] ?? '/'),
            'domain' => (string) ($this->config['session']['domain'] ?? ''),
            'secure' => $this->cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        // Refleja el valor que el navegador almacenara para la proxima
        // peticion (equivalente al comportamiento real de la cookie).
        $_COOKIE[self::COOKIE] = $selector . self::SEPARADOR . $token;
    }

    private function limpiarCookie(): void
    {
        setcookie(self::COOKIE, '', [
            'expires' => time() - 3600,
            'path' => (string) ($this->config['session']['path'] ?? '/'),
            'domain' => (string) ($this->config['session']['domain'] ?? ''),
            'secure' => $this->cookieSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::COOKIE]);
    }

    private function expiracionDB(): string
    {
        return date('Y-m-d H:i:s', time() + $this->diasVigencia * 86400);
    }
}