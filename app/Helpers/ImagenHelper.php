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
