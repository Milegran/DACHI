<?php
/**
 * Modal de Configuracion de la cuenta (Mi cuenta, Seguridad, Apariencia,
 * Privacidad) para los paneles que no son panel.php: administracion y
 * productor. El consumidor lo incluye directamente desde panel.php.
 *
 * Uso (al final del <body>, despues de cargar el layout):
 *   <?= AjustesHelper::render('', 'public/api/cuenta.php', 'admin.php?logout=1') ?>
 *
 * $base         prefijo hasta la raiz del proyecto ('' o '../../').
 * $logoutUrl    destino de "Cerrar sesion" (relativo a la pagina actual).
 */
class AjustesHelper
{
    private const VERSION = '20261212e';

    public static function render(string $base, string $logoutUrl): string
    {
        $sesion = $_SESSION['usuario'] ?? null;
        if (!is_array($sesion) || empty($sesion['id'])) {
            return '';
        }

        $rolSesion = strtolower(trim((string) ($sesion['nom_rol'] ?? '')));
        $rolActual = $rolSesion === 'administrador' ? 'admin' : $rolSesion;
        $usuarioActual = [
            'id' => (int) $sesion['id'],
            'nombre' => (string) ($sesion['nombre'] ?? ''),
            'apellido' => (string) ($sesion['apellido'] ?? ''),
            'correo' => (string) ($sesion['correo'] ?? ''),
            'telefono' => (string) ($sesion['telefono'] ?? ''),
        ];

        $ajustes = isset($_COOKIE['dachi_ajustes']) ? json_decode((string) $_COOKIE['dachi_ajustes'], true) : [];
        $ajustes = is_array($ajustes) ? $ajustes : [];

        $cuentaInfo = ['mfa' => false, 'pass_cambiada' => null, 'registro' => null, 'google' => false];
        try {
            // Conexion propia: algunas vistas cierran la compartida antes de pintar.
            $conn = Database::nuevaConexion();
            $stmt = $conn->prepare('SELECT mfa_habilitado, contrasena_cambiada_en, fecha_registro, google_id FROM usuarios WHERE id = ?');
            $stmt->bind_param('i', $usuarioActual['id']);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc() ?: [];
            $stmt->close();
            $conn->close();
            $cuentaInfo = [
                'mfa' => !empty($fila['mfa_habilitado']),
                'pass_cambiada' => $fila['contrasena_cambiada_en'] ?? null,
                'registro' => $fila['fecha_registro'] ?? null,
                'google' => !empty($fila['google_id']),
            ];
        } catch (\Throwable $e) {
            // Sin datos de cuenta el modal sigue funcionando.
        }

        $ajustesBase = $base;
        $ajustesEndpoint = $base . 'public/api/cuenta.php';
        $ajustesSeguridad = $base . 'public/seguridad.php';
        $ajustesLogout = $logoutUrl;

        require_once __DIR__ . '/FotoPerfilHelper.php';
        ob_start();
        if (!FotoPerfilHelper::yaEmitido()) {
            echo FotoPerfilHelper::head($usuarioActual['id'], $base) . "\n";
        }
        echo '<link href="' . $base . 'css/dachi-ajustes.css?v=' . self::VERSION . '" rel="stylesheet" />' . "\n";
        require __DIR__ . '/../../public/partials/ajustes_modal.php';
        echo "\n" . '<script src="' . $base . 'js/dachi-ajustes.js?v=' . self::VERSION . '"></script>' . "\n";
        return (string) ob_get_clean();
    }
}
