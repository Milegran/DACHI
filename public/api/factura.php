<?php
// Factura de un pedido (JSON). GET ?id_pedido=N
// La ve el consumidor dueño del pedido, el productor del pedido y el administrador.
// El productor ademas ve la comision de DACHI y lo que le queda neto.
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function facResponder(array $d, int $c = 200): void { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (!isset($_SESSION['usuario']['id'])) { facResponder(['status' => 'error', 'message' => 'Inicia sesión para continuar'], 401); }
require_once __DIR__ . '/../../conexion.php';

$idUsuario = (int) $_SESSION['usuario']['id'];
$rol = strtolower(trim((string) ($_SESSION['usuario']['nom_rol'] ?? '')));
$idPedido = (int) ($_GET['id_pedido'] ?? 0);

$stmt = $conn->prepare(
    "SELECT p.id, p.id_consumer, p.fecha, p.total_compra, p.estado_detallado, p.fecha_limite_entrega, m.nombre AS metodo
     FROM pedidos p JOIN metodos m ON m.id = p.metodo_pago WHERE p.id = ?"
);
$stmt->bind_param('i', $idPedido);
$stmt->execute();
$ped = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$ped) { facResponder(['status' => 'error', 'message' => 'No encontramos ese pedido.'], 404); }

$stmt = $conn->prepare(
    "SELECT ip.cantidad, ip.precio_unitario, ip.subtotal, pr.nombre, pr.unidad_vendida, pr.codigo, pr.id_usuario AS id_productor
     FROM info_pedidos ip JOIN productos pr ON pr.id = ip.id_productos WHERE ip.id_pedidos = ? ORDER BY ip.id"
);
$stmt->bind_param('i', $idPedido);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$idProductor = $items ? (int) $items[0]['id_productor'] : 0;

$esAdmin = in_array($rol, ['administrador', 'admin'], true);
$esCliente = (int) $ped['id_consumer'] === $idUsuario;
$esProductor = $idProductor === $idUsuario;
if (!$esAdmin && !$esCliente && !$esProductor) { facResponder(['status' => 'error', 'message' => 'Esta factura no es tuya.'], 403); }

$usr = function (int $id) use ($conn): array {
    $s = $conn->prepare("SELECT nombre, apellido, cedula, correo, telefono, nombre_negocio, tipo_productor, finca_provincia, finca_distrito, finca_corregimiento, finca_direccion FROM usuarios WHERE id = ?");
    $s->bind_param('i', $id);
    $s->execute();
    $r = $s->get_result()->fetch_assoc() ?: [];
    $s->close();
    return $r;
};
$cli = $usr((int) $ped['id_consumer']);
$pro = $usr($idProductor);

$stmt = $conn->prepare("SELECT provincia, distrito, corregimiento, detalle, referencia FROM direccion WHERE id_usuario = ? LIMIT 1");
$idc = (int) $ped['id_consumer'];
$stmt->bind_param('i', $idc);
$stmt->execute();
$dir = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();

$stmt = $conn->prepare("SELECT monto_productos, porcentaje_comision, monto_comision, total_pagado, estado FROM pagos WHERE id_pedido = ? LIMIT 1");
$stmt->bind_param('i', $idPedido);
$stmt->execute();
$pago = $stmt->get_result()->fetch_assoc() ?: [];
$stmt->close();
$conn->close();

$subtotal = array_sum(array_map(fn ($i) => (float) $i['subtotal'], $items));
$nombre = fn (array $u) => trim(($u['nombre'] ?? '') . ' ' . ($u['apellido'] ?? ''));
$respuesta = [
    'status' => 'success',
    'factura' => [
        'numero' => 'DAC-' . str_pad((string) $ped['id'], 6, '0', STR_PAD_LEFT),
        'id_pedido' => (int) $ped['id'],
        'fecha' => $ped['fecha'],
        'estado' => $ped['estado_detallado'],
        'metodo_pago' => $ped['metodo'],
        'estado_pago' => $pago['estado'] ?? 'pendiente',
        'cliente' => [
            'nombre' => $nombre($cli), 'cedula' => $cli['cedula'] ?? '', 'correo' => $cli['correo'] ?? '', 'telefono' => $cli['telefono'] ?? '',
            'direccion' => trim(implode(', ', array_filter([$dir['detalle'] ?? '', $dir['corregimiento'] ?? '', $dir['distrito'] ?? '', $dir['provincia'] ?? '']))),
            'referencia' => $dir['referencia'] ?? '',
        ],
        'proveedor' => [
            'negocio' => $pro['nombre_negocio'] ?: $nombre($pro), 'nombre' => $nombre($pro), 'tipo' => $pro['tipo_productor'] ?? '',
            'correo' => $pro['correo'] ?? '', 'telefono' => $pro['telefono'] ?? '',
            'ubicacion' => trim(implode(', ', array_filter([$pro['finca_direccion'] ?? '', $pro['finca_corregimiento'] ?? '', $pro['finca_distrito'] ?? '', $pro['finca_provincia'] ?? '']))),
        ],
        'items' => array_map(fn ($i) => [
            'codigo' => $i['codigo'], 'nombre' => $i['nombre'], 'unidad' => $i['unidad_vendida'] ?: 'unidad',
            'cantidad' => (int) $i['cantidad'], 'precio' => (float) $i['precio_unitario'], 'subtotal' => (float) $i['subtotal'],
        ], $items),
        'subtotal' => round($subtotal, 2),
        'total' => (float) $ped['total_compra'],
    ],
];
if ($esProductor || $esAdmin) {
    $pct = isset($pago['porcentaje_comision']) ? (float) $pago['porcentaje_comision'] : 0.0;
    $com = isset($pago['monto_comision']) ? (float) $pago['monto_comision'] : round($subtotal * $pct / 100, 2);
    $respuesta['factura']['productor'] = ['comision_pct' => $pct, 'comision' => $com, 'neto' => round($subtotal - $com, 2)];
}
facResponder($respuesta);
