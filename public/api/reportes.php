<?php
// CU-41: un consumidor reporta un producto (POST accion=reportar id_producto motivo).
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
header('Content-Type: application/json; charset=utf-8');
function repResponder(array $d, int $c = 200): void { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { repResponder(['status' => 'error', 'message' => 'Método no permitido'], 405); }
if (!isset($_SESSION['usuario']['id'])) { repResponder(['status' => 'error', 'message' => 'Inicia sesión para continuar'], 401); }
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Repositories/NotificacionRepository.php';
$id = (int) $_SESSION['usuario']['id'];
$idProducto = (int) ($_POST['id_producto'] ?? 0);
$motivo = trim((string) ($_POST['motivo'] ?? ''));
if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > 400) {
    repResponder(['status' => 'error', 'message' => 'Cuéntanos el motivo (entre 5 y 400 letras).'], 422);
}
$stmt = $conn->prepare("SELECT id, nombre FROM productos WHERE id = ?");
$stmt->bind_param('i', $idProducto);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$p) { repResponder(['status' => 'error', 'message' => 'Producto no encontrado.'], 404); }
$stmt = $conn->prepare("SELECT 1 FROM producto_reportes WHERE id_producto = ? AND id_usuario = ? AND estado = 'pendiente'");
$stmt->bind_param('ii', $idProducto, $id);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) { repResponder(['status' => 'error', 'message' => 'Ya reportaste este producto; lo estamos revisando.'], 422); }
$stmt->close();
$stmt = $conn->prepare("INSERT INTO producto_reportes (id_producto, id_usuario, motivo) VALUES (?, ?, ?)");
$stmt->bind_param('iis', $idProducto, $id, $motivo);
$stmt->execute();
$stmt->close();
try {
    (new NotificacionRepository($conn))->insertarParaAdmins('producto_reportado', 'Producto reportado', $p['nombre'] . ': ' . mb_substr($motivo, 0, 120), 'admin.php?accion=centro_control');
} catch (Throwable $e) {}
$conn->close();
repResponder(['status' => 'success', 'message' => 'Gracias. Recibimos tu reporte y lo revisaremos.']);
