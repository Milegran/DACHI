<?php

if (!function_exists('urlImagen')) {
    require_once __DIR__ . '/../../Helpers/ImagenHelper.php';
}

class ProductorContextoService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function obtenerContexto(array $usuarioActual): array
    {
        $conn = $this->conn;
        $idProductor = (int) ($usuarioActual['id'] ?? 0);
        $rolActual = strtolower(trim($usuarioActual['nom_rol'] ?? 'productor'));

        require_once __DIR__ . '/../../Repositories/NotificacionRepository.php';
        require_once __DIR__ . '/../../Services/NotificacionProductoService.php';
        $notifSvc = new NotificacionProductoService($conn);
        $notifSvc->autoaprobarVencidos();

        $usuario = [
            'id' => $idProductor,
            'nombre' => $usuarioActual['nombre'] ?? '',
            'apellido' => $usuarioActual['apellido'] ?? '',
            'correo' => $usuarioActual['correo'] ?? '',
        ];

        // Datos completos (incluye ubicacion de finca) para el modal de perfil.
        $stmtU = $conn->prepare(
            "SELECT nombre, apellido, correo, telefono, nombre_negocio, finca_provincia, finca_distrito, finca_corregimiento,
                    finca_direccion, finca_latitud, finca_longitud, pedido_minimo
             FROM usuarios WHERE id = ?"
        );
        $stmtU->bind_param('i', $idProductor);
        $stmtU->execute();
        $filaU = $stmtU->get_result()->fetch_assoc();
        $stmtU->close();
        if ($filaU) {
            foreach (['nombre', 'apellido', 'correo', 'telefono', 'nombre_negocio', 'finca_provincia', 'finca_distrito', 'finca_corregimiento', 'finca_direccion', 'pedido_minimo'] as $campo) {
                $usuario[$campo] = $filaU[$campo] ?? '';
            }
            $usuario['finca_latitud'] = $filaU['finca_latitud'] !== null ? (float) $filaU['finca_latitud'] : null;
            $usuario['finca_longitud'] = $filaU['finca_longitud'] !== null ? (float) $filaU['finca_longitud'] : null;
        }

        $productos = [];
        $stmt = $conn->prepare(
            "SELECT p.id, p.codigo, p.nombre, p.descripcion, p.precio, p.costo_unitario, p.descuento, p.cantidad, p.unidad_vendida,
                    p.estado, p.estado_aprobacion, p.nom_productor, p.id_producto_estandar,
                    COALESCE(pe.nombre, '') AS estandar_nombre,
                    p.imagen_id,
                    COALESCE(p.imagen, '') AS imagen,
                    p.id_categoria,
                    COALESCE(cat.nombre, '') AS categoria_nombre,
                    p.created_at, p.lugar_origen, p.fecha_cosecha, p.metodo_cultivo, p.lote, p.aviso_cantidad
             FROM productos p
             LEFT JOIN productos_estandarizados pe ON pe.id = p.id_producto_estandar
             LEFT JOIN categorias cat ON cat.id = p.id_categoria
             WHERE p.id_usuario = ?
             ORDER BY p.id DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($fila = $resultado->fetch_assoc()) {
            $fila['precio'] = (float) $fila['precio'];
            $fila['costo_unitario'] = $fila['costo_unitario'] !== null ? (float) $fila['costo_unitario'] : null;
            $fila['cantidad'] = (int) $fila['cantidad'];
            $fila['imagen'] = urlImagenProducto($fila);
            $productos[] = $fila;
        }
        $stmt->close();

        $totalProductos = count($productos);
        $stockBajo = 0;
        $agotados = 0;
        $valorInventario = 0.0;
        foreach ($productos as $producto) {
            if ((int) $producto['estado'] === 1 && $producto['cantidad'] <= (int) ($producto['aviso_cantidad'] ?? 10)) {
                $stockBajo++;
            }
            if ((int) $producto['estado'] === 1 && $producto['cantidad'] <= 0) {
                $agotados++;
            }
            if ((int) $producto['estado'] === 1) {
                $valorInventario += $producto['precio'] * $producto['cantidad'];
            }
        }

        $pedidosPendientes = 0;
        $ventasTotales = 0.0;
        $pedidosRecientes = [];
        $stmt = $conn->prepare(
            "SELECT COUNT(DISTINCT ip.id_pedidos) AS pedidos_pendientes,
                    COALESCE(SUM(ip.subtotal), 0) AS ventas_totales
             FROM info_pedidos ip
             JOIN productos p ON ip.id_productos = p.id
             JOIN pedidos ped ON ip.id_pedidos = ped.id
             WHERE p.id_usuario = ? AND ped.estado < 2"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $fila = $result->fetch_assoc();
        if ($fila) {
            $pedidosPendientes = (int) ($fila['pedidos_pendientes'] ?? 0);
            $ventasTotales = (float) ($fila['ventas_totales'] ?? 0);
        }
        $stmt->close();

        $stmt = $conn->prepare(
            "SELECT DISTINCT ip.id_pedidos AS id,
                    p.nombre AS producto_nombre,
                    u.nombre AS comprador_nombre,
                    u.apellido AS comprador_apellido
             FROM info_pedidos ip
             JOIN productos p ON ip.id_productos = p.id
             JOIN pedidos ped ON ip.id_pedidos = ped.id
             JOIN usuarios u ON ped.id_consumer = u.id
             WHERE p.id_usuario = ?
             ORDER BY ped.fecha DESC, ip.id_pedidos DESC
             LIMIT 5"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($pedido = $resultado->fetch_assoc()) {
            $pedidosRecientes[] = $pedido;
        }
        $stmt->close();

        $promedioResenas = 0.0;
        $totalResenas = 0;
        $stmt = $conn->prepare(
            "SELECT ROUND(AVG(c.calificacion), 1) AS promedio, COUNT(*) AS total
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             WHERE p.id_usuario = ? AND c.tipo = 'producto'"
        );
        if ($stmt) {
            $stmt->bind_param('i', $idProductor);
            $stmt->execute();
            $result = $stmt->get_result();
            $fila = $result->fetch_assoc();
            if ($fila) {
                $promedioResenas = (float) ($fila['promedio'] ?? 0);
                $totalResenas = (int) ($fila['total'] ?? 0);
            }
            $stmt->close();
        }

        $entregasProximas = 0;
        $entregasProximasDetalle = [];
        $stmt = $conn->prepare(
            "SELECT ped.id AS id_pedido, ped.fecha_limite_entrega, p.nombre AS producto_nombre,
                    DATEDIFF(ped.fecha_limite_entrega, CURDATE()) AS dias_restantes
             FROM pedidos ped
             JOIN info_pedidos ip ON ip.id_pedidos = ped.id
             JOIN productos p ON ip.id_productos = p.id
             WHERE p.id_usuario = ? AND ped.estado < 2
               AND ped.fecha_limite_entrega IS NOT NULL
               AND ped.fecha_limite_entrega <= DATE_ADD(CURDATE(), INTERVAL 5 DAY)
               AND ped.fecha_limite_entrega >= CURDATE()
             ORDER BY ped.fecha_limite_entrega ASC
             LIMIT 6"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resEntregas = $stmt->get_result();
        while ($fila = $resEntregas->fetch_assoc()) {
            $idPedido = (int) $fila['id_pedido'];
            if (!isset($entregasProximasDetalle[$idPedido])) {
                $entregasProximasDetalle[$idPedido] = [
                    'id_pedido' => $idPedido,
                    'fecha_limite_entrega' => $fila['fecha_limite_entrega'],
                    'dias_restantes' => (int) $fila['dias_restantes'],
                    'productos' => [],
                ];
            }
            $entregasProximasDetalle[$idPedido]['productos'][] = $fila['producto_nombre'];
        }
        $stmt->close();
        $entregasProximas = count($entregasProximasDetalle);
        $entregasProximasDetalle = array_values($entregasProximasDetalle);

        $fincaCompleta = true;
        $stmt = $conn->prepare("SELECT finca_provincia, finca_distrito, finca_corregimiento FROM usuarios WHERE id = ?");
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $filaFinca = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$filaFinca) {
            $fincaCompleta = false;
        } else {
            foreach (['finca_provincia', 'finca_distrito', 'finca_corregimiento'] as $campo) {
                if (trim((string) ($filaFinca[$campo] ?? '')) === '') {
                    $fincaCompleta = false;
                    break;
                }
            }
        }

        $notificaciones = [];
        $notificacionesNoLeidas = 0;
        if ($idProductor > 0) {
            $repoNotif = new NotificacionRepository($conn);
            $notificaciones = $repoNotif->listarParaUsuario($idProductor, 10);
            $notificacionesNoLeidas = $repoNotif->noLeidas($idProductor);
        }

        $productosPorAprobar = [];
        $stmt = $conn->prepare(
            "SELECT p.id, p.nombre, p.precio, p.estado, p.estado_aprobacion, p.created_at,
                    DATEDIFF(DATE_ADD(p.created_at, INTERVAL 3 DAY), CURDATE()) AS dias_restantes
             FROM productos p
             WHERE p.id_usuario = ? AND p.estado_aprobacion = 'pendiente'
             ORDER BY p.created_at ASC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resAprobar = $stmt->get_result();
        while ($fila = $resAprobar->fetch_assoc()) {
            $productosPorAprobar[] = [
                'id' => (int) $fila['id'],
                'nombre' => $fila['nombre'],
                'precio' => (float) $fila['precio'],
                'estado' => (int) $fila['estado'],
                'created_at' => $fila['created_at'],
                'dias_restantes' => (int) ($fila['dias_restantes'] ?? 0),
            ];
        }
        $stmt->close();

        return [
            'usuario' => $usuario,
            'rolActual' => $rolActual,
            'finca_completa' => $fincaCompleta,
            'totalProductos' => $totalProductos,
            'stockBajo' => $stockBajo,
            'agotados' => $agotados,
            'pedidoPers' => $pedidosPendientes,
            'pedidosPendientes' => $pedidosPendientes,
            'valorInventario' => $valorInventario,
            'entregasProximas' => $entregasProximas,
            'entregasProximasDetalle' => $entregasProximasDetalle,
            'productos' => $productos,
            'ventasTotales' => $ventasTotales,
            'promedioResenas' => $promedioResenas,
            'totalResenas' => $totalResenas,
            'pedidosRecientes' => $pedidosRecientes,
            'notificaciones' => $notificaciones,
            'notificacionesNoLeidas' => $notificacionesNoLeidas,
            'productosPorAprobar' => $productosPorAprobar,
        ];
    }

    public function obtenerPedidos(array $usuarioActual): array
    {
        $conn = $this->conn;
        $idProductor = (int) ($usuarioActual['id'] ?? 0);

        $pedidosHoy = 0;
        $stmt = $conn->prepare(
            "SELECT COUNT(DISTINCT ped.id) AS total
             FROM pedidos ped
             JOIN info_pedidos ip ON ip.id_pedidos = ped.id
             JOIN productos p ON ip.id_productos = p.id
             WHERE p.id_usuario = ? AND ped.fecha = CURDATE()"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $pedidosHoy = (int) ($fila['total'] ?? 0);
        $stmt->close();

        $pendientes = 0;
        $stmt = $conn->prepare(
            "SELECT COUNT(DISTINCT ped.id) AS total
             FROM pedidos ped
             JOIN info_pedidos ip ON ip.id_pedidos = ped.id
             JOIN productos p ON ip.id_productos = p.id
             WHERE p.id_usuario = ? AND ped.estado_detallado IN ('pendiente', 'en_preparacion')"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $pendientes = (int) ($fila['total'] ?? 0);
        $stmt->close();

        $ingresosMes = 0.0;
        $stmt = $conn->prepare(
            "SELECT COALESCE(SUM(ip.subtotal), 0) AS total
             FROM info_pedidos ip
             JOIN productos p ON ip.id_productos = p.id
             JOIN pedidos ped ON ip.id_pedidos = ped.id
             WHERE p.id_usuario = ? AND MONTH(ped.fecha) = MONTH(CURDATE()) AND YEAR(ped.fecha) = YEAR(CURDATE()) AND ped.estado NOT IN (4)"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $ingresosMes = (float) ($fila['total'] ?? 0);
        $stmt->close();

        $incidencias = 0;
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             WHERE p.id_usuario = ? AND c.calificacion <= 2 AND c.tipo <> 'consumidor'"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $incidencias = (int) ($fila['total'] ?? 0);
        $stmt->close();

        $stmt = $conn->prepare(
            "SELECT DISTINCT
                    ped.id,
                    ped.fecha,
                    ped.total_compra,
                    ped.estado,
                    ped.estado_detallado,
                    ped.fecha_limite_entrega,
                    ped.fecha_estimada_entrega,
                    ped.fecha_entrega_logistica,
                    ped.motivo_rechazo,
                    u.nombre AS comprador_nombre,
                    u.apellido AS comprador_apellido
             FROM pedidos ped
             JOIN info_pedidos ip ON ip.id_pedidos = ped.id
             JOIN productos p ON ip.id_productos = p.id
             JOIN usuarios u ON ped.id_consumer = u.id
             WHERE p.id_usuario = ?
             ORDER BY ped.fecha DESC, ped.id DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $pedidosRaw = [];
        while ($fila = $resultado->fetch_assoc()) {
            $idPedido = (int) $fila['id'];
            if (!isset($pedidosRaw[$idPedido])) {
                $pedidosRaw[$idPedido] = [
                    'id' => $idPedido,
                    'fecha' => $fila['fecha'],
                    'total_compra' => (float) $fila['total_compra'],
                    'estado' => (int) $fila['estado'],
                    'estado_detallado' => (string) ($fila['estado_detallado'] ?? ''),
                    'fecha_limite_entrega' => $fila['fecha_limite_entrega'],
                    'fecha_estimada_entrega' => $fila['fecha_estimada_entrega'],
                    'fecha_entrega_logistica' => $fila['fecha_entrega_logistica'],
                    'motivo_rechazo' => (string) ($fila['motivo_rechazo'] ?? ''),
                    'comprador_nombre' => $fila['comprador_nombre'],
                    'comprador_apellido' => $fila['comprador_apellido'],
                    'productos' => [],
                ];
            }
        }
        $stmt->close();

        if (!empty($pedidosRaw)) {
            $idsPedidos = array_keys($pedidosRaw);
            $placeholders = implode(',', array_fill(0, count($idsPedidos), '?'));
            $tipos = str_repeat('i', count($idsPedidos));

            $stmt = $conn->prepare(
                "SELECT ip.id_pedidos,
                        p.nombre AS producto_nombre,
                        ip.cantidad,
                        ip.precio_unitario,
                        ip.subtotal
                 FROM info_pedidos ip
                 JOIN productos p ON ip.id_productos = p.id
                 WHERE ip.id_pedidos IN ($placeholders)"
            );
            $stmt->bind_param($tipos, ...$idsPedidos);
            $stmt->execute();
            $resultado = $stmt->get_result();
            while ($fila = $resultado->fetch_assoc()) {
                $idPedido = (int) $fila['id_pedidos'];
                if (isset($pedidosRaw[$idPedido])) {
                    $pedidosRaw[$idPedido]['productos'][] = [
                        'producto_nombre' => $fila['producto_nombre'],
                        'cantidad' => (int) $fila['cantidad'],
                        'precio_unitario' => (float) $fila['precio_unitario'],
                        'subtotal' => (float) $fila['subtotal'],
                    ];
                }
            }
            $stmt->close();
        }

        $pedidos = array_values($pedidosRaw);

        return [
            'pedidosHoy' => $pedidosHoy,
            'pendientes' => $pendientes,
            'ingresosMes' => $ingresosMes,
            'incidencias' => $incidencias,
            'pedidos' => $pedidos,
        ];
    }

    public function obtenerReclamos(array $usuarioActual): array
    {
        $conn = $this->conn;
        $idProductor = (int) ($usuarioActual['id'] ?? 0);

        $promedioGeneral = 0.0;
        $stmt = $conn->prepare(
            "SELECT ROUND(AVG(c.calificacion), 1) AS promedio
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             WHERE p.id_usuario = ? AND c.tipo <> 'consumidor'"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $promedioGeneral = (float) ($fila['promedio'] ?? 0);
        $stmt->close();

        $totalCalificaciones = 0;
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             WHERE p.id_usuario = ? AND c.tipo <> 'consumidor'"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $totalCalificaciones = (int) ($fila['total'] ?? 0);
        $stmt->close();

        $totalReclamos = 0;
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             WHERE p.id_usuario = ? AND c.tipo <> 'consumidor' AND c.calificacion <= 2"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $totalReclamos = (int) ($fila['total'] ?? 0);
        $stmt->close();

        $reclamos = [];
        $stmt = $conn->prepare(
            "SELECT c.id, c.calificacion, c.comentario, c.tipo, c.created_at, c.respuesta_productor, c.fecha_respuesta,
                    p.nombre AS producto_nombre,
                    u.nombre AS consumidor_nombre,
                    u.apellido AS consumidor_apellido
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             JOIN usuarios u ON c.id_consumer = u.id
             WHERE p.id_usuario = ? AND c.tipo <> 'consumidor' AND c.calificacion <= 2
             ORDER BY c.created_at DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($fila = $resultado->fetch_assoc()) {
            $reclamos[] = $fila;
        }
        $stmt->close();

        $buenasCalificaciones = [];
        $stmt = $conn->prepare(
            "SELECT c.id, c.calificacion, c.comentario, c.tipo, c.created_at, c.respuesta_productor, c.fecha_respuesta,
                    p.nombre AS producto_nombre,
                    u.nombre AS consumidor_nombre,
                    u.apellido AS consumidor_apellido
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             JOIN usuarios u ON c.id_consumer = u.id
             WHERE p.id_usuario = ? AND c.tipo <> 'consumidor' AND c.calificacion >= 4
             ORDER BY c.created_at DESC
             LIMIT 5"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($fila = $resultado->fetch_assoc()) {
            $buenasCalificaciones[] = $fila;
        }
        $stmt->close();

        $clientesPorCalificar = [];
        $stmt = $conn->prepare(
            "SELECT DISTINCT ped.id, ped.fecha, u.nombre, u.apellido
             FROM pedidos ped
             JOIN info_pedidos ip ON ip.id_pedidos = ped.id
             JOIN productos p ON p.id = ip.id_productos
             JOIN usuarios u ON u.id = ped.id_consumer
             WHERE p.id_usuario = ? AND ped.estado_detallado = 'entregado'
               AND NOT EXISTS (SELECT 1 FROM calificacion c WHERE c.id_pedido = ped.id AND c.id_consumer = ? AND c.tipo = 'consumidor')
             ORDER BY ped.id DESC LIMIT 20"
        );
        $stmt->bind_param('ii', $idProductor, $idProductor);
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($fila = $resultado->fetch_assoc()) {
            $clientesPorCalificar[] = $fila;
        }
        $stmt->close();

        return [
            'clientesPorCalificar' => $clientesPorCalificar,
            'promedioGeneral' => $promedioGeneral,
            'totalCalificaciones' => $totalCalificaciones,
            'totalReclamos' => $totalReclamos,
            'reclamos' => $reclamos,
            'buenasCalificaciones' => $buenasCalificaciones,
        ];
    }

    public function obtenerPagos(array $usuarioActual): array
    {
        $conn = $this->conn;
        $idProductor = (int) ($usuarioActual['id'] ?? 0);

        // Pagos de pedidos que incluyen productos de este productor.
        $stmt = $conn->prepare(
            "SELECT p.id, p.id_pedido, p.monto_productos, p.costo_logistica, p.porcentaje_comision,
                    p.monto_comision, p.total_pagado, p.estado, p.fecha_pago,
                    m.nombre AS metodo_pago_nombre,
                    CONCAT(u.nombre, ' ', u.apellido) AS consumidor
             FROM pagos p
             JOIN pedidos pd ON p.id_pedido = pd.id
             JOIN info_pedidos ip ON ip.id_pedidos = pd.id
             JOIN productos pr ON ip.id_productos = pr.id
             JOIN usuarios u ON pd.id_consumer = u.id
             JOIN metodos m ON p.metodo_pago = m.id
             WHERE pr.id_usuario = ?
             ORDER BY p.fecha_pago DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $pagos = [];
        $vistos = [];
        while ($fila = $result->fetch_assoc()) {
            $idPago = (int) $fila['id'];
            if (isset($vistos[$idPago])) {
                continue;
            }
            $vistos[$idPago] = true;
            $fila['monto_productos'] = (float) $fila['monto_productos'];
            $fila['costo_logistica'] = (float) $fila['costo_logistica'];
            $fila['monto_comision'] = (float) $fila['monto_comision'];
            $fila['total_pagado'] = (float) $fila['total_pagado'];
            $fila['porcentaje_comision'] = (float) $fila['porcentaje_comision'];
            $pagos[] = $fila;
        }
        $stmt->close();

        // Comisiones generadas por pedidos de este productor.
        $stmt = $conn->prepare(
            "SELECT DISTINCT c.id, c.id_pedido, c.monto, c.fecha
             FROM comisiones c
             JOIN info_pedidos ip ON ip.id_pedidos = c.id_pedido
             JOIN productos pr ON ip.id_productos = pr.id
             WHERE pr.id_usuario = ?
             ORDER BY c.fecha DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $comisiones = [];
        while ($fila = $result->fetch_assoc()) {
            $fila['monto'] = (float) $fila['monto'];
            $comisiones[] = $fila;
        }
        $stmt->close();

        // Transferencias dirigidas a este productor.
        $stmt = $conn->prepare(
            "SELECT t.id, t.id_pedido, t.monto, t.fecha, t.estado
             FROM transferencias_productor t
             WHERE t.id_productor = ?
             ORDER BY t.fecha DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $transferencias = [];
        while ($fila = $result->fetch_assoc()) {
            $fila['monto'] = (float) $fila['monto'];
            $transferencias[] = $fila;
        }
        $stmt->close();

        $totalTransferido = 0.0;
        $totalPendiente = 0.0;
        foreach ($transferencias as $t) {
            if (($t['estado'] ?? '') === 'transferido') {
                $totalTransferido += $t['monto'];
            } elseif (($t['estado'] ?? '') === 'pendiente') {
                $totalPendiente += $t['monto'];
            }
        }
        $totalComisiones = 0.0;
        foreach ($comisiones as $c) {
            $totalComisiones += $c['monto'];
        }

        return [
            'pagos' => $pagos,
            'comisiones' => $comisiones,
            'transferencias' => $transferencias,
            'totalTransferido' => $totalTransferido,
            'totalPendiente' => $totalPendiente,
            'totalComisiones' => $totalComisiones,
        ];
    }
}
