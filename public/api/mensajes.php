<?php
// API de mensajes (JSON).
//   POST accion=contactar_productor id_producto, asunto?, cuerpo          (consumidor)  CU-22
//   POST accion=contactar_pedido    id_pedido, motivo?, cuerpo            (consumidor)  mensaje sobre un pedido
//   POST accion=responder           id_hilo, cuerpo                       (participante) CU-23
//   POST accion=soporte             asunto, cuerpo                        (cualquier usuario) CU-36
//   POST accion=marcar_leido        id_hilo
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function msgResponder(array $d, int $c = 200): void { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { msgResponder(['status' => 'error', 'message' => 'Método no permitido'], 405); }
if (!isset($_SESSION['usuario']['id'])) { msgResponder(['status' => 'error', 'message' => 'Inicia sesión para continuar'], 401); }

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Services/MensajeService.php';

$id = (int) $_SESSION['usuario']['id'];
$rol = strtolower(trim((string) ($_SESSION['usuario']['nom_rol'] ?? '')));
$svc = new MensajeService($conn);
switch ((string) ($_POST['accion'] ?? '')) {
    case 'contactar_productor':
        $r = $rol === 'consumidor'
            ? $svc->contactarProductor($id, (int) ($_POST['id_producto'] ?? 0), (string) ($_POST['asunto'] ?? ''), (string) ($_POST['cuerpo'] ?? ''))
            : ['status' => 'error', 'message' => 'Solo los consumidores pueden escribirle a un productor.'];
        break;
    case 'contactar_pedido':
        $r = $rol === 'consumidor'
            ? $svc->contactarPorPedido($id, (int) ($_POST['id_pedido'] ?? 0), (string) ($_POST['motivo'] ?? ''), (string) ($_POST['cuerpo'] ?? ''))
            : ['status' => 'error', 'message' => 'Solo el consumidor del pedido puede escribir desde aquí.'];
        break;
    case 'responder':
        $r = $svc->responder($id, (int) ($_POST['id_hilo'] ?? 0), (string) ($_POST['cuerpo'] ?? ''), (string) ($_POST['para'] ?? ''));
        break;
    case 'soporte':
        $r = $svc->escribirSoporte($id, (string) ($_POST['asunto'] ?? ''), (string) ($_POST['cuerpo'] ?? ''));
        break;
    case 'marcar_leido':
        $svc->marcarHiloLeido($id, (int) ($_POST['id_hilo'] ?? 0));
        $r = ['status' => 'success', 'sinLeer' => $svc->totalSinLeer($id)];
        break;
    case 'marcar_notificaciones':
        require_once __DIR__ . '/../../app/Repositories/NotificacionRepository.php';
        (new NotificacionRepository($conn))->marcarLeidas($id);
        $r = ['status' => 'success'];
        break;
    default:
        $r = ['status' => 'error', 'message' => 'Acción no válida'];
}
$conn->close();
msgResponder($r, $r['status'] === 'success' ? 200 : 422);
