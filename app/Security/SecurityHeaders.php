<?php

/**
 * Cabeceras de seguridad HTTP.
 *
 * Se aplican a todas las respuestas (HTML y JSON). Centralizar aqui las
 * cabeceras permite endurecer la aplicacion sin tocar cada pagina.
 */
class SecurityHeaders
{
    private static array $aplicadas = [];

    public static function esHttps(): bool
    {
        return isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    }

    public static function aplicar(array $config): void
    {
        if (isset(self::$aplicadas['base'])) {
            return;
        }
        self::$aplicadas['base'] = true;

        $enHttps = self::esHttps();

        // Navegador: nunca incrustar esta web en iframes de terceros.
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(self), microphone=(), camera=(), payment=()');
        header('Content-Security-Policy: ' . self::csp());

        // HSTS solo tiene sentido bajo HTTPS.
        if ($enHttps && !empty($config['https']['hsts'])) {
            header(
                'Strict-Transport-Security: max-age='
                . (int) $config['https']['hsts_max_age']
                . '; includeSubDomains'
            );
        }

        // No cachear HTML/JSON de sesiones autenticadas.
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        // Ocultar la firma de PHP/Apache.
        header_remove('X-Powered-By');
    }

    /**
     * Content-Security-Policy de transicion.
     *
     * Nota: 'unsafe-inline' en script se mantiene temporalmente porque
     * varias vistas actuales aun usan <script> inline y el CDN de Tailwind.
     * En la refactorizacion a archivos separados se retira para endurecer.
     */
    private static function csp(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://challenges.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.tailwindcss.com https://cdn.jsdelivr.net",
            "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net data:",
            "img-src 'self' data: blob: https://lh3.googleusercontent.com",
            "connect-src 'self' https://challenges.cloudflare.com",
            "frame-src https://challenges.cloudflare.com",
        ]);
    }
}