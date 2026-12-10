<?php

require_once __DIR__ . '/../../Repositories/NotificacionRepository.php';

/**
 * Acciones del productor sobre sus pedidos.
 *   CU-25 Confirmar pedido            pendiente       -> en_preparacion
 *   CU-26 Rechazar pedido             pendiente       -> cancelado (devuelve stock y ajusta el pago)
 *   CU-27 Entregar a proveedor logistico  en_preparacion -> marca "listo / entregado a logistica"
 * Cada accion avisa a quien corresponde (CU-35).
 */
class ProductorPedidoService
{
    private const MAX_MOTIVO = 250;

    public function __construct(private mysqli $conn)
    {
    }

    /** Devuelve el pedido solo si incluye productos de este productor. */
    private function pedidoDelProductor(int $idPedido, int $idProductor): ?array
    {
        if ($idPedido <= 0 || $idProductor <= 0) {
            return null;
        }
        $stmt = $this->conn->prepare(
            "SELECT ped.id, ped.id_consumer, ped.estado_detallado, ped.metodo_pago, ped.fecha_entrega_logistica
             FROM pedidos ped
             WHERE ped.id = ?
               AND EXISTS (SELECT 1 FROM info_pedidos ip JOIN productos p ON p.id = ip.id_productos
                           WHERE ip.id_pedidos = ped.id AND p.id_usuario = ?)"
        );
        $stmt->bind_param('ii', $idPedido, $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $fila ?: null;
    }

    public function confirmar(int $idPedido, int $idProductor): array
    {
        $p = $this->pedidoDelProductor($idPedido, $idProductor);
        if (!$p) {
            return ['ok' => false, 'msg' => 'No encontramos ese pedido en tu cuenta.'];
        }
        if ($p['estado_detallado'] !== 'pendiente') {
            return ['ok' => false, 'msg' => 'Ese pedido ya no está esperando confirmación.'];
        }
        $stmt = $this->conn->prepare("UPDATE pedidos SET estado_detallado = 'en_preparacion', estado = 1, fecha_confirmacion = NOW() WHERE id = ? AND estado_detallado = 'pendiente'");
        $stmt->bind_param('i', $idPedido);
        $stmt->execute();
        $stmt->close();

        $this->avisar((int) $p['id_consumer'], 'pedido_confirmado', 'Tu pedido #' . $idPedido . ' fue confirmado',
            'El productor confirmó tu pedido y ya lo está preparando.', 'public/seguimiento.php');
        return ['ok' => true, 'msg' => 'Pedido #' . $idPedido . ' confirmado. Ahora prepáralo para la entrega.'];
    }

    public function rechazar(int $idPedido, int $idProductor, string $motivo): array
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            return ['ok' => false, 'msg' => 'Escribe el motivo por el que rechazas el pedido.'];
        }
        if (mb_strlen($motivo) < 5 || mb_strlen($motivo) > self::MAX_MOTIVO) {
            return ['ok' => false, 'msg' => 'El motivo debe tener entre 5 y ' . self::MAX_MOTIVO . ' caracteres.'];
        }
        $p = $this->pedidoDelProductor($idPedido, $idProductor);
        if (!$p) {
            return ['ok' => false, 'msg' => 'No encontramos ese pedido en tu cuenta.'];
        }
        if ($p['estado_detallado'] !== 'pendiente') {
            return ['ok' => false, 'msg' => 'Solo se puede rechazar un pedido que aún no confirmaste.'];
        }

        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare("UPDATE pedidos SET estado_detallado = 'cancelado', motivo_rechazo = ? WHERE id = ? AND estado_detallado = 'pendiente'");
            $stmt->bind_param('si', $motivo, $idPedido);
            $stmt->execute();
            $stmt->close();

            // El stock vuelve a la tienda.
            $stmt = $this->conn->prepare(
                "UPDATE productos p JOIN info_pedidos ip ON ip.id_productos = p.id
                 SET p.cantidad = p.cantidad + ip.cantidad
                 WHERE ip.id_pedidos = ? AND p.id_usuario = ?"
            );
            $stmt->bind_param('ii', $idPedido, $idProductor);
            $stmt->execute();
            $stmt->close();

            // Pago: lo ya cobrado se reembolsa; el efectivo pendiente nunca se cobró y se quita.
            $stmt = $this->conn->prepare("UPDATE pagos SET estado = 'reembolsado' WHERE id_pedido = ? AND estado = 'recibido'");
            $stmt->bind_param('i', $idPedido);
            $stmt->execute();
            $stmt->close();
            $stmt = $this->conn->prepare("DELETE FROM comisiones WHERE id_pedido = ? AND id_pedido IN (SELECT id_pedido FROM pagos WHERE id_pedido = ? AND estado = 'pendiente')");
            $stmt->bind_param('ii', $idPedido, $idPedido);
            $stmt->execute();
            $stmt->close();
            $stmt = $this->conn->prepare("DELETE FROM pagos WHERE id_pedido = ? AND estado = 'pendiente'");
            $stmt->bind_param('i', $idPedido);
            $stmt->execute();
            $stmt->close();

            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            return ['ok' => false, 'msg' => 'No pudimos rechazar el pedido. Intenta de nuevo.'];
        }

        $this->avisar((int) $p['id_consumer'], 'pedido_rechazado', 'Tu pedido #' . $idPedido . ' fue rechazado',
            'Motivo: ' . $motivo, 'public/seguimiento.php');
        return ['ok' => true, 'msg' => 'Pedido #' . $idPedido . ' rechazado. El cliente ya fue avisado.'];
    }

    public function entregarALogistica(int $idPedido, int $idProductor): array
    {
        $p = $this->pedidoDelProductor($idPedido, $idProductor);
        if (!$p) {
            return ['ok' => false, 'msg' => 'No encontramos ese pedido en tu cuenta.'];
        }
        if ($p['estado_detallado'] !== 'en_preparacion') {
            return ['ok' => false, 'msg' => 'Primero confirma el pedido y prepáralo.'];
        }
        if (!empty($p['fecha_entrega_logistica'])) {
            return ['ok' => false, 'msg' => 'Ya avisaste que entregaste este pedido a logística.'];
        }
        $stmt = $this->conn->prepare("UPDATE pedidos SET fecha_entrega_logistica = NOW() WHERE id = ?");
        $stmt->bind_param('i', $idPedido);
        $stmt->execute();
        $stmt->close();

        $logisticos = $this->conn->query("SELECT id FROM usuarios WHERE id_rol = 3 AND estado = 'activo'");
        while ($logisticos && ($l = $logisticos->fetch_assoc())) {
            $this->avisar((int) $l['id'], 'recogida_lista', 'Pedido #' . $idPedido . ' listo para recoger',
                'El productor entregó el pedido y espera que logística lo lleve al cliente.', 'logistica.php');
        }
        $this->avisar((int) $p['id_consumer'], 'pedido_listo', 'Tu pedido #' . $idPedido . ' está listo',
            'El productor ya entregó tu pedido al proveedor logístico.', 'public/seguimiento.php');
        return ['ok' => true, 'msg' => 'Listo: avisamos a logística que el pedido #' . $idPedido . ' está entregado.'];
    }

    /** CU-30: una fila por producto vendido, para el reporte de ventas. */
    public function ventasParaExportar(int $idProductor, ?string $desde, ?string $hasta): array
    {
        $sql = "SELECT ped.id AS pedido, ped.fecha, CONCAT(u.nombre, ' ', u.apellido) AS cliente, p.nombre AS producto,
                       ip.cantidad, p.unidad_vendida AS unidad, ip.precio_unitario, ip.subtotal, ped.estado_detallado AS estado,
                       m.nombre AS metodo, COALESCE(g.porcentaje_comision, 0) AS porcentaje, g.estado AS estado_pago
                FROM info_pedidos ip
                JOIN productos p ON p.id = ip.id_productos
                JOIN pedidos ped ON ped.id = ip.id_pedidos
                JOIN usuarios u ON u.id = ped.id_consumer
                LEFT JOIN metodos m ON m.id = ped.metodo_pago
                LEFT JOIN pagos g ON g.id_pedido = ped.id
                WHERE p.id_usuario = ?";
        $tipos = 'i';
        $params = [$idProductor];
        if ($desde !== null) { $sql .= " AND ped.fecha >= ?"; $tipos .= 's'; $params[] = $desde; }
        if ($hasta !== null) { $sql .= " AND ped.fecha <= ?"; $tipos .= 's'; $params[] = $hasta; }
        $sql .= " ORDER BY ped.fecha DESC, ped.id DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($tipos, ...$params);
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $filas;
    }

    private function avisar(int $idUsuario, string $tipo, string $titulo, string $mensaje, string $destino): void
    {
        try {
            (new NotificacionRepository($this->conn))->insertar($idUsuario, $tipo, $titulo, $mensaje, $destino);
        } catch (Throwable $e) {
            // Un aviso que falla no debe tumbar la acción principal.
        }
    }
}
