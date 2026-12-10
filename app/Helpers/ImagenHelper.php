<?php

function urlImagen(?string $ruta): string
{
    if ($ruta === null || trim($ruta) === '') {
        return '';
    }
    $ruta = trim($ruta);
    if (preg_match('#^https?://#i', $ruta) || str_starts_with($ruta, '/') || str_starts_with($ruta, 'data:')) {
        return $ruta;
    }
    return baseWebPath() . '/' . ltrim($ruta, '/');
}

/**
 * Genera la URL para servir una imagen BLOB de producto de productor.
 * Si imagenId es null o 0, devuelve cadena vacia.
 */
function urlImagenProductor(?int $imagenId): string
{
    if ($imagenId === null || $imagenId <= 0) {
        return '';
    }
    return baseWebPath() . '/public/imagen_productor.php?id=' . $imagenId;
}

/**
 * Obtiene la URL de imagen de un producto: BLOB (imagen_id) o fallback a ruta legacy.
 */
function urlImagenProducto(array $producto): string
{
    $imagenId = $producto['imagen_id'] ?? null;
    if ($imagenId !== null && $imagenId !== 0 && $imagenId !== '0' && $imagenId !== '') {
        return urlImagenProductor((int) $imagenId);
    }
    return urlImagen($producto['imagen'] ?? '');
}

function baseWebPath(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $documentRoot = str_replace('\\', '/', rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/'));
    $appRoot = str_replace('\\', '/', dirname(__DIR__, 2));
    if ($documentRoot !== '' && str_starts_with($appRoot, $documentRoot)) {
        $base = rtrim(substr($appRoot, strlen($documentRoot)), '/');
    } else {
        $base = '';
    }
    return $base;
}
