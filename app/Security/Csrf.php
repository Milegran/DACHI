<?php

/**
 * Fase 4 - Token CSRF por sesion.
 *
 * Un token aleatorio por sesion que va en cada formulario (campo oculto) y
 * en las peticiones fetch (FormData o cabecera X-CSRF-Token). Se valida con
 * hash_equals en SecurityBootstrap::protegerPost().
 *
 * La cookie de sesion ya es SameSite=Lax (mitigacion a nivel de navegador);
 * este token es la capa de control en el servidor.
 */
class Csrf
{
    private const CLAVE = '__dachi_csrf';

    /**
     * Token actual de la sesion (lo crea si aun no existe).
     */
    public static function token(): string
    {
        if (empty($_SESSION[self::CLAVE]) || !is_string($_SESSION[self::CLAVE])) {
            $_SESSION[self::CLAVE] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CLAVE];
    }

    /**
     * Campo oculto listo para insertar dentro de cualquier formulario.
     */
    public static function campo(): string
    {
        $valor = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $valor . '" />';
    }

    /**
     * Meta con el token + script que lo adjunta a fetch/XHR/formularios.
     * $base es la ruta relativa a la raiz del proyecto ('', '../', '../../').
     */
    public static function head(string $base = ''): string
    {
        $token = htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8');
        $src = htmlspecialchars($base . 'js/dachi-csrf.js', ENT_QUOTES, 'UTF-8');
        return '<meta name="csrf-token" content="' . $token . '" />' . "\n"
            . '    <script src="' . $src . '"></script>';
    }

    /**
     * Valida el token recibido (formulario o cabecera X-CSRF-Token).
     */
    public static function validar(): bool
    {
        $recibido = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $esperado = $_SESSION[self::CLAVE] ?? '';

        return is_string($recibido)
            && $recibido !== ''
            && is_string($esperado)
            && hash_equals($esperado, $recibido);
    }
}