<?php
/**
 * 026 - Pagos y comisiones de los pedidos existentes.
 *
 * Hasta ahora ninguna compra registraba su cobro (tabla pagos) ni la
 * comision de DACHI (tabla comisiones), asi que Reportes, "Pagos y
 * Comisiones" del admin y el panel de pagos del productor mostraban cero.
 * PedidoRepository::registrarCompra ya lo hace para pedidos nuevos; este
 * script crea las filas de los pedidos anteriores que no tienen pago:
 *   - cancelado y pagado en efectivo -> no genero cobro, se omite
 *   - cancelado y pagado en linea    -> 'reembolsado'
 *   - entregado o pagado en linea    -> 'recibido'
 *   - resto (efectivo sin entregar)  -> 'pendiente'
 * La comision es 5 % del total del pedido. Repetible (solo toca pedidos sin pago).
 *
 * Uso:  php docs/migraciones/026_pagos_y_comisiones_pedidos.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por linea de comandos.');
}
require_once __DIR__ . '/../../conexion.php';

const EFECTIVO = 2;
const PORCENTAJE = 5.00;

$res = $conn->query(
    "SELECT p.id, p.fecha, p.total_compra, p.metodo_pago, p.estado_detallado
     FROM pedidos p LEFT JOIN pagos g ON g.id_pedido = p.id
     WHERE g.id IS NULL ORDER BY p.id"
);
$insPago = $conn->prepare(
    "INSERT INTO pagos (id_pedido, monto_productos, costo_logistica, porcentaje_comision, monto_comision, total_pagado, metodo_pago, estado, fecha_pago)
     VALUES (?, ?, 0, ?, ?, ?, ?, ?, ?)"
);
$insCom = $conn->prepare("INSERT INTO comisiones (id_pedido, porcentaje, monto, fecha) SELECT ?, ?, ?, ? FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM comisiones WHERE id_pedido = ?)");

$creados = 0;
$omitidos = 0;
while ($p = $res->fetch_assoc()) {
    $idPedido = (int) $p['id'];
    $metodo = (int) $p['metodo_pago'];
    $efectivo = $metodo === EFECTIVO;
    $estadoPedido = (string) $p['estado_detallado'];

    if ($estadoPedido === 'cancelado') {
        if ($efectivo) {
            $omitidos++;
            continue;
        }
        $estadoPago = 'reembolsado';
    } elseif ($estadoPedido === 'entregado' || !$efectivo) {
        $estadoPago = 'recibido';
    } else {
        $estadoPago = 'pendiente';
    }

    $monto = (float) $p['total_compra'];
    $porcentaje = PORCENTAJE;
    $comision = round($monto * $porcentaje / 100, 2);
    $fecha = $p['fecha'] . ' 12:00:00';

    $insPago->bind_param('iddddiss', $idPedido, $monto, $porcentaje, $comision, $monto, $metodo, $estadoPago, $fecha);
    $insPago->execute();
    if ($estadoPago !== 'reembolsado') {
        $insCom->bind_param('iddsi', $idPedido, $porcentaje, $comision, $fecha, $idPedido);
        $insCom->execute();
    }
    $creados++;
}
echo "Pagos creados: $creados, omitidos (cancelados en efectivo): $omitidos" . PHP_EOL;
