<?php

require_once __DIR__ . '/../../Services/Producer/ProductorProductoService.php';
require_once __DIR__ . '/../../Services/Producer/ProductorPerfilService.php';
require_once __DIR__ . '/../../Services/Producer/ProductorPedidoService.php';
require_once __DIR__ . '/../../Repositories/NotificacionRepository.php';

class ProductorController
{
    private ProductorProductoService $productos;
    private ProductorPerfilService $perfil;
    private ProductorPedidoService $pedidos;
    private array $usuario;

    public function __construct(mysqli $conn, array $usuario)
    {
        $this->productos = new ProductorProductoService($conn);
        $this->perfil = new ProductorPerfilService($conn);
        $this->pedidos = new ProductorPedidoService($conn);
        $this->usuario = $usuario;
    }

    /**
     * Procesa las peticiones POST del panel del productor.
     * Devuelve una URL de redirección, o null si la petición ya fue
     * respondida (JSON) dentro del controlador.
     */
    public function manejarPost(array $post, array $files, mysqli $conn): ?string
    {
        $accion = (string) ($post['accion'] ?? '');
        $idProductor = (int) ($this->usuario['id'] ?? 0);
        $nombreCompleto = trim(($this->usuario['nombre'] ?? '') . ' ' . ($this->usuario['apellido'] ?? ''));

        if ($accion === 'guardar_perfil') {
            $this->responderJson($this->perfil->guardar($post, $this->usuario), $conn);
            return null;
        }

        if ($accion === 'listar') {
            $repo = new NotificacionRepository($conn);
            echo json_encode([
                'status' => 'success',
                'notificaciones' => $repo->listarParaUsuario($idProductor, 20),
                'noLeidas' => $repo->noLeidas($idProductor),
            ]);
            $conn->close();
            exit;
        }

        if ($accion === 'marcar') {
            $repo = new NotificacionRepository($conn);
            $id = isset($post['id']) ? (int) $post['id'] : null;
            $repo->marcarLeidas($idProductor, $id);
            echo json_encode([
                'status' => 'success',
                'noLeidas' => $repo->noLeidas($idProductor),
            ]);
            $conn->close();
            exit;
        }

        // CU-25 / CU-26 / CU-27: acciones sobre los pedidos del productor
        if (in_array($accion, ['confirmar_pedido', 'rechazar_pedido', 'entregar_logistica'], true)) {
            $idPedido = (int) ($post['id_pedido'] ?? 0);
            $r = match ($accion) {
                'confirmar_pedido' => $this->pedidos->confirmar($idPedido, $idProductor),
                'rechazar_pedido' => $this->pedidos->rechazar($idPedido, $idProductor, (string) ($post['motivo'] ?? '')),
                default => $this->pedidos->entregarALogistica($idPedido, $idProductor),
            };
            return 'productor.php?accion=pedidos&' . ($r['ok'] ? 'ok=' : 'error=') . urlencode($r['msg']);
        }

        if ($accion === 'listar_ubicaciones') {
            $this->responderUbicaciones($post, $conn);
        }

        if ($accion === 'recomendar_unidad') {
            $this->responderJson($this->productos->recomendarUnidad($post), $conn);
        }

        if ($accion === 'recomendar_precio_costo') {
            $this->responderJson($this->productos->recomendarPrecioPorCosto($post, $idProductor), $conn);
        }

        if ($accion === 'recomendar_precio') {
            $this->responderJson($this->productos->recomendarPrecio($post, $idProductor), $conn);
        }

        if ($accion === 'recomendar_pedido_minimo') {
            $this->responderRecomendacion($conn, $idProductor);
        }

        if (isset($post['eliminar_producto'])) {
            $this->productos->eliminar((int) ($post['id_producto'] ?? 0), $idProductor);
            return $this->urlProductos('Producto+eliminado+correctamente', 'eliminado');
        }

        if (isset($post['toggle_estado_producto'])) {
            $estadoNuevo = (int) ($post['nuevo_estado'] ?? 1);
            $this->productos->toggleEstado((int) ($post['id_producto'] ?? 0), $estadoNuevo, $idProductor);
            return $this->urlProductos($estadoNuevo === 1 ? 'Producto+activado+correctamente' : 'Producto+desactivado+correctamente');
        }

        if (isset($post['reenviar_aprobacion'])) {
            $this->productos->reenviarAprobacion((int) ($post['id_producto'] ?? 0), $idProductor);
            return $this->urlProductos('Producto+reenviado+para+aprobación', 'reenviado');
        }

        if (isset($post['actualizar_descuento'])) {
            $descuento = (float) ($post['descuento'] ?? 0);
            $this->productos->actualizarDescuento((int) ($post['id_producto'] ?? 0), $descuento, $idProductor);
            return $this->urlProductos($descuento > 0 ? 'Descuento+actualizado+correctamente' : 'Descuento+eliminado+correctamente');
        }

        if (isset($post['editar_producto'])) {
            $this->productos->editar($post, $idProductor);
            $this->guardarTrazabilidad($conn, (int) ($post['id_producto'] ?? 0), $idProductor, $post);
            return $this->urlProductos('Producto+actualizado+correctamente');
        }

        if (isset($post['crear_producto'])) {
            $resultado = $this->productos->crear($post, $files, $idProductor, $nombreCompleto);
            if ($resultado['status'] === 'success') {
                $stmtUlt = $conn->prepare('SELECT MAX(id) AS id FROM productos WHERE id_usuario = ?');
                $stmtUlt->bind_param('i', $idProductor);
                $stmtUlt->execute();
                $ultimo = (int) ($stmtUlt->get_result()->fetch_assoc()['id'] ?? 0);
                $stmtUlt->close();
                $this->guardarTrazabilidad($conn, $ultimo, $idProductor, $post);
                return $this->urlProductos('Producto+creado+correctamente', 'creado');
            }
            return 'productor.php?accion=nuevo_producto&error=' . urlencode($resultado['message'] ?? 'Error al crear el producto');
        }

        return $this->urlProductos('');
    }

    /** CU-30: descarga el reporte de ventas en CSV (abre directo en Excel). */
    /** CU-09 / CU-12: datos de trazabilidad (origen, cosecha, cultivo, lote) del producto. */
    private function guardarTrazabilidad(mysqli $conn, int $idProducto, int $idProductor, array $post): void
    {
        if ($idProducto <= 0) {
            return;
        }
        $lugar = mb_substr(trim((string) ($post['lugar_origen'] ?? '')), 0, 120);
        $metodo = mb_substr(trim((string) ($post['metodo_cultivo'] ?? '')), 0, 40);
        $lote = mb_substr(trim((string) ($post['lote'] ?? '')), 0, 40);
        $fecha = trim((string) ($post['fecha_cosecha'] ?? ''));
        $d = DateTime::createFromFormat('Y-m-d', $fecha);
        $fecha = ($d && $d->format('Y-m-d') === $fecha && $fecha <= date('Y-m-d')) ? $fecha : null;
        $stmt = $conn->prepare('UPDATE productos SET lugar_origen = NULLIF(?, \'\'), metodo_cultivo = NULLIF(?, \'\'), lote = NULLIF(?, \'\'), fecha_cosecha = ? WHERE id = ? AND id_usuario = ?');
        $stmt->bind_param('ssssii', $lugar, $metodo, $lote, $fecha, $idProducto, $idProductor);
        $stmt->execute();
        $stmt->close();
    }

    public function exportarVentas(array $get): void
    {
        $fecha = static fn ($v) => (is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) ? $v : null;
        $filas = $this->pedidos->ventasParaExportar((int) ($this->usuario['id'] ?? 0), $fecha($get['desde'] ?? null), $fecha($get['hasta'] ?? null));
        $estados = ['pendiente' => 'Nuevo', 'en_preparacion' => 'Preparando', 'en_transito' => 'En camino', 'entregado' => 'Entregado', 'cancelado' => 'Cancelado'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mis_ventas_dachi_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // para que Excel respete las tildes
        fputcsv($out, ['Pedido', 'Fecha', 'Cliente', 'Producto', 'Cantidad', 'Unidad', 'Precio unitario (B/.)', 'Subtotal (B/.)', 'Comisión DACHI (B/.)', 'Te queda (B/.)', 'Estado del pedido', 'Cómo pagó', 'Estado del pago'], ';');
        $total = 0.0;
        foreach ($filas as $f) {
            $cancelado = $f['estado'] === 'cancelado';
            $comision = $cancelado ? 0.0 : round((float) $f['subtotal'] * (float) $f['porcentaje'] / 100, 2);
            $queda = $cancelado ? 0.0 : (float) $f['subtotal'] - $comision;
            $total += $queda;
            fputcsv($out, [
                $f['pedido'], $f['fecha'], $f['cliente'], $f['producto'], $f['cantidad'], $f['unidad'],
                number_format((float) $f['precio_unitario'], 2, '.', ''), number_format((float) $f['subtotal'], 2, '.', ''),
                number_format($comision, 2, '.', ''), number_format($queda, 2, '.', ''),
                $estados[$f['estado']] ?? $f['estado'], $f['metodo'] ?? '', $f['estado_pago'] ?? '',
            ], ';');
        }
        fputcsv($out, ['', '', '', '', '', '', '', '', 'TOTAL', number_format($total, 2, '.', ''), '', '', ''], ';');
        fclose($out);
    }

    private function responderJson(array $resultado, mysqli $conn): void
    {
        header('Content-Type: application/json');
        echo json_encode($resultado);
        $conn->close();
        exit;
    }

    /**
     * Devuelve el catalogo geografico en cascada (provincias, distritos o
     * corregimientos) segun los nombres recibidos. Los selects del modal de
     * perfil trabajan con nombres porque asi se guardan en la tabla usuarios.
     */
    private function responderUbicaciones(array $post, mysqli $conn): void
    {
        $nivel = (string) ($post['nivel'] ?? '');
        $datos = [];

        if ($nivel === 'provincias') {
            $res = $conn->query("SELECT TRIM(nombre_provincia) AS nombre FROM provincia ORDER BY nombre_provincia ASC");
            while ($res && ($fila = $res->fetch_assoc())) {
                $datos[] = $fila['nombre'];
            }
        } elseif ($nivel === 'distritos') {
            $provincia = trim((string) ($post['provincia'] ?? ''));
            if ($provincia !== '') {
                $stmt = $conn->prepare(
                    "SELECT TRIM(d.nombre_distrito) AS nombre
                     FROM distrito d
                     INNER JOIN provincia p ON p.codigo_provincia = d.codigo_provincia
                     WHERE p.nombre_provincia = ?
                     ORDER BY nombre ASC"
                );
                $stmt->bind_param('s', $provincia);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($fila = $res->fetch_assoc()) {
                    $datos[] = $fila['nombre'];
                }
                $stmt->close();
            }
        } elseif ($nivel === 'corregimientos') {
            $provincia = trim((string) ($post['provincia'] ?? ''));
            $distrito = trim((string) ($post['distrito'] ?? ''));
            if ($provincia !== '' && $distrito !== '') {
                $stmt = $conn->prepare(
                    "SELECT TRIM(c.nombre_corregimiento) AS nombre
                     FROM corregimiento c
                     INNER JOIN provincia p ON p.codigo_provincia = c.codigo_provincia
                     INNER JOIN distrito d ON d.codigo_provincia = c.codigo_provincia AND d.codigo_distrito = c.codigo_distrito
                     WHERE p.nombre_provincia = ? AND d.nombre_distrito = ?
                     ORDER BY nombre ASC"
                );
                $stmt->bind_param('ss', $provincia, $distrito);
                $stmt->execute();
                $res = $stmt->get_result();
                while ($fila = $res->fetch_assoc()) {
                    $datos[] = $fila['nombre'];
                }
                $stmt->close();
            }
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Nivel de ubicación inválido']);
            $conn->close();
            exit;
        }

        echo json_encode(['status' => 'success', 'items' => $datos]);
        $conn->close();
        exit;
    }

    /**
     * Sugiere un pedido minimo semanal para el productor.
     * 1) Percentil ~35 de los subtotales por pedido de los ultimos 3 meses.
     * 2) Si no hay historial: promedio de precios de productos activos x 3.
     */
    private function responderRecomendacion(mysqli $conn, int $idProductor): void
    {
        $monto = 0.0;
        $base = '';
        $pedidosAnalizados = 0;

        $subtotales = [];
        $stmt = $conn->prepare(
            "SELECT SUM(ip.subtotal) AS subtotal_pedido
             FROM info_pedidos ip
             INNER JOIN productos pr ON pr.id = ip.id_productos
             INNER JOIN pedidos pe ON pe.id = ip.id_pedidos
             WHERE pr.id_usuario = ?
               AND pe.fecha >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
               AND pe.estado NOT IN (4)
             GROUP BY ip.id_pedidos
             ORDER BY subtotal_pedido ASC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($fila = $res->fetch_assoc()) {
            $subtotal = (float) $fila['subtotal_pedido'];
            if ($subtotal > 0) {
                $subtotales[] = $subtotal;
            }
        }
        $stmt->close();

        $pedidosAnalizados = count($subtotales);
        if ($pedidosAnalizados > 0) {
            // Percentil 35 sobre la lista ordenada ascendentemente.
            $indice = (int) floor(0.35 * ($pedidosAnalizados - 1));
            $monto = $subtotales[$indice];
            $base = 'historial';
        } else {
            // Fallback: precio promedio de productos activos x 3 unidades.
            $promedioPrecio = 0.0;
            $stmtProm = $conn->prepare(
                "SELECT COALESCE(AVG(precio), 0) AS promedio
                 FROM productos
                 WHERE id_usuario = ? AND estado = 1 AND estado_aprobacion = 'aprobado'"
            );
            $stmtProm->bind_param('i', $idProductor);
            $stmtProm->execute();
            $filaProm = $stmtProm->get_result()->fetch_assoc();
            $stmtProm->close();
            $promedioPrecio = (float) ($filaProm['promedio'] ?? 0);

            if ($promedioPrecio <= 0) {
                echo json_encode([
                    'status' => 'error',
                    'message' => 'Agrega productos activos o recibe pedidos para poder sugerir un monto',
                ]);
                $conn->close();
                exit;
            }

            $monto = $promedioPrecio * 3;
            $base = 'promedio';
        }

        // Redondeo comercial hacia arriba a multiples de B/. 0.25.
        $monto = ceil($monto * 4) / 4;

        echo json_encode([
            'status' => 'success',
            'monto' => round($monto, 2),
            'base' => $base,
            'pedidos' => $pedidosAnalizados,
        ]);
        $conn->close();
        exit;
    }

    private function urlProductos(string $success, string $tipo = ''): string
    {
        if ($success === '') {
            return 'productor.php?accion=productos';
        }
        $url = 'productor.php?accion=productos&success=' . $success;
        return $tipo !== '' ? $url . '&tipo=' . urlencode($tipo) : $url;
    }
}
