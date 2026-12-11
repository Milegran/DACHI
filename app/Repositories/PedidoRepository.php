<?php

require_once __DIR__ . '/../Helpers/DistanciaEntrega.php';

class PedidoRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function listarMetodosPago(): array
    {
        $resultado = $this->conn->query(
            "SELECT id, nombre FROM metodos
             WHERE nombre IN ('Efectivo contra entrega', 'Yappy', 'Transferencia')
             ORDER BY FIELD(nombre, 'Efectivo contra entrega', 'Yappy', 'Transferencia')"
        );
        return $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function obtenerMetodoPago(int $idMetodoPago): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, nombre FROM metodos
             WHERE id = ? AND nombre IN ('Efectivo contra entrega', 'Yappy', 'Transferencia')"
        );
        $stmt->bind_param("i", $idMetodoPago);
        $stmt->execute();
        $metodo = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $metodo ?: null;
    }

    public function obtenerDireccionUsuario(int $idUsuario): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, provincia, distrito, corregimiento, detalle, referencia FROM direccion WHERE id_usuario = ?"
        );
        $stmt->bind_param("i", $idUsuario);
        $stmt->execute();
        $direccion = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $direccion ?: null;
    }

    /**
     * Minimo de compra por distancia para cada productor del carrito.
     *
     * @return list<array{productor:string,subtotal:float,minimo:float,nivel:?int,cumple:bool,etiqueta:string,dias:int}>
     */
    public function evaluarDistancia(int $idUsuario, array $carrito): array
    {
        if ($carrito === []) {
            return [];
        }
        $destino = (string) (($this->obtenerDireccionUsuario($idUsuario)['provincia'] ?? ''));
        $stmt = $this->conn->prepare(
            "SELECT p.id_usuario, p.nom_productor, p.precio, p.descuento, u.finca_provincia
             FROM productos p LEFT JOIN usuarios u ON u.id = p.id_usuario WHERE p.id = ?"
        );
        $grupos = [];
        foreach ($carrito as $idProducto => $cantidad) {
            $idProducto = (int) $idProducto;
            $stmt->bind_param('i', $idProducto);
            $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            if (!$p) {
                continue;
            }
            $precio = round((float) $p['precio'] * (1 - max(0.0, min(100.0, (float) $p['descuento'])) / 100), 2);
            $k = (int) $p['id_usuario'];
            $grupos[$k]['productor'] = (string) $p['nom_productor'];
            $grupos[$k]['provincia'] = (string) $p['finca_provincia'];
            $grupos[$k]['subtotal'] = ($grupos[$k]['subtotal'] ?? 0.0) + $precio * (int) $cantidad;
        }
        $stmt->close();
        $salida = [];
        foreach ($grupos as $g) {
            $nivel = DistanciaEntrega::nivel($g['provincia'], $destino);
            $min = DistanciaEntrega::minimo($nivel);
            $salida[] = [
                'productor' => $g['productor'],
                'subtotal' => round($g['subtotal'], 2),
                'minimo' => $min,
                'nivel' => $nivel,
                'cumple' => $min <= 0 || round($g['subtotal'], 2) >= $min,
                'etiqueta' => DistanciaEntrega::etiqueta($nivel),
                'dias' => DistanciaEntrega::diasTransito($nivel),
            ];
        }
        return $salida;
    }

    public function listarVentanasActivas(): array
    {
        $resultado = $this->conn->query(
            "SELECT id, dia_semana, hora_corte, dias_preparacion, zona, activa
             FROM ventanas_despacho
             WHERE activa = 1
             ORDER BY FIELD(dia_semana, 1, 2, 3, 4, 5, 6, 7), hora_corte"
        );
        return $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Calcula la fecha de recogida y la fecha limite de preparacion de cada
     * ventana siguiente (modelo cutoff): los pedidos entran en la ventana
     * cuya hora de corte aun no paso; despues del corte saltan a la siguiente.
     *
     * @return list<array{fecha_recogida:string, fecha_limite:string}>
     */
    private function calcularFechasVentana(array $ventanas, int $cuenta = 2): array
    {
        $ahora = new DateTimeImmutable('now');
        $fechas = [];

        foreach ($ventanas as $ventana) {
            $dia = (int) $ventana['dia_semana'];
            $horaCorte = (string) ($ventana['hora_corte'] ?? '12:00:00');
            $diasPreparacion = max(0, (int) ($ventana['dias_preparacion'] ?? 1));

            $hoyN = (int) $ahora->format('N');
            $diasHasta = ($dia - $hoyN + 7) % 7;
            $candidata = $ahora->modify("+{$diasHasta} days");
            if ($diasHasta === 0 && $ahora->format('H:i:s') >= $horaCorte) {
                $candidata = $candidata->modify('+7 days');
            }

            $fechas[] = [
                'fecha_recogida' => $candidata->format('Y-m-d'),
                'fecha_limite' => $candidata->modify("-{$diasPreparacion} days")->format('Y-m-d'),
            ];
        }

        usort($fechas, static fn (array $a, array $b): int => strcmp($a['fecha_recogida'], $b['fecha_recogida']));
        return array_slice($fechas, 0, max(1, $cuenta));
    }

    /**
     * Avisa a cada productor que recibio un pedido nuevo (campana del panel
     * del productor). Es un aviso best-effort: si falla, el pedido ya quedo
     * registrado y no se revierte.
     *
     * @param array<int,array{id_pedido:int,total:float}> $pedidosCreados mismo orden que $porProductor
     */
    private function notificarProductores(array $pedidosCreados, array $porProductor): void
    {
        try {
            require_once __DIR__ . '/NotificacionRepository.php';
            $notificaciones = new NotificacionRepository($this->conn);
            $idsProductor = array_keys($porProductor);
            foreach ($pedidosCreados as $indice => $pedido) {
                $idProductor = (int) ($idsProductor[$indice] ?? 0);
                if ($idProductor <= 0) {
                    continue;
                }
                $unidades = 0;
                foreach ($porProductor[$idProductor]['items'] as $item) {
                    $unidades += (int) $item['cantidad'];
                }
                $notificaciones->insertar(
                    $idProductor,
                    'pedido_nuevo',
                    'Nuevo pedido #' . $pedido['id_pedido'],
                    'Recibiste un pedido de ' . $unidades . ($unidades === 1 ? ' unidad' : ' unidades') . ' por B/.' . number_format((float) $pedido['total'], 2) . '. Revisa los detalles y prepáralo para la entrega.',
                    'pedidos.php',
                    null,
                    $idProductor
                );
            }
        } catch (\Throwable $e) {
            // El aviso es opcional.
        }
    }

    /**
     * Alerta al productor cuando una venta deja un producto agotado o con pocas
     * unidades (segun el numero que el configuro en "Avisarme cuando me queden").
     * Solo avisa al cruzar el limite, para no repetir la alerta en cada venta.
     */
    private function avisarPocasUnidades(array $porProductor): void
    {
        try {
            require_once __DIR__ . '/NotificacionRepository.php';
            $notificaciones = new NotificacionRepository($this->conn);
            $stmt = $this->conn->prepare("SELECT nombre, unidad_vendida, cantidad, aviso_cantidad FROM productos WHERE id = ?");
            foreach ($porProductor as $idProductor => $productor) {
                foreach ($productor['items'] as $item) {
                    $idProducto = (int) $item['id'];
                    $stmt->bind_param('i', $idProducto);
                    $stmt->execute();
                    $p = $stmt->get_result()->fetch_assoc();
                    if (!$p) {
                        continue;
                    }
                    $quedan = (int) $p['cantidad'];
                    $antes = $quedan + (int) $item['cantidad'];
                    $aviso = (int) $p['aviso_cantidad'];
                    $unidad = trim((string) ($p['unidad_vendida'] ?? ''));
                    if ($quedan <= 0 && $antes > 0) {
                        $notificaciones->insertar(
                            (int) $idProductor,
                            'stock_agotado',
                            $p['nombre'] . ' se agotó',
                            'Ya no te queda ' . $p['nombre'] . ' y los clientes no pueden comprarlo. Si cosechaste más, agrega cantidad en Mis productos.',
                            'productor.php?accion=productos',
                            $idProducto,
                            (int) $idProductor
                        );
                    } elseif ($quedan > 0 && $quedan <= $aviso && $antes > $aviso) {
                        $notificaciones->insertar(
                            (int) $idProductor,
                            'stock_bajo',
                            'Te queda poco ' . $p['nombre'],
                            'Solo te quedan ' . $quedan . ($unidad !== '' ? ' ' . $unidad : '') . ' de ' . $p['nombre'] . '. Si cosechaste más, actualiza la cantidad en Mis productos.',
                            'productor.php?accion=productos',
                            $idProducto,
                            (int) $idProductor
                        );
                    }
                }
            }
            $stmt->close();
        } catch (\Throwable $e) {
            // El aviso es opcional: nunca debe afectar la compra.
        }
    }

    /** Porcentaje de comision de DACHI sobre el monto de productos de cada pedido. */
    public const COMISION_PORCENTAJE = 5.00;

    /** CU-45: comision configurada por el administrador (si no hay, la constante). */
    public static function comisionVigente(mysqli $conn): float
    {
        try {
            $r = $conn->query("SELECT valor FROM configuracion_sistema WHERE clave = 'comision_porcentaje'");
            $f = $r ? $r->fetch_assoc() : null;
            if ($f && is_numeric($f['valor']) && (float) $f['valor'] >= 0 && (float) $f['valor'] <= 30) {
                return (float) $f['valor'];
            }
        } catch (Throwable $e) {
        }
        return self::COMISION_PORCENTAJE;
    }

    /** Metodo de pago que se cobra al entregar (el resto se cobra al comprar). */
    private const METODO_EFECTIVO = 2;

    /**
     * Registra el cobro del pedido (tabla pagos) y la comision de DACHI.
     * Sin estas filas los reportes, "Pagos y Comisiones" del admin y el
     * panel de pagos del productor quedan en cero.
     * El efectivo contra entrega queda 'pendiente' hasta que se entrega;
     * Yappy y transferencia se cobran al comprar ('recibido').
     */
    private function registrarPagoYComision(int $idPedido, float $montoProductos, int $idMetodoPago): void
    {
        $porcentaje = self::comisionVigente($this->conn);
        $comision = round($montoProductos * $porcentaje / 100, 2);
        $logistica = 0.0;
        $total = round($montoProductos + $logistica, 2);
        $estado = $idMetodoPago === self::METODO_EFECTIVO ? 'pendiente' : 'recibido';

        $stmt = $this->conn->prepare(
            "INSERT INTO pagos (id_pedido, monto_productos, costo_logistica, porcentaje_comision, monto_comision, total_pagado, metodo_pago, estado)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param('idddddis', $idPedido, $montoProductos, $logistica, $porcentaje, $comision, $total, $idMetodoPago, $estado);
        $stmt->execute();
        $stmt->close();

        $stmt = $this->conn->prepare("INSERT INTO comisiones (id_pedido, porcentaje, monto) VALUES (?, ?, ?)");
        $stmt->bind_param('idd', $idPedido, $porcentaje, $comision);
        $stmt->execute();
        $stmt->close();
    }

    public function registrarCompra(int $idUsuario, int $idMetodoPago, array $carrito): array
    {
        $this->conn->begin_transaction();

        try {
            $porProductor = [];
            $total = 0.0;

            ksort($carrito);
            $stmtProducto = $this->conn->prepare(
                "SELECT p.id, p.nombre, p.precio, p.descuento, p.cantidad, p.estado, p.id_usuario,
                        COALESCE(u.pedido_minimo, 0) AS pedido_minimo, u.finca_provincia, p.nom_productor
                 FROM productos p
                 LEFT JOIN usuarios u ON u.id = p.id_usuario
                 WHERE p.id = ? FOR UPDATE"
            );

            foreach ($carrito as $idProducto => $cantidad) {
                $idProducto = (int) $idProducto;
                $cantidad = (int) $cantidad;
                $stmtProducto->bind_param("i", $idProducto);
                $stmtProducto->execute();
                $producto = $stmtProducto->get_result()->fetch_assoc();

                if ($producto === null || (int) $producto['estado'] !== 1) {
                    throw new RuntimeException("Uno de los productos ya no esta disponible");
                }

                if ($cantidad < 1 || $cantidad > (int) $producto['cantidad']) {
                    throw new RuntimeException("El stock de " . $producto['nombre'] . " cambio. Actualiza el carrito");
                }

                // Precio con el descuento vigente del productor (mismo calculo que el carrito).
                $descuento = max(0.0, min(100.0, (float) ($producto['descuento'] ?? 0)));
                $precio = round((float) $producto['precio'] * (1 - $descuento / 100), 2);
                $subtotal = round($precio * $cantidad, 2);
                $total += $subtotal;

                $idProductor = (int) ($producto['id_usuario'] ?? 0);
                if (!isset($porProductor[$idProductor])) {
                    $porProductor[$idProductor] = [
                        'minimo' => (float) ($producto['pedido_minimo'] ?? 0),
                        'provincia' => (string) ($producto['finca_provincia'] ?? ''),
                        'nombre' => (string) ($producto['nom_productor'] ?? 'el productor'),
                        'subtotal' => 0.0,
                        'items' => [],
                    ];
                }
                $porProductor[$idProductor]['subtotal'] += $subtotal;
                $porProductor[$idProductor]['items'][] = [
                    "id" => $idProducto,
                    "cantidad" => $cantidad,
                    "precio" => $precio,
                    "subtotal" => $subtotal
                ];
            }
            $stmtProducto->close();

            $direccionEntrega = $this->obtenerDireccionUsuario($idUsuario);
            $provinciaDestino = (string) ($direccionEntrega['provincia'] ?? '');
            foreach ($porProductor as $idProd => $prod) {
                $nivel = DistanciaEntrega::nivel($prod['provincia'], $provinciaDestino);
                $minDist = DistanciaEntrega::minimo($nivel);
                if ($minDist > 0 && round($prod['subtotal'], 2) < $minDist) {
                    throw new RuntimeException('Tu pedido a ' . $prod['nombre'] . ' es de ' . DistanciaEntrega::etiqueta($nivel) . ': el minimo de compra es B/.' . number_format($minDist, 2) . '. Agrega mas productos de este productor.');
                }
            }

            $ventanas = $this->calcularFechasVentana($this->listarVentanasActivas(), 2);
            $total = round($total, 2);
            $estado = 0;
            $pedidosCreados = [];

            $stmtPedido = $this->conn->prepare(
                "INSERT INTO pedidos (id_consumer, fecha, total_compra, metodo_pago, estado, fecha_limite_entrega, fecha_estimada_entrega)
                 VALUES (?, CURDATE(), ?, ?, ?, ?, ?)"
            );
            $stmtDetalle = $this->conn->prepare(
                "INSERT INTO info_pedidos (id_pedidos, id_productos, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)"
            );
            $stmtStock = $this->conn->prepare(
                "UPDATE productos SET cantidad = cantidad - ? WHERE id = ?"
            );

            foreach ($porProductor as $productor) {
                $subtotalProductor = round($productor['subtotal'], 2);
                $diferido = $productor['minimo'] > 0 && $subtotalProductor < $productor['minimo'];
                $indiceVentana = $diferido ? 1 : 0;
                $fechaLimite = isset($ventanas[$indiceVentana]) ? $ventanas[$indiceVentana]['fecha_limite'] : null;
                $nivelEntrega = DistanciaEntrega::nivel($productor['provincia'], $provinciaDestino);
                $fechaEstimada = isset($ventanas[$indiceVentana])
                    ? (new DateTimeImmutable($ventanas[$indiceVentana]['fecha_recogida']))->modify('+' . DistanciaEntrega::diasTransito($nivelEntrega) . ' days')->format('Y-m-d')
                    : null;

                $stmtPedido->bind_param(
                    "iddiss",
                    $idUsuario,
                    $subtotalProductor,
                    $idMetodoPago,
                    $estado,
                    $fechaLimite,
                    $fechaEstimada
                );
                $stmtPedido->execute();
                $idPedido = (int) $this->conn->insert_id;
                $this->registrarPagoYComision($idPedido, $subtotalProductor, $idMetodoPago);

                foreach ($productor['items'] as $producto) {
                    $stmtDetalle->bind_param(
                        "iiidd",
                        $idPedido,
                        $producto['id'],
                        $producto['cantidad'],
                        $producto['precio'],
                        $producto['subtotal']
                    );
                    $stmtDetalle->execute();

                    $stmtStock->bind_param("ii", $producto['cantidad'], $producto['id']);
                    $stmtStock->execute();
                }

                $pedidosCreados[] = [
                    'id_pedido' => $idPedido,
                    'total' => $subtotalProductor,
                    'fecha_limite' => $fechaLimite,
                    'diferido' => $diferido,
                ];
            }
            $stmtPedido->close();
            $stmtDetalle->close();
            $stmtStock->close();

            $this->conn->commit();

            $this->notificarProductores($pedidosCreados, $porProductor);
            $this->avisarPocasUnidades($porProductor);

            return [
                "pedidos" => $pedidosCreados,
                "total" => $total,
                "id_pedido" => $pedidosCreados[0]['id_pedido'] ?? 0,
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }
}
