<?php
// ============================================================
// Inicio del flujo OAuth 2.0 de Google (Fase 7).
// Con credenciales vacías (local) redirige a login.php con aviso.
// ============================================================

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

require_once __DIR__ . '/../../app/Services/GoogleAuthService.php';

$svc = new GoogleAuthService();
if (!$svc->estaConfigurado()) {
    header('Location: ../../login.php?google=no');
    exit();
}

header('Location: ' . $svc->obtenerUrlAutorizacion());
exit();