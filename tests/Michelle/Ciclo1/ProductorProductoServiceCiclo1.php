<?php

require_once __DIR__ . '/../../../app/Services/Producto/CodigoProductoUtil.php';
require_once __DIR__ . '/../../../app/Services/NotificacionProductoService.php';
require_once __DIR__ . '/../../../app/Repositories/PedidoRepository.php';
require_once __DIR__ . '/../../../app/Services/Producer/RecomendadorUnidad.php';
require_once __DIR__ . '/../../../app/Services/Producer/CalculadoraPrecio.php';

/**
 * Copia de ProductorProductoService tal como estaba en el ciclo 1 (antes del commit a9b0c70).
 * Todavia tiene el defecto D-3: acepta una cantidad decimal como 2.5.
 * Solo la usan las pruebas del ciclo 1; la aplicacion usa app/Services/Producer/ProductorProductoService.php.
 */
class ProductorProductoServiceCiclo1
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function listarCategorias(): array
    {
        $cats = [];
        $result = $this->conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
        if ($result) {
            while ($cat = $result->fetch_assoc()) {
                $cats[] = $cat;
            }
        }
        return $cats;
    }

    public function listarEstandarizadosPorCategoria(): array
    {
        $resultado = [];
        $result = $this->conn->query(
            "SELECT id, id_categoria, nombre FROM productos_estandarizados WHERE estado = 'activo' ORDER BY nombre ASC"
        );
        if ($result) {
            while ($fila = $result->fetch_assoc()) {
                $resultado[(int) $fila['id_categoria']][] = [
                    'id' => (int) $fila['id'],
                    'nombre' => $fila['nombre'],
                ];
            }
        }
        return $resultado;
    }

    /** Recomienda la unidad de venta segun el nombre del producto y su categoria. */
    public function recomendarUnidad(array $datos): array
    {
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $nombreCategoria = '';
        $idCategoria = (int) ($datos['id_categoria'] ?? 0);
        if ($idCategoria > 0) {
            $stmt = $this->conn->prepare('SELECT nombre FROM categorias WHERE id = ?');
            $stmt->bind_param('i', $idCategoria);
            $stmt->execute();
            $fila = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $nombreCategoria = (string) ($fila['nombre'] ?? '');
        }
        return ['status' => 'success'] + RecomendadorUnidad::recomendar($nombre, $nombreCategoria);
    }

    /** Precio recomendado segun el costo, la cantidad, las horas de trabajo y el esfuerzo del productor. */
    public function recomendarPrecioPorCosto(array $datos, int $idUsuario): array
    {
        $texto = static fn($v) => trim((string) $v);
        if ($texto($datos['costo_unitario'] ?? '') !== '' && !preg_match('/^\d{1,4}(\.\d{1,2})?$/', $texto($datos['costo_unitario']))) {
            return ['status' => 'error', 'message' => 'El costo debe ser un número como 1.25.'];
        }
        if ($texto($datos['horas'] ?? '') !== '' && !preg_match('/^\d{1,4}(\.\d{1,2})?$/', $texto($datos['horas']))) {
            return ['status' => 'error', 'message' => 'Las horas de trabajo deben ser un número como 3 o 2.5.'];
        }
        $cantidadTxt = $texto($datos['cantidad'] ?? '');
        $r = CalculadoraPrecio::calcular(
            (float) $texto($datos['costo_unitario'] ?? '0'),
            preg_match('/^\d{1,5}$/', $cantidadTxt) ? (int) $cantidadTxt : 0,
            (float) $texto($datos['horas'] ?? '0'),
            $texto($datos['esfuerzo'] ?? 'normal'),
            PedidoRepository::comisionVigente($this->conn)
        );
        if (!$r['ok']) {
            return ['status' => 'error', 'message' => $r['message']];
        }
        $respuesta = ['status' => 'success'] + $r + ['tarifa_hora' => CalculadoraPrecio::TARIFA_HORA];

        // Comparacion con lo que se paga en el mercado, si hay referencia.
        $unidad = $texto($datos['unidad_vendida'] ?? '');
        $nombre = $texto($datos['nombre'] ?? '');
        if ($nombre !== '' && $unidad !== '') {
            try {
                $mercado = $this->recomendarPrecio([
                    'nombre' => $nombre,
                    'unidad_vendida' => $unidad,
                    'id_producto_estandar' => $datos['id_producto_estandar'] ?? '',
                ], $idUsuario);
            } catch (\Throwable $e) {
                $mercado = []; // sin referencia de mercado: se recomienda solo por costo
            }
            if (($mercado['status'] ?? '') === 'success' && isset($mercado['mediana_referencia'])) {
                $respuesta['mercado'] = (float) $mercado['mediana_referencia'];
            }
        }
        return $respuesta;
    }
    public function recomendarPrecio(array $datos, int $idUsuario): array
    {
        $idProducto = (int) ($datos['id_producto'] ?? 0);
        $nombre = trim((string) ($datos['nombre'] ?? ''));
        $unidad = trim((string) ($datos['unidad_vendida'] ?? ''));
        $idEstandar = (int) ($datos['id_producto_estandar'] ?? 0);
        $precioActual = 0.0;
        $descuento = 0.0;
        $costo = null;

        if (trim((string) ($datos['descuento'] ?? '')) !== '') {
            if (!is_numeric($datos['descuento']) || (float) $datos['descuento'] < 0 || (float) $datos['descuento'] > 90) {
                return ['status' => 'error', 'message' => 'El descuento debe estar entre 0 % y 90 %.'];
            }
            $descuento = (float) $datos['descuento'];
        }

        if ($idProducto > 0) {
            $stmt = $this->conn->prepare(
                "SELECT nombre, precio, descuento, costo_unitario, unidad_vendida, id_producto_estandar
                 FROM productos WHERE id = ? AND id_usuario = ?"
            );
            $stmt->bind_param('ii', $idProducto, $idUsuario);
            $stmt->execute();
            $producto = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if (!$producto) {
                return ['status' => 'error', 'message' => 'No se encontró ese producto en tu cuenta.'];
            }
            $nombre = (string) $producto['nombre'];
            $unidad = (string) $producto['unidad_vendida'];
            $idEstandar = (int) ($producto['id_producto_estandar'] ?? 0);
            $precioActual = (float) $producto['precio'];
            $descuento = (float) $producto['descuento'];
            $costo = $producto['costo_unitario'] !== null ? (float) $producto['costo_unitario'] : null;
        } elseif (isset($datos['costo_unitario']) && trim((string) $datos['costo_unitario']) !== '') {
            if (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', trim((string) $datos['costo_unitario'])) || (float) $datos['costo_unitario'] < 0 || (float) $datos['costo_unitario'] > 9999.99) {
                return ['status' => 'error', 'message' => 'El costo debe estar entre B/. 0.00 y B/. 9,999.99.'];
            }
            $costo = (float) $datos['costo_unitario'];
        }

        if ($idUsuario <= 0 || $nombre === '' || !in_array($unidad, ['Kg', 'lb', 'Docena', 'Unidad', 'Litro', 'Caja'], true)) {
            return ['status' => 'error', 'message' => 'Selecciona el producto y su presentación para buscar una referencia.'];
        }
        if (!$this->unidadPermitidaPorProducto($nombre, $unidad)) {
            return ['status' => 'error', 'message' => 'Este producto se vende por peso: elige libra o kilo y revisa el precio por ese peso.'];
        }

        [$unidadBase, $factor] = $this->unidadBasePrecio($unidad);
        $referenciaMercado = $this->obtenerReferenciaMercado($nombre, $unidad);
        if ($idEstandar > 0) {
            $stmt = $this->conn->prepare(
                "SELECT id_usuario, precio, descuento, unidad_vendida FROM productos
                 WHERE id_producto_estandar = ? AND id_usuario <> ? AND estado = 1 AND estado_aprobacion = 'aprobado'"
            );
            $stmt->bind_param('ii', $idEstandar, $idUsuario);
        } else {
            $stmt = $this->conn->prepare(
                "SELECT id_usuario, precio, descuento, unidad_vendida FROM productos
                 WHERE LOWER(TRIM(nombre)) = LOWER(TRIM(?)) AND id_usuario <> ? AND estado = 1 AND estado_aprobacion = 'aprobado'"
            );
            $stmt->bind_param('si', $nombre, $idUsuario);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $preciosPorProductor = [];
        while ($fila = $result->fetch_assoc()) {
            [$unidadComp, $factorComp] = $this->unidadBasePrecio((string) $fila['unidad_vendida']);
            if ($unidadComp !== $unidadBase) {
                continue;
            }
            $precioFinal = (float) $fila['precio'] * (1 - max(0, min(90, (float) $fila['descuento'])) / 100);
            $precioBase = $precioFinal * $factorComp;
            $idOtroProductor = (int) $fila['id_usuario'];
            $preciosPorProductor[$idOtroProductor][] = $precioBase;
        }
        $stmt->close();

        $preciosProductores = [];
        foreach ($preciosPorProductor as $precios) {
            sort($precios, SORT_NUMERIC);
            $preciosProductores[] = $this->mediana($precios);
        }
        if ($referenciaMercado === null && count($preciosProductores) < 2) {
            return [
                'status' => 'sin_referencia',
                'message' => 'Aún no hay precios comparables de al menos 2 productores distintos para esta presentación.',
                'productores_comparables' => count($preciosProductores),
                'unidad_referencia' => $unidad,
            ];
        }

        sort($preciosProductores, SORT_NUMERIC);
        $mediana = $referenciaMercado !== null
            ? (((float) $referenciaMercado['precio_minimo'] + (float) $referenciaMercado['precio_maximo']) / 2) * $factor
            : $this->mediana($preciosProductores);
        $comision = PedidoRepository::comisionVigente($this->conn) / 100;
        $factorDescuento = 1 - max(0, min(90, $descuento)) / 100;
        $precioObjetivoBase = ($mediana * 0.95) / $factorDescuento;
        $precioMinimoBase = null;
        $precioSugeridoBase = $precioObjetivoBase;
        $alerta = $referenciaMercado !== null
            ? 'Referencia de mercado: ' . $referenciaMercado['fuente'] . '.'
            : 'Referencia interna de DACHI; no es una comparación con supermercados.';
        if ($costo !== null) {
            $costoBase = $costo * $factor;
            $precioMinimoBase = $costoBase / ((1 - $comision) * (1 - 0.15) * $factorDescuento);
            $precioSugeridoBase = max($precioObjetivoBase, $precioMinimoBase);
            $alerta = ($precioMinimoBase * $factorDescuento) > $mediana
                ? 'Con ese costo, el precio mínimo para cubrir comisión y margen queda por encima de la referencia comparable.'
                : 'El precio sugerido queda cerca de 5 % por debajo de la referencia comparable y cubre el margen objetivo.';
        } else {
            $alerta .= ' Registra tu costo para confirmar que el precio protege tu margen después de la comisión.';
        }
        if (in_array($unidadBase, ['unidad', 'caja'], true) && $referenciaMercado === null) {
            $alerta .= ' En unidad o caja, confirma que el tamaño o contenido también sea comparable.';
        }

        $precioActualFinal = $precioActual > 0 ? $precioActual * (1 - $descuento / 100) : null;
        $precioPublicadoSugerido = round($precioSugeridoBase / $factor, 2);
        $precioMinimoPublicado = $precioMinimoBase !== null
            ? ceil(($precioMinimoBase / $factor) * 100 - 0.000001) / 100
            : null;
        if ($costo !== null) {
            $precioPublicadoSugerido = max($precioPublicadoSugerido, $precioMinimoPublicado);
        }
        $precioSugeridoFinal = $precioPublicadoSugerido * $factor * $factorDescuento;
        $montoComision = $precioSugeridoFinal * $comision;
        $netoProductor = $precioSugeridoFinal - $montoComision;
        return [
            'status' => 'success',
            'precio_sugerido' => $precioPublicadoSugerido,
            'precio_minimo' => $precioMinimoPublicado,
            'mediana_referencia' => round($mediana / $factor, 2),
            'precio_actual' => $precioActualFinal !== null ? round($precioActualFinal, 2) : null,
            'diferencia_actual_porcentaje' => $precioActualFinal !== null && $mediana > 0
                ? round((($precioActualFinal * $factor - $mediana) / $mediana) * 100, 1)
                : null,
            'precio_final_sugerido' => round($precioSugeridoFinal / $factor, 2),
            'comision_sugerida' => round($montoComision / $factor, 2),
            'neto_productor_sugerido' => round($netoProductor / $factor, 2),
            'ganancia_estimada' => $costo !== null ? round(($netoProductor - $costo * $factor) / $factor, 2) : null,
            'productores_comparables' => count($preciosProductores),
            'unidad_referencia' => $unidad,
            'tipo_referencia' => $referenciaMercado !== null ? 'mercado' : 'DACHI',
            'fuente_referencia' => $referenciaMercado['fuente'] ?? 'Precios vigentes de otros productores DACHI',
            'rango_referencia' => $referenciaMercado !== null
                ? [round((float) $referenciaMercado['precio_minimo'], 2), round((float) $referenciaMercado['precio_maximo'], 2)]
                : null,
            'comision_porcentaje' => round($comision * 100, 2),
            'margen_objetivo_porcentaje' => 15,
            'costo_registrado' => $costo !== null,
            'alerta' => $alerta,
        ];
    }

    private function unidadBasePrecio(string $unidad): array
    {
        $unidad = mb_strtolower(trim($unidad));
        return match ($unidad) {
            'kg' => ['kg', 1.0],
            'lb' => ['kg', 2.2046226218],
            'docena' => ['unidad', 1 / 12],
            'unidad' => ['unidad', 1.0],
            'litro' => ['litro', 1.0],
            'caja' => ['caja', 1.0],
            default => ['otra:' . $unidad, 1.0],
        };
    }

    private function mediana(array $valores): float
    {
        $total = count($valores);
        if ($total === 0) {
            return 0.0;
        }
        $mitad = intdiv($total, 2);
        return $total % 2 === 0 ? ((float) $valores[$mitad - 1] + (float) $valores[$mitad]) / 2 : (float) $valores[$mitad];
    }

    private function obtenerReferenciaMercado(string $nombre, string $unidad): ?array
    {
        $normalizado = mb_strtolower(@iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nombre) ?: $nombre);
        $stmt = $this->conn->prepare(
            "SELECT precio_minimo, precio_maximo, fuente
             FROM referencias_precio_mercado
             WHERE activo = 1 AND unidad_vendida = ? AND INSTR(?, LOWER(termino_producto)) > 0
             ORDER BY fecha_referencia DESC, id DESC LIMIT 1"
        );
        $stmt->bind_param('ss', $unidad, $normalizado);
        $stmt->execute();
        $referencia = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $referencia ?: null;
    }

    private function nombreEstandar(?int $idEstandar): string
    {
        if ($idEstandar === null) {
            return '';
        }
        $stmt = $this->conn->prepare('SELECT nombre FROM productos_estandarizados WHERE id = ?');
        if (!$stmt) {
            return '';
        }
        $stmt->bind_param('i', $idEstandar);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return (string) ($fila['nombre'] ?? '');
    }

    private function estandarPerteneceACategoria(int $idEstandar, int $idCategoria): bool
    {
        $stmt = $this->conn->prepare('SELECT 1 FROM productos_estandarizados WHERE id = ? AND id_categoria = ?');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ii', $idEstandar, $idCategoria);
        $stmt->execute();
        $existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $existe;
    }

    private function unidadPermitidaPorProducto(string $nombre, string $unidad): bool
    {
        // Productos que solo se venden por peso (tomate, uva, carnes, arroz...): unicamente libra o kilo.
        return !RecomendadorUnidad::soloPorPeso($nombre) || in_array($unidad, ['Kg', 'lb'], true);
    }

    public function crear(array $post, array $files, int $idUsuario, string $nombreCompleto): array
    {
        $conn = $this->conn;
        $nombre = trim($post['nombre'] ?? '');
        $descripcion = trim($post['descripcion'] ?? '');
        $precio = (float) ($post['precio'] ?? 0);
        $costoUnitario = trim((string) ($post['costo_unitario'] ?? '')) === '' ? null : (float) $post['costo_unitario'];
        $descuento = (float) ($post['descuento'] ?? 0);
        $imagen = trim($post['imagen'] ?? '');
        $cantidad = (int) ($post['cantidad'] ?? 0);
        $unidadVendida = trim($post['unidad_vendida'] ?? '');
        $estado = isset($post['estado']) && $post['estado'] === '0' ? 0 : 1;
        $estadoAprobacion = 'pendiente';
        $idCategoria = !empty($post['id_categoria']) ? (int) $post['id_categoria'] : null;
        $idProductoEstandar = !empty($post['id_producto_estandar']) ? (int) $post['id_producto_estandar'] : null;
        $nomProductor = trim($nombreCompleto);

        $qFinca = $conn->prepare("SELECT nombre_negocio FROM usuarios WHERE id = ?");
        if ($qFinca) {
            $qFinca->bind_param('i', $idUsuario);
            $qFinca->execute();
            if (($fFinca = $qFinca->get_result()->fetch_assoc()) && !empty(trim((string) ($fFinca['nombre_negocio'] ?? '')))) {
                $nomProductor = $fFinca['nombre_negocio'];
            }
            $qFinca->close();
        }

        $errorMessage = '';
        if ($idCategoria === null) {
            $errorMessage = 'Selecciona el tipo de producto.';
        } elseif ($idProductoEstandar === null) {
            $errorMessage = 'Selecciona el producto del catálogo.';
        } elseif (!$this->estandarPerteneceACategoria($idProductoEstandar, $idCategoria)) {
            $errorMessage = 'El producto del catálogo no corresponde al tipo de producto elegido.';
        } elseif ($nombre === '') {
            $errorMessage = 'El nombre del producto es obligatorio.';
        } elseif (mb_strlen($nombre) < 3) {
            $errorMessage = 'El nombre debe tener al menos 3 letras.';
        } elseif (mb_strlen($nombre) > 30) {
            $errorMessage = 'El nombre no puede superar los 30 caracteres.';
        } elseif (!preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/u', $nombre)) {
            $errorMessage = 'El nombre solo puede contener letras (las tildes sí están permitidas).';
        } elseif ($descripcion === '') {
            $errorMessage = 'La descripción es obligatoria.';
        } elseif (count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY)) < 40) {
            $palabrasDesc = count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY));
            $errorMessage = 'La descripción necesita al menos 40 palabras (llevas ' . $palabrasDesc . '). Cuenta qué es el producto, su origen y una característica clave.';
        } elseif (count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY)) > 120) {
            $palabrasDesc = count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY));
            $errorMessage = 'La descripción no puede superar las 120 palabras (tienes ' . $palabrasDesc . '). Recórtala un poco para que sea fácil de leer.';
        } elseif (trim((string) ($post['precio'] ?? '')) !== '' && !preg_match('/^\d{1,4}(\.\d{1,2})?$/', trim((string) $post['precio']))) {
            $errorMessage = 'El precio debe ser un número como 2.50 (máximo 2 decimales).';
        } elseif ($precio <= 0) {
            $errorMessage = 'El precio debe ser mayor a 0.';
        } elseif ($precio > 9999.99) {
            $errorMessage = 'El precio no puede ser mayor que B/. 9,999.99.';
        } elseif ($costoUnitario !== null && (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', trim((string) $post['costo_unitario'])) || $costoUnitario < 0 || $costoUnitario > 9999.99)) {
            $errorMessage = 'El costo debe estar entre B/. 0.00 y B/. 9,999.99.';
        } elseif ($descuento < 0 || $descuento > 90) {
            $errorMessage = 'El descuento debe estar entre 1 y 90 %.';
        } elseif ($cantidad < 1 || $cantidad > 99999) {
            $errorMessage = 'La cantidad debe estar entre 1 y 99,999.';
        } elseif ($unidadVendida === '') {
            $errorMessage = 'Selecciona la unidad de venta del producto.';
        } elseif (!$this->unidadPermitidaPorProducto($nombre . ' ' . $this->nombreEstandar($idProductoEstandar), $unidadVendida)) {
            $errorMessage = 'Este producto se vende por peso: elige libra (lb) o kilo (Kg).';
        } elseif (empty($post['compromiso'])) {
            $errorMessage = 'Debes confirmar que el producto es de tu propia producción.';
        } elseif ($idUsuario <= 0) {
            $errorMessage = 'No se ha podido identificar al productor.';
        }

        $fotosSubidas = [];
        $errorArchivo = '';

        if ($errorMessage === '') {
            $archivos = $files['imagenes_fotos'] ?? [];
            $totalFotos = !empty($archivos['name'] ?? []) ? count($archivos['name']) : 0;
            if ($totalFotos < 2) {
                $errorArchivo = 'Agrega al menos 2 imágenes del producto (llevas ' . $totalFotos . ').';
            } elseif ($totalFotos > 5) {
                $errorArchivo = 'Máximo 5 imágenes por producto.';
            } else {
                $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
                for ($i = 0; $i < $totalFotos; $i++) {
                    if (($archivos['error'][$i] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if (($archivos['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                        $errorArchivo = 'No se pudo subir una de las fotos del producto.';
                        break;
                    }
                    $extension = strtolower(pathinfo((string) ($archivos['name'][$i] ?? ''), PATHINFO_EXTENSION));
                    if (!in_array($extension, $permitidas, true)) {
                        $errorArchivo = 'Las fotos deben ser JPG, PNG o WEBP.';
                        break;
                    }
                    if (($archivos['size'][$i] ?? 0) > 2 * 1024 * 1024) {
                        $errorArchivo = 'Cada foto no puede superar los 2 MB.';
                        break;
                    }
                    $bytes = @file_get_contents($archivos['tmp_name'][$i]);
                    if ($bytes === false) {
                        $errorArchivo = 'No se pudo leer una de las fotos del producto.';
                        break;
                    }
                    $mime = mime_content_type($archivos['tmp_name'][$i]) ?: 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
                    $fotosSubidas[] = [
                        'bytes'  => $bytes,
                        'mime'   => $mime,
                        'nombre' => (string) ($archivos['name'][$i] ?? ''),
                        'tamano' => strlen($bytes),
                    ];
                }
            }
        }
        if ($errorArchivo === '' && count($fotosSubidas) > 1) {
            $idxPrincipal = (int) ($post['imagen_principal'] ?? 0);
            if ($idxPrincipal > 0 && $idxPrincipal < count($fotosSubidas)) {
                $fotoElegida = $fotosSubidas[$idxPrincipal];
                array_splice($fotosSubidas, $idxPrincipal, 1);
                array_unshift($fotosSubidas, $fotoElegida);
            }
        }

        if ($errorArchivo !== '') {
            return ['status' => 'error', 'message' => $errorArchivo];
        }
        if ($errorMessage !== '') {
            return ['status' => 'error', 'message' => $errorMessage];
        }

        $referencia = $nombre;
        if ($idProductoEstandar !== null) {
            $qRef = $conn->prepare("SELECT nombre FROM productos_estandarizados WHERE id = ?");
            $qRef->bind_param('i', $idProductoEstandar);
            $qRef->execute();
            if (($fRef = $qRef->get_result()->fetch_assoc())) {
                $referencia = $fRef['nombre'];
            }
            $qRef->close();
        }
        $codigo = CodigoProductoUtil::generarCodigo($conn, $idCategoria, $referencia);

        if ($idCategoria !== null) {
            if ($idProductoEstandar !== null) {
                $stmt = $conn->prepare(
                    "INSERT INTO productos (nombre, descripcion, precio, costo_unitario, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                     VALUES (?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );
                $stmt->bind_param('ssdddsisisiiis', $nombre, $descripcion, $precio, $costoUnitario, $descuento, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idCategoria, $idProductoEstandar, $idUsuario, $codigo);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO productos (nombre, descripcion, precio, costo_unitario, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                     VALUES (?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW())"
                );
                $stmt->bind_param('ssdddsisisiis', $nombre, $descripcion, $precio, $costoUnitario, $descuento, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idCategoria, $idUsuario, $codigo);
            }
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO productos (nombre, descripcion, precio, costo_unitario, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                 VALUES (?, ?, ?, ?, ?, '', ?, ?, ?, ?, ?, NULL, NULL, ?, ?, NOW())"
            );
            $stmt->bind_param('ssdddsisisis', $nombre, $descripcion, $precio, $costoUnitario, $descuento, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idUsuario, $codigo);
        }

        if ($stmt) {
            if ($stmt->execute()) {
                $nuevoIdProducto = (int) $stmt->insert_id;
                $stmt->close();

                // Aviso de pocas unidades (si el productor no lo escribe, queda en 10).
                $avisoNuevo = trim((string) ($post['aviso_cantidad'] ?? ''));
                if ($nuevoIdProducto > 0 && preg_match('/^\d{1,5}$/', $avisoNuevo)) {
                    $stmtAviso = $conn->prepare('UPDATE productos SET aviso_cantidad = ? WHERE id = ?');
                    $avisoInt = (int) $avisoNuevo;
                    $stmtAviso->bind_param('ii', $avisoInt, $nuevoIdProducto);
                    $stmtAviso->execute();
                    $stmtAviso->close();
                }

                // Insertar imagenes como BLOB en imagenes_prod_productores
                if ($nuevoIdProducto > 0 && count($fotosSubidas) > 0) {
                    $insImg = $conn->prepare(
                        "INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $orden = 0;
                    $imagenIdPrincipal = 0;
                    foreach ($fotosSubidas as $idx => $foto) {
                        $esPrincipal = $idx === 0 ? 1 : 0;
                        $insImg->bind_param(
                            'isbsiiii',
                            $idUsuario, $foto['bytes'], $foto['mime'], $foto['nombre'], $foto['tamano'], $esPrincipal, $nuevoIdProducto, $orden
                        );
                        $insImg->execute();
                        if ($idx === 0) {
                            $imagenIdPrincipal = (int) $insImg->insert_id;
                        }
                        $orden++;
                    }
                    $insImg->close();

                    // Vincular imagen principal al producto
                    if ($imagenIdPrincipal > 0) {
                        $updProd = $conn->prepare("UPDATE productos SET imagen_id = ? WHERE id = ?");
                        $updProd->bind_param('ii', $imagenIdPrincipal, $nuevoIdProducto);
                        $updProd->execute();
                        $updProd->close();
                    }
                }

                if ($nuevoIdProducto > 0) {
                    $notifSvc = new NotificacionProductoService($conn);
                    $notifSvc->notificarProductoCreado($nuevoIdProducto, $idUsuario, $nombre);
                }

                return ['status' => 'success'];
            }
            $errorMessage = 'Error al guardar el producto en la base de datos.';
            $stmt->close();
        } else {
            $errorMessage = 'Error interno al preparar la consulta.';
        }

        return ['status' => 'error', 'message' => $errorMessage];
    }

    public function eliminar(int $idProducto, int $idUsuario): void
    {
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare("DELETE FROM productos WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('ii', $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function toggleEstado(int $idProducto, int $estadoNuevo, int $idUsuario): void
    {
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare("UPDATE productos SET estado = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('iii', $estadoNuevo, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function actualizarDescuento(int $idProducto, float $descuento, int $idUsuario): void
    {
        if ($descuento < 0) {
            $descuento = 0;
        }
        if ($descuento > 90) {
            $descuento = 90;
        }
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare("UPDATE productos SET descuento = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('dii', $descuento, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function editar(array $post, int $idUsuario): void
    {
        $idProducto = (int) ($post['id_producto'] ?? 0);
        $nombre = trim($post['nombre'] ?? '');
        $descripcion = trim($post['descripcion'] ?? '');
        $precio = (float) ($post['precio'] ?? 0);
        $costoUnitario = trim((string) ($post['costo_unitario'] ?? '')) === '' ? null : (float) $post['costo_unitario'];
        $cantidad = (int) ($post['cantidad'] ?? 0);
        $unidadVendida = trim($post['unidad_vendida'] ?? '');
        $estado = isset($post['estado']) && $post['estado'] === '0' ? 0 : 1;

        $palabras = count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY));
        if ($nombre === '' || $idProducto <= 0 || $idUsuario <= 0 || $unidadVendida === ''
            || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 30
            || !preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/u', $nombre)
            || $palabras < 40 || $palabras > 120
            || !preg_match('/^\d{1,4}(\.\d{1,2})?$/', trim((string) ($post['precio'] ?? ''))) || $precio <= 0 || $precio > 9999.99
            || ($costoUnitario !== null && (!preg_match('/^\d{1,4}(\.\d{1,2})?$/', trim((string) $post['costo_unitario'])) || $costoUnitario < 0 || $costoUnitario > 9999.99))
            || !preg_match('/^\d+$/', (string) ($post['cantidad'] ?? '')) || $cantidad > 99999
            || !in_array($unidadVendida, ['Kg', 'lb', 'Docena', 'Unidad', 'Litro', 'Caja'], true)) {
            return; // datos fuera de las reglas: no se guarda (el navegador ya avisa cada error)
        }
        if (!$this->unidadPermitidaPorProducto($nombre, $unidadVendida)) {
            return;
        }
        // Avisar cuando queden pocas unidades (si no viene, se conserva el valor actual).
        $avisoTexto = trim((string) ($post['aviso_cantidad'] ?? ''));
        if ($avisoTexto !== '' && (!preg_match('/^\d+$/', $avisoTexto) || (int) $avisoTexto > 99999)) {
            return;
        }
        $aviso = $avisoTexto === '' ? null : (int) $avisoTexto;
        $stmt = $this->conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, costo_unitario = ?, cantidad = ?, aviso_cantidad = COALESCE(?, aviso_cantidad), unidad_vendida = ?, estado = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('ssddiisiii', $nombre, $descripcion, $precio, $costoUnitario, $cantidad, $aviso, $unidadVendida, $estado, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function reenviarAprobacion(int $idProducto, int $idUsuario): void
    {
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare(
            "UPDATE productos SET estado_aprobacion = 'pendiente', motivo_rechazo = NULL
             WHERE id = ? AND id_usuario = ?"
        );
        $stmt->bind_param('ii', $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();

        $nombreProd = '';
        $stmtN = $this->conn->prepare("SELECT nombre FROM productos WHERE id = ?");
        $stmtN->bind_param('i', $idProducto);
        $stmtN->execute();
        $fN = $stmtN->get_result()->fetch_assoc();
        $stmtN->close();
        $nombreProd = $fN['nombre'] ?? '';
        if ($nombreProd !== '') {
            $notifSvc = new NotificacionProductoService($this->conn);
            $notifSvc->notificarProductoCreado($idProducto, $idUsuario, $nombreProd);
        }
    }
}
