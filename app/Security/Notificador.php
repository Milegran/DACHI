<?php

require_once __DIR__ . '/Bootstrap.php';

/**
 * Fase 5 - Notificaciones por correo (cambios de seguridad).
 *
 * Usa PHP mail() / sendmail de XAMPP. Filesystem: nunca rompe la peticion
 * actual: ante fallo de envio registra en error_log y devuelve false.
 *
 * Correos cubiertos:
 *   - notificarNuevoLogin(): inicio desde un dispositivo/IP nuevo.
 *   - notificarCambioContrasena(): la contrasena fue cambiada.
 */
class Notificador
{
    /**
     * Envia un correo HTML y devuelve si mail() lo acepto.
     */
    public static function enviar(string $para, string $asunto, string $html): bool
    {
        $config = SecurityBootstrap::config();
        $from = (string) ($config['mail']['from'] ?? 'no-reply@dachi.local');

        $headers = "MIME-Version: 1.0\r\n"
            . "Content-Type: text/html; charset=UTF-8\r\n"
            . "From: DACHI <{$from}>\r\n"
            . "X-Mailer: PHP/" . phpversion();

        try {
            $ok = @mail($para, $asunto, $html, $headers);
            if (!$ok) {
                error_log("Notificador: no se pudo enviar correo a {$para} ({$asunto})");
            }
            return (bool) $ok;
        } catch (\Throwable $e) {
            error_log('Notificador: excepcion ' . $e->getMessage());
            return false;
        }
    }

    public static function notificarNuevoLogin(string $correo, string $ip = '', string $dispositivo = ''): bool
    {
        $asunto = 'DACHI: nuevo inicio de sesión';
        $html = self::plantilla(
            'Inicio de sesión desde un dispositivo nuevo',
            '<p>Se detectó un ingreso a tu cuenta <strong>DACHI</strong> desde un dispositivo no registrado antes.</p>'
            . '<ul>'
            . '<li><strong>Fecha/hora:</strong> ' . htmlspecialchars(date('d/m/Y H:i')) . '</li>'
            . '<li><strong>Dirección IP:</strong> ' . htmlspecialchars($ip) . '</li>'
            . '<li><strong>Dispositivo:</strong> ' . htmlspecialchars($dispositivo) . '</li>'
            . '</ul>'
            . '<p>Si fuiste tú, ignora este correo. Si no reconoces este acceso, '
            . 'cambia tu contraseña lo antes posible desde la configuración de tu cuenta.</p>'
        );

        return self::enviar($correo, $asunto, $html);
    }

    public static function notificarCambioContrasena(string $correo, string $ip = '', string $dispositivo = ''): bool
    {
        $asunto = 'DACHI: tu contraseña fue cambiada';
        $html = self::plantilla(
            'Tu contraseña fue cambiada',
            '<p>La contraseña de tu cuenta <strong>DACHI</strong> fue modificada.</p>'
            . '<ul>'
            . '<li><strong>Fecha/hora:</strong> ' . htmlspecialchars(date('d/m/Y H:i')) . '</li>'
            . '<li><strong>Dirección IP:</strong> ' . htmlspecialchars($ip) . '</li>'
            . '<li><strong>Dispositivo:</strong> ' . htmlspecialchars($dispositivo) . '</li>'
            . '</ul>'
            . '<p>Si no realizaste este cambio, protege tu cuenta: recupera tu contraseña '
            . 'desde el inicio de sesión y revisa tus sesiones activas.</p>'
        );

        return self::enviar($correo, $asunto, $html);
    }

    private static function plantilla(string $titulo, string $cuerpo): string
    {
        return '<!DOCTYPE html><html lang="es"><body style="margin:0;font-family:Arial,Helvetica,sans-serif;background:#f1f4f0">'
            . '<div style="max-width:520px;margin:24px auto;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e0e3df">'
            . '<div style="background:#16482b;color:#ffffff;padding:20px 24px">'
            . '<h2 style="margin:0;font-size:18px">' . htmlspecialchars($titulo) . '</h2>'
            . '</div>'
            . '<div style="padding:24px;color:#191c1a;font-size:14px;line-height:1.6">'
            . $cuerpo
            . '</div>'
            . '<div style="padding:12px 24px;background:#f1f4f0;color:#414942;font-size:12px">'
            . 'Este es un correo automático de seguridad de DACHI. No respondas a este mensaje.'
            . '</div>'
            . '</div></body></html>';
    }
}