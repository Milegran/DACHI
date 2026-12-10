<?php

/**
 * Configuracion central de seguridad DACHI.
 *
 * Este archivo NO contiene secretos. Las credenciales reales (claves de
 * Turnstile, OAuth de Google, remitente de correo, HTTPS forzado) se
 * inyectan por variables de entorno; si la variable no existe, se usa el
 * valor por defecto (vacío / apagado). Variables soportadas:
 *
 *   DACHI_HTTPS_FORCE          1|true  Peticiones HTTP -> HTTPS 301
 *   DACHI_TURNSTILE_SITE_KEY   Clave publica de Cloudflare Turnstile
 *   DACHI_TURNSTILE_SECRET_KEY Clave secreta de verificacion Turnstile
 *   DACHI_GOOGLE_CLIENT_ID     Client ID de la consola de Google Cloud
 *   DACHI_GOOGLE_CLIENT_SECRET Client secret de la consola de Google
 *   DACHI_GOOGLE_REDIRECT_URI  URI registrada (opcional; si esta vacia se
 *                              calcula http(s)://host/public/auth/...)
 *   DACHI_MAIL_FROM            Remitente de los correos transaccionales
 *
 * Devuelve la configuracion de toda la capa de seguridad.
 */
$__env = static function (string $clave, string $porDefecto): string {
    $valor = getenv($clave);
    return $valor === false || trim($valor) === '' ? $porDefecto : (string) $valor;
};

return [
    // ---------------------------------------------------------------
    // HTTPS / TLS
    // ---------------------------------------------------------------
    'https' => [
        // En produccion activar en true: fuerza redireccion 301 de
        // http -> https y marca la cookie de sesion como Secure.
        'force' => in_array(strtolower($__env('DACHI_HTTPS_FORCE', '')), ['1', 'true', 'yes'], true),
        // Tambien en localhost (requiere certificado valido en Apache; ver
        // docs/https/configurar_https_local.ps1). Variable DACHI_HTTPS_FORCE_LOCAL.
        'force_local' => in_array(strtolower($__env('DACHI_HTTPS_FORCE_LOCAL', '')), ['1', 'true', 'yes'], true),
        // Cabecera Strict-Transport-Security (solo se envia bajo HTTPS).
        'hsts' => true,
        'hsts_max_age' => 31536000, // 1 anio
    ],

    // ---------------------------------------------------------------
    // Sesion (cookies HttpOnly, Secure, SameSite)
    // ---------------------------------------------------------------
    'session' => [
        'name' => 'PHPSESSID',
        // 0 = cookie de sesion: desaparece al cerrar el navegador.
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'httponly' => true,
        'samesite' => 'Lax', // Mitiga CSRF a nivel de navegador.
        // Ciclo de vida PHP del archivo de sesion. La expiracion real se
        // controla en la aplicacion con auth_sessions (idle + absoluta).
        'gc_maxlifetime' => 86400, // 24 h
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'use_trans_sid' => false,
        'sid_length' => 48,
        'sid_bits_per_character' => 5,
    ],

    // ---------------------------------------------------------------
    // Timeouts de sesion (estilo e-commerce, sin molestar al cliente)
    // ---------------------------------------------------------------
    'timeouts' => [
        // Minutos de inactividad antes de considerar la sesion expirada.
        'idle_minutes' => 240, // 4 horas deslizante
        // Techo absoluto de vida de la sesion, aun con actividad.
        'absolute_hours' => 24,
        // Si no hay actividad superada en acciones sensibles (checkout,
        // cambio de contrasena, datos de pago) se pide re-verificacion.
        'sensitive_reauthenticate_minutes' => 15,
        // Vigencia del token persistente "Recordarme".
        'remember_me_days' => 30,
    ],

    // ---------------------------------------------------------------
    // Rate limiting y proteccion de cuentas
    // ---------------------------------------------------------------
    'login' => [
        // Maximos intentos fallidos dentro de la ventana (por cuenta y por IP).
        'max_attempts' => 5,
        // Duracion de la ventana de observacion.
        'window_minutes' => 15,
        // Bloqueo escalonado: 1s, 2s, 4s... hasta max en segundos.
        'lockout_start_seconds' => 1,
        'lockout_double' => true,
        'lockout_max_seconds' => 900, // 15 min
        // CAPTCHA adaptativo: aparece tras este numero de fallos.
        'captcha_after_failures' => 3,
    ],

    // ---------------------------------------------------------------
    // CSRF y re-verificacion de acciones sensibles
    // ---------------------------------------------------------------
    'csrf' => [
        // Validacion global de token en POST via SecurityBootstrap::protegerPost().
        'enabled' => true,
        // Acciones que AUN no envian token CSRF (transicion). Al migrar cada
        // vista se agrega el token (Csrf::campo()) y se quita de la lista.
        // Las de autenticacion (login/registro/recuperar_*) ya estan
        // protegidas desde index.php y NO van aqui.
        // Lista vacia: todas las vistas cargan js/dachi-csrf.js (Csrf::head())
        // y el token se valida globalmente en SecurityBootstrap::sessionStart().
        'excluir_acciones' => [],
        // Acciones sensibles: si la re-verificacion caduco (sensitive_
        // reauthenticate_minutes) se exige volver a ingresar la contrasena.
        'sensitive_acciones' => [
            'actualizar_contrasena',
            'guardar_contrasena',
            'cambiar_contrasena',
            'datos_pago',
            'guardar_metodo_pago',
            'realizar_pedido',
            'checkout',
            'guardar_direccion',
            'eliminar_cuenta',
        ],
    ],

    // ---------------------------------------------------------------
    // Autenticacion multifactor (TOTP). Cualquier usuario puede activarla
    // en public/seguridad.php; los roles listados aqui estan OBLIGADOS
    // a activarla antes de usar el sistema. Variable: DACHI_MFA_ROLES
    // (lista separada por comas, p. ej. "administrador,logistico").
    // ---------------------------------------------------------------
    'mfa' => [
        'roles_obligatorios' => array_values(array_filter(array_map(
            'trim',
            explode(',', strtolower($__env('DACHI_MFA_ROLES', 'administrador')))
        ))),
    ],

    // ---------------------------------------------------------------
    // CAPTCHA adaptativo (Cloudflare Turnstile)
    // ---------------------------------------------------------------
    'captcha' => [
        'site_key' => $__env('DACHI_TURNSTILE_SITE_KEY', ''),
        'secret_key' => $__env('DACHI_TURNSTILE_SECRET_KEY', ''),
    ],

    // ---------------------------------------------------------------
    // OAuth 2.0 de Google (Fase 7). Credenciales desde el entorno.
    // ---------------------------------------------------------------
    'google' => [
        'client_id' => $__env('DACHI_GOOGLE_CLIENT_ID', ''),
        'client_secret' => $__env('DACHI_GOOGLE_CLIENT_SECRET', ''),
        // URI exacta registrada en Google Cloud Console. Si se deja vacía
        // se calcula como http(s)://host/public/auth/google_callback.php.
        'redirect_uri' => $__env('DACHI_GOOGLE_REDIRECT_URI', ''),
    ],

    // ---------------------------------------------------------------
    // Correo (PHP mail() / sendmail de XAMPP)
    // ---------------------------------------------------------------
    'mail' => [
        'from' => $__env('DACHI_MAIL_FROM', 'no-reply@dachi.local'),
        'codigo_minutos' => 15,
    ],

    // ---------------------------------------------------------------
    // Comportamiento en ambiente de error (php.ini)
    // ---------------------------------------------------------------
    'env' => [
        // true solo en desarrollo para ver errores; en produccion false.
        'show_errors' => false,
        'log_errors' => true,
    ],
];