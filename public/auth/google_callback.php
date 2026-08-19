<?php
// ============================================================
// Callback OAuth 2.0 de Google (Fase 7).
// Recibe code+state, valida el state (anti-CSRF), intercambia el
// código por el perfil y arranca la sesión segura.
// ============================================================

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

require_once __DIR__ . '/../../app/Services/GoogleAuthService.php';

$svc = new GoogleAuthService();

if (!$svc->estaConfigurado()) {
    header('Location: ../../login.php?google=no');
    exit();
}

if (!empty($_GET['error'])) {
    header('Location: ../../login.php?google=denegado');
    exit();
}

$code = (string) ($_GET['code'] ?? '');
$state = (string) ($_GET['state'] ?? '');
if ($code === '' || $state === '') {
    header('Location: ../../login.php?google=error');
    exit();
}

$resultado = $svc->procesarCallback($code, $state);
if (($resultado['status'] ?? '') !== 'success') {
    header('Location: ../../login.php?google=error');
    exit();
}

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Controllers/GoogleAuthController.php';

$controller = new GoogleAuthController($conn);
$auth = $controller->autenticar($resultado['usuario'], true);
$conn->close();

if (($auth['status'] ?? '') !== 'success') {
    header('Location: ../../login.php?google=error');
    exit();
}

header('Location: ../../' . $auth['redirect']);
exit();