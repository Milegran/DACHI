<?php

require_once __DIR__ . '/../Repositories/NotificacionRepository.php';

/**
 * Calificaciones y opiniones.
 *   CU-18 Calificar producto        (consumidor, pedido entregado)
 *   CU-19 Calificar productor       (consumidor, pedido entregado)
 *   CU-20 Calificar consumidor      (productor, pedido entregado)
 *   CU-21 Responder reseña          (productor responde a una calificacion de su producto/ de el)
 */
class CalificacionService
{
    public function __construct(private mysqli $conn)
    {
    }

    private function validarTexto(string $comentario): ?string
    {
        if (mb_strlen($comentario) > 250) {
            return 'El comentario puede tener hasta 250 caracteres (tienes ' . mb_strlen($comentario) . ').';
        }
        return null;
    }

    private function pedidoEntregado(int $idPedido): ?array
    {
        $stmt = $this->conn->prepare("SELECT id, id_consumer, estado_detallado FROM pedidos WHERE id = ?");
        $stmt->bind_param('i', $idPedido);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $p ?: null;
    }

    /** CU-18 / CU-19 */
    public function calificarCompra(int $idConsumer, int $idPedido, int $idProducto, string $tipo, int $estrellas, string $comentario): array
    {
        $comentario = trim($comentario);
        if (!in_array($tipo, ['producto', 'productor'], true)) {
            return ['status' => 'error', 'message' => 'Elige si calificas el producto o al productor.'];
        }
        if ($estrellas < 1 || $estrellas > 5) {
            return ['status' => 'error', 'message' => 'Elige de 1 a 5 estrellas.', 'campo' => 'estrellas'];
        }
        if ($e = $this->validarTexto($comentario)) {
            return ['status' => 'error', 'message' => $e, 'campo' => 'comentario'];
        }
        $pedido = $this->pedidoEntregado($idPedido);
        if (!$pedido || (int) $pedido['id_consumer'] !== $idConsumer) {
            return ['status' => 'error', 'message' => 'No encontramos ese pedido en tu cuenta.'];
        }
        if ($pedido['estado_detallado'] !== 'entregado') {
            return ['status' => 'error', 'message' => 'Podrás calificar cuando recibas tu pedido.'];
        }
        $stmt = $this->conn->prepare(
            "SELECT p.id_usuario FROM info_pedidos ip JOIN productos p ON p.id = ip.id_productos
             WHERE ip.id_pedidos = ? AND ip.id_productos = ?"
        );
        $stmt->bind_param('ii', $idPedido, $idProducto);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$fila) {
            return ['status' => 'error', 'message' => 'Ese producto no es parte de tu pedido.'];
        }
        $idProductor = (int) $fila['id_usuario'];

        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO calificacion (id_pedido, id_producto, id_consumer, tipo, id_destino, calificacion, comentario)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('iiisiis', $idPedido, $idProducto, $idConsumer, $tipo, $idProductor, $estrellas, $comentario);
        $stmt->execute();
        $nuevo = $stmt->affected_rows > 0;
        $stmt->close();
        if (!$nuevo) {
            return ['status' => 'error', 'message' => 'Ya enviaste esta calificación.'];
        }
        $this->avisar($idProductor, 'nueva_opinion', 'Recibiste una opinión de ' . $estrellas . ' ★',
            $comentario !== '' ? $comentario : 'Un cliente calificó tu ' . ($tipo === 'producto' ? 'producto' : 'trabajo') . '.', 'productor.php?accion=reclamos');
        return ['status' => 'success', 'message' => '¡Gracias por tu calificación!'];
    }

    /** CU-20: el productor califica al consumidor de un pedido entregado. */
    public function calificarConsumidor(int $idProductor, int $idPedido, int $estrellas, string $comentario): array
    {
        $comentario = trim($comentario);
        if ($estrellas < 1 || $estrellas > 5) {
            return ['status' => 'error', 'message' => 'Elige de 1 a 5 estrellas.', 'campo' => 'estrellas'];
        }
        if ($e = $this->validarTexto($comentario)) {
            return ['status' => 'error', 'message' => $e, 'campo' => 'comentario'];
        }
        $pedido = $this->pedidoEntregado($idPedido);
        if (!$pedido) {
            return ['status' => 'error', 'message' => 'No encontramos ese pedido.'];
        }
        if ($pedido['estado_detallado'] !== 'entregado') {
            return ['status' => 'error', 'message' => 'Podrás calificar al cliente cuando el pedido esté entregado.'];
        }
        $stmt = $this->conn->prepare(
            "SELECT p.id FROM info_pedidos ip JOIN productos p ON p.id = ip.id_productos
             WHERE ip.id_pedidos = ? AND p.id_usuario = ? ORDER BY p.id LIMIT 1"
        );
        $stmt->bind_param('ii', $idPedido, $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$fila) {
            return ['status' => 'error', 'message' => 'Ese pedido no es de tus productos.'];
        }
        $idProducto = (int) $fila['id'];
        $idCliente = (int) $pedido['id_consumer'];
        $tipo = 'consumidor';
        $stmt = $this->conn->prepare(
            "INSERT IGNORE INTO calificacion (id_pedido, id_producto, id_consumer, tipo, id_destino, calificacion, comentario)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('iiisiis', $idPedido, $idProducto, $idProductor, $tipo, $idCliente, $estrellas, $comentario);
        $stmt->execute();
        $nuevo = $stmt->affected_rows > 0;
        $stmt->close();
        return $nuevo
            ? ['status' => 'success', 'message' => 'Calificaste al cliente. ¡Gracias!']
            : ['status' => 'error', 'message' => 'Ya calificaste a este cliente en este pedido.'];
    }

    /** CU-21: el productor responde una opinión recibida. */
    public function responder(int $idProductor, int $idCalificacion, string $respuesta): array
    {
        $respuesta = trim($respuesta);
        if ($respuesta === '') {
            return ['status' => 'error', 'message' => 'Escribe tu respuesta.', 'campo' => 'respuesta'];
        }
        if (mb_strlen($respuesta) < 3 || mb_strlen($respuesta) > 500) {
            return ['status' => 'error', 'message' => 'La respuesta debe tener entre 3 y 500 caracteres.', 'campo' => 'respuesta'];
        }
        $stmt = $this->conn->prepare(
            "SELECT c.id, c.id_consumer, c.respuesta_productor FROM calificacion c
             WHERE c.id = ? AND c.id_destino = ? AND c.tipo IN ('producto','productor')"
        );
        $stmt->bind_param('ii', $idCalificacion, $idProductor);
        $stmt->execute();
        $c = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$c) {
            return ['status' => 'error', 'message' => 'No encontramos esa opinión en tu cuenta.'];
        }
        $stmt = $this->conn->prepare("UPDATE calificacion SET respuesta_productor = ?, fecha_respuesta = NOW() WHERE id = ?");
        $stmt->bind_param('si', $respuesta, $idCalificacion);
        $stmt->execute();
        $stmt->close();
        $this->avisar((int) $c['id_consumer'], 'respuesta_opinion', 'El productor respondió tu opinión', $respuesta, 'public/seguimiento.php');
        return ['status' => 'success', 'message' => 'Respuesta enviada.'];
    }

    private function avisar(int $idUsuario, string $tipo, string $titulo, string $mensaje, string $destino): void
    {
        try {
            (new NotificacionRepository($this->conn))->insertar($idUsuario, $tipo, $titulo, mb_substr($mensaje, 0, 480), $destino);
        } catch (Throwable $e) {
        }
    }
}
