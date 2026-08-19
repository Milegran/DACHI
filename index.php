<?php
// Punto de entrada de autenticación DACHI (diseño v3).
// Router delgado: redirige sesiones activas y sirve la vista de login.
// La lógica de autenticación (JSON) vive en public/api/auth.php.

require_once __DIR__ . '/app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

// BLOQUE VERIFICAR SESION ACTIVA
if (isset($_SESSION['usuario'])) {
    $rolSesion = strtolower(trim($_SESSION['usuario']['nom_rol'] ?? ''));
    $redirect = match ($rolSesion) {
        'administrador', 'admin' => 'admin.php',
        'logistico' => 'logistica.php',
        'productor' => 'views/producer/productor_tablero.php',
        default => 'panel.php'
    };
    header("Location: $redirect");
    exit();
}

require __DIR__ . '/login.php';