<?php

/**
 * Envio de correo de DACHI.
 *
 * Orden de intentos:
 *   1. SMTP real (Gmail, Outlook, SendGrid, el de tu hosting...) si esta configurado.
 *   2. mail() de PHP (solo sirve si el servidor tiene un MTA configurado).
 *   3. Sin transporte: el mensaje se guarda en storage/correos/*.eml y se registra en error_log.
 *
 * Configuracion SMTP (cualquiera de las dos):
 *   - Variables de entorno: DACHI_SMTP_HOST, DACHI_SMTP_PORT (587), DACHI_SMTP_USER,
 *     DACHI_SMTP_PASS, DACHI_SMTP_SECURE (tls | ssl | none), DACHI_MAIL_FROM.
 *   - Archivo app/Config/mail.local.php (no se sube a git): ver mail.local.example.php.
 */
class Mailer
{
    /** Ultimo transporte usado: 'smtp', 'mail' o 'archivo'. */
    public static string $ultimoTransporte = '';

    public static function config(): array
    {
        $cfg = [
            'host' => (string) (getenv('DACHI_SMTP_HOST') ?: ''),
            'port' => (int) (getenv('DACHI_SMTP_PORT') ?: 587),
            'user' => (string) (getenv('DACHI_SMTP_USER') ?: ''),
            'pass' => (string) (getenv('DACHI_SMTP_PASS') ?: ''),
            'secure' => strtolower((string) (getenv('DACHI_SMTP_SECURE') ?: 'tls')),
            'from' => (string) (getenv('DACHI_MAIL_FROM') ?: ''),
            'from_name' => 'DACHI',
        ];
        $archivo = __DIR__ . '/../Config/mail.local.php';
        if (is_file($archivo)) {
            $local = require $archivo;
            if (is_array($local)) {
                $cfg = array_merge($cfg, array_filter($local, static fn($v) => $v !== '' && $v !== null));
            }
        }
        if ($cfg['from'] === '') {
            $cfg['from'] = $cfg['user'] !== '' && filter_var($cfg['user'], FILTER_VALIDATE_EMAIL) ? $cfg['user'] : 'no-reply@dachi.local';
        }
        return $cfg;
    }

    public static function smtpConfigurado(): bool
    {
        $c = self::config();
        return $c['host'] !== '';
    }

    /**
     * true solo en una maquina local sin SMTP: ahi el codigo se puede mostrar en pantalla
     * porque no hay forma de entregarlo por correo. Nunca en un servidor real.
     */
    public static function modoDesarrollo(): bool
    {
        if (self::smtpConfigurado()) {
            return false;
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return in_array($ip, ['127.0.0.1', '::1'], true);
    }

    public static function enviar(string $para, string $asunto, string $cuerpo, bool $html = false): bool
    {
        $para = trim($para);
        if (!filter_var($para, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $asunto)) {
            return false;
        }
        $cfg = self::config();

        if ($cfg['host'] !== '') {
            try {
                self::enviarSmtp($cfg, $para, $asunto, $cuerpo, $html);
                self::$ultimoTransporte = 'smtp';
                return true;
            } catch (\Throwable $e) {
                error_log('Mailer SMTP: ' . $e->getMessage());
                self::$ultimoTransporte = 'smtp-error';
                return false;
            }
        }

        // Sin SMTP: mail() solo es util si hay un MTA local; en XAMPP normalmente no lo hay.
        if (!self::esEntornoLocal()) {
            $cabeceras = self::cabeceras($cfg, $para, $html);
            if (@mail($para, self::asuntoCodificado($asunto), $cuerpo, $cabeceras)) {
                self::$ultimoTransporte = 'mail';
                return true;
            }
        }

        self::guardarArchivo($cfg, $para, $asunto, $cuerpo, $html);
        self::$ultimoTransporte = 'archivo';
        return false;
    }

    private static function esEntornoLocal(): bool
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        return $ip === '' || in_array($ip, ['127.0.0.1', '::1'], true);
    }

    private static function asuntoCodificado(string $asunto): string
    {
        return '=?UTF-8?B?' . base64_encode($asunto) . '?=';
    }

    private static function cabeceras(array $cfg, string $para, bool $html): string
    {
        $nombre = self::asuntoCodificado($cfg['from_name']);
        return "MIME-Version: 1.0\r\n"
            . 'Content-Type: ' . ($html ? 'text/html' : 'text/plain') . "; charset=UTF-8\r\n"
            . "Content-Transfer-Encoding: 8bit\r\n"
            . "From: {$nombre} <{$cfg['from']}>\r\n"
            . 'X-Mailer: DACHI';
    }

    private static function guardarArchivo(array $cfg, string $para, string $asunto, string $cuerpo, bool $html): void
    {
        $dir = __DIR__ . '/../../storage/correos';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $contenido = 'To: ' . $para . "\r\nSubject: " . self::asuntoCodificado($asunto) . "\r\n"
            . self::cabeceras($cfg, $para, $html) . "\r\n\r\n" . $cuerpo . "\r\n";
        @file_put_contents($dir . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.eml', $contenido);
        error_log("Mailer: sin SMTP configurado; el correo para {$para} ({$asunto}) se guardo en storage/correos.");
    }

    // ------------------------------------------------------------------
    // SMTP minimo (AUTH LOGIN, SSL implicito o STARTTLS)
    // ------------------------------------------------------------------
    private static function enviarSmtp(array $cfg, string $para, string $asunto, string $cuerpo, bool $html): void
    {
        $seguro = $cfg['secure'];
        $destino = ($seguro === 'ssl' ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $cfg['port'];
        $s = @stream_socket_client($destino, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
        if (!$s) {
            throw new RuntimeException("No se pudo conectar a {$cfg['host']}:{$cfg['port']} ({$errstr})");
        }
        stream_set_timeout($s, 15);

        $leer = static function () use ($s): array {
            $resp = '';
            while (($linea = fgets($s, 1024)) !== false) {
                $resp .= $linea;
                if (strlen($linea) < 4 || $linea[3] === ' ') {
                    break;
                }
            }
            return [(int) substr($resp, 0, 3), trim($resp)];
        };
        $cmd = static function (string $c, array $esperados) use ($s, $leer): string {
            fwrite($s, $c . "\r\n");
            [$codigo, $texto] = $leer();
            if (!in_array($codigo, $esperados, true)) {
                throw new RuntimeException("SMTP respondio {$codigo}: {$texto}");
            }
            return $texto;
        };

        try {
            [$codigo, $texto] = $leer();
            if ($codigo !== 220) {
                throw new RuntimeException("SMTP saludo inesperado: {$texto}");
            }
            $yo = preg_replace('/[^A-Za-z0-9.-]/', '', (string) ($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
            $cmd("EHLO {$yo}", [250]);
            if ($seguro === 'tls') {
                $cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('No se pudo iniciar TLS');
                }
                $cmd("EHLO {$yo}", [250]);
            }
            if ($cfg['user'] !== '') {
                $cmd('AUTH LOGIN', [334]);
                $cmd(base64_encode($cfg['user']), [334]);
                $cmd(base64_encode($cfg['pass']), [235]);
            }
            $cmd('MAIL FROM:<' . $cfg['from'] . '>', [250]);
            $cmd('RCPT TO:<' . $para . '>', [250, 251]);
            $cmd('DATA', [354]);

            $mensaje = 'Date: ' . date('r') . "\r\n"
                . 'To: <' . $para . ">\r\n"
                . 'Subject: ' . self::asuntoCodificado($asunto) . "\r\n"
                . 'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $yo . ">\r\n"
                . self::cabeceras($cfg, $para, $html) . "\r\n\r\n"
                . preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $cuerpo));
            $mensaje = str_replace("\n", "\r\n", $mensaje);
            $cmd($mensaje . "\r\n.", [250]);
            @fwrite($s, "QUIT\r\n");
        } finally {
            @fclose($s);
        }
    }
}
