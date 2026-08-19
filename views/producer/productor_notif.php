<?php

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/productor_panel_data.php';
require_once __DIR__ . '/../../app/Repositories/NotificacionRepository.php';

if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'No autorizado']);
    exit;
}

$usuarioActual = $_SESSION['usuario'];
$rolSesion = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
if (!in_array($rolSesion, ['productor', 'administrador', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Acceso denegado']);
    exit;
}

$idProductor = (int) ($usuarioActual['id'] ?? 0);
$accion = (string) ($_POST['accion'] ?? '');
$repo = new NotificacionRepository($conn);

header('Content-Type: application/json; charset=UTF-8');

switch ($accion) {
    case 'listar':
        $notificaciones = $repo->listarParaUsuario($idProductor, 20);
        echo json_encode([
            'status' => 'success',
            'notificaciones' => $notificaciones,
            'noLeidas' => $repo->noLeidas($idProductor),
        ]);
        break;

    case 'marcar':
        $id = isset($_POST['id']) ? (int) $_POST['id'] : null;
        $repo->marcarLeidas($idProductor, $id);
        echo json_encode([
            'status' => 'success',
            'noLeidas' => $repo->noLeidas($idProductor),
        ]);
        break;

    default:
        echo json_encode(['status' => 'error', 'message' => 'Acción no válida']);
        break;
}

$conn->close();