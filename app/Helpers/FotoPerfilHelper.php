<?php

/**
 * Foto de perfil de usuario (consumidor, productor y demas roles).
 *
 * La ruta relativa (img/perfiles/...) vive en usuarios.foto_perfil. Para no
 * consultar la BD en cada pagina se guarda tambien en la sesion
 * ($_SESSION['usuario']['foto_perfil']); el endpoint de subida la mantiene
 * actualizada.
 */
class FotoPerfilHelper
{
    public const CARPETA = 'img/perfiles/';

    /**
     * Ruta relativa a la raiz del proyecto o '' si el usuario no tiene foto.
     */
    public static function ruta(int $idUsuario): string
    {
        if ($idUsuario <= 0) {
            return '';
        }
        if (isset($_SESSION['usuario']) && (int) ($_SESSION['usuario']['id'] ?? 0) === $idUsuario
            && array_key_exists('foto_perfil', $_SESSION['usuario'])) {
            return self::sanear((string) $_SESSION['usuario']['foto_perfil']);
        }

        $ruta = '';
        try {
            $ruta = self::sanear(self::leerDeBd($idUsuario));
        } catch (Throwable $e) {
            return '';
        }

        if (isset($_SESSION['usuario']) && (int) ($_SESSION['usuario']['id'] ?? 0) === $idUsuario) {
            $_SESSION['usuario']['foto_perfil'] = $ruta;
        }
        return $ruta;
    }

    /**
     * Lee la ruta guardada. Algunas vistas cierran la conexion compartida
     * antes de pintar la pagina; en ese caso se abre una propia, breve.
     */
    private static function leerDeBd(int $idUsuario): string
    {
        require_once __DIR__ . '/../Core/Database.php';
        $propia = null;
        try {
            $conn = Database::getInstance()->connection();
            $stmt = $conn->prepare('SELECT foto_perfil FROM usuarios WHERE id = ?');
        } catch (Throwable $e) {
            $propia = Database::nuevaConexion();
            $conn = $propia;
            $stmt = $conn->prepare('SELECT foto_perfil FROM usuarios WHERE id = ?');
        }
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($propia !== null) {
            $propia->close();
        }
        return (string) ($fila['foto_perfil'] ?? '');
    }

    /**
     * Solo se aceptan archivos propios de img/perfiles/ (nunca URLs externas
     * ni rutas con "..").
     */
    public static function sanear(string $ruta): string
    {
        if (!preg_match('#^img/perfiles/[A-Za-z0-9_.-]+\.(jpg|png|webp)$#', $ruta) || str_contains($ruta, '..')) {
            return '';
        }
        return $ruta;
    }

    /**
     * Etiquetas para el <head>/<body>: CSS, configuracion y script.
     * $base es la ruta relativa a la raiz ('', '../', '../../').
     */
    private static bool $headEmitido = false;

    public static function yaEmitido(): bool
    {
        return self::$headEmitido;
    }

    public static function head(int $idUsuario, string $base = ''): string
    {
        self::$headEmitido = true;
        $ruta = self::ruta($idUsuario);
        $cfg = json_encode([
            'base' => $base,
            'url' => $ruta !== '' ? $base . $ruta : '',
            'endpoint' => $base . 'public/api/foto_perfil.php',
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $v = '20261209b';
        return '<link href="' . $base . 'css/dachi-foto-perfil.css?v=' . $v . '" rel="stylesheet" />' . "\n"
            . '    <script>window.DACHI_FOTO = ' . $cfg . ';</script>' . "\n"
            . '    <script defer src="' . $base . 'js/dachi-foto-perfil.js?v=' . $v . '"></script>';
    }
}
