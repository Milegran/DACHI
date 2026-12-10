<?php
// API de calificaciones (JSON).
//   POST accion=calificar            (consumidor) id_pedido, id_producto, tipo=producto|productor, estrellas, comentario
//   POST accion=calificar_consumidor (productor)  id_pedido, estrellas, comentario
//   POST accion=responder            (productor)  id_calificacion, respuesta
// El token CSRF lo valida SecurityBootstrap::sessionStart().
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function calResponder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    calResponder(['status' => 'error', 'message' => 'Método no permitido'], 405);
}
if (!isset($_SESSION['usuario']['id'])) {
    calResponder(['status' => 'error', 'message' => 'Inicia sesión para continuar'], 401);
}

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Services/CalificacionService.php';

$id = (int) $_SESSION['usuario']['id'];
$rol = strtolower(trim((string) ($_SESSION['usuario']['nom_rol'] ?? '')));
$servicio = new CalificacionService($conn);
$accion = (string) ($_POST['accion'] ?? '');

$rolOk = static fn (string $esperado): bool => $rol === $esperado;
if ($accion === 'calificar' && $rolOk('consumidor')) {
    $r = $servicio->calificarCompra($id, (int) ($_POST['id_pedido'] ?? 0), (int) ($_POST['id_producto'] ?? 0),
        (string) ($_POST['tipo'] ?? ''), (int) ($_POST['estrellas'] ?? 0), (string) ($_POST['comentario'] ?? ''));
} elseif ($accion === 'calificar_consumidor' && $rolOk('productor')) {
    $r = $servicio->calificarConsumidor($id, (int) ($_POST['id_pedido'] ?? 0), (int) ($_POST['estrellas'] ?? 0), (string) ($_POST['comentario'] ?? ''));
} elseif ($accion === 'responder' && $rolOk('productor')) {
    $r = $servicio->responder($id, (int) ($_POST['id_calificacion'] ?? 0), (string) ($_POST['respuesta'] ?? ''));
} else {
    $r = ['status' => 'error', 'message' => 'Acción no disponible para tu cuenta.'];
}
$conn->close();
calResponder($r, $r['status'] === 'success' ? 200 : 422);
