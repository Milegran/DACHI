<?php

class AdminProductoService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public static function normalizaNombre(string $nombre): string
    {
        $sinAcentos = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ', 'ç', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ü', 'Ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n', 'c', 'A', 'E', 'I', 'O', 'U', 'U', 'N'],
            $nombre
        );
        return mb_strtolower(trim(preg_replace('/\s+/', ' ', $sinAcentos)));
    }

    private function buildFilterParams(
        string $busqueda = '',
        string $estado = '',
        string $categoria = ''
    ): array
    {
        $conds = [];
        $params = [];
        $types = '';

        if ($busqueda !== '') {
            $b = '%' . $busqueda . '%';
            $conds[] = "(pe.nombre LIKE ? OR COALESCE(c.nombre, '') LIKE ?)";
            $params = array_merge($params, [$b, $b]);
            $types .= 'ss';
        }

        if ($estado === 'activo' || $estado === 'inactivo') {
            $conds[] = "pe.estado = ?";
            $params[] = $estado;
            $types .= 's';
        }

        if ($categoria !== '') {
            $conds[] = "pe.id_categoria = ?";
            $params[] = (int)$categoria;
            $types .= 'i';
        }

        return [$conds, $params, $types];
    }

    private function bindParams(mysqli_stmt $stmt, string $types, array $params): void
    {
        if (count($params) === 0) return;
        $bindParams = [$types];
        foreach ($params as $i => &$v) {
            $bindParams[] = &$v;
        }
        unset($v);
        call_user_func_array([$stmt, 'bind_param'], $bindParams);
    }

    public function obtenerEstandarizados(
        string $busqueda = '',
        string $estado = '',
        string $categoria = '',
        string $orden = 'id',
        string $direccion = 'DESC',
        int $pagina = 1,
        int $limite = 15
    ): array
    {
        [$conds, $params, $types] = $this->buildFilterParams($busqueda, $estado, $categoria);

        $sql = "SELECT pe.id, pe.nombre, pe.imagen, pe.estado,
                       pe.created_at, pe.updated_at, pe.id_categoria,
                       COALESCE(c.nombre, 'Sin categoría') AS categoria,
                       (SELECT COUNT(*) FROM productos p WHERE p.id_producto_estandar = pe.id) AS total_productos
                FROM productos_estandarizados pe
                LEFT JOIN categorias c ON pe.id_categoria = c.id";

        if (count($conds) > 0) {
            $sql .= " WHERE " . implode(' AND ', $conds);
        }

        $colMap = [
            'id' => 'pe.id', 'nombre' => 'pe.nombre', 'categoria' => 'c.nombre',
            'estado' => 'pe.estado', 'created_at' => 'pe.created_at'
        ];
        $col = $colMap[$orden] ?? 'pe.id';
        $dir = strtoupper($direccion) === 'ASC' ? 'ASC' : 'DESC';
        $offset = max(0, ($pagina - 1) * $limite);
        $sql .= " ORDER BY $col $dir LIMIT ? OFFSET ?";
        $types .= 'ii';
        $params[] = $limite;
        $params[] = $offset;

        $stmt = $this->conn->prepare($sql);
        $this->bindParams($stmt, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $productos = [];
        while ($row = $result->fetch_assoc()) {
            $productos[] = $row;
        }
        $stmt->close();
        return $productos;
    }

    public function contarEstandarizados(
        string $busqueda = '',
        string $estado = '',
        string $categoria = ''
    ): int
    {
        [$conds, $params, $types] = $this->buildFilterParams($busqueda, $estado, $categoria);

        $sql = "SELECT COUNT(*) AS total
                FROM productos_estandarizados pe
                LEFT JOIN categorias c ON pe.id_categoria = c.id";

        if (count($conds) > 0) {
            $sql .= " WHERE " . implode(' AND ', $conds);
        }

        $stmt = $this->conn->prepare($sql);
        $this->bindParams($stmt, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return (int)($row['total'] ?? 0);
    }

    public function obtenerEstadisticas(): array
    {
        $stats = ['total' => 0, 'activo' => 0, 'inactivo' => 0];

        $result = $this->conn->query(
            "SELECT COALESCE(estado, 'activo') AS estado, COUNT(*) AS total
             FROM productos_estandarizados GROUP BY estado"
        );
        while ($row = $result->fetch_assoc()) {
            $estado = $row['estado'];
            if (in_array($estado, ['activo', 'inactivo'], true)) {
                $stats[$estado] = (int)$row['total'];
            }
            $stats['total'] += (int)$row['total'];
        }
        return $stats;
    }

    public function obtenerCategorias(): array
    {
        $result = $this->conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
        $cats = [];
        while ($row = $result->fetch_assoc()) {
            $cats[] = $row;
        }
        return $cats;
    }

    public function obtenerEstandarizado(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT pe.*, COALESCE(c.nombre, 'Sin categoría') AS categoria
             FROM productos_estandarizados pe
             LEFT JOIN categorias c ON pe.id_categoria = c.id
             WHERE pe.id = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function cambiarEstadoEstandarizado(int $id, string $nuevoEstado): array
    {
        $validos = ['activo', 'inactivo'];
        if (!in_array($nuevoEstado, $validos, true)) {
            return ['status' => 'error', 'message' => 'Estado no válido'];
        }

        $stmt = $this->conn->prepare("UPDATE productos_estandarizados SET estado = ? WHERE id = ?");
        $stmt->bind_param('si', $nuevoEstado, $id);
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($afectado === 0) {
            return ['status' => 'error', 'message' => 'Producto estandarizado no encontrado'];
        }

        return ['status' => 'success', 'message' => 'Estado actualizado correctamente'];
    }

    public function actualizarImagenEstandarizado(int $id, string $rutaImagen): bool
    {
        $cur = $this->obtenerEstandarizado($id);
        $stmt = $this->conn->prepare("UPDATE productos_estandarizados SET imagen = ? WHERE id = ?");
        $stmt->bind_param('si', $rutaImagen, $id);
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($cur !== null) {
            $vieja = $cur['imagen'] ?? '';
            if ($afectado > 0 && $vieja !== '' && $vieja !== $rutaImagen
                && str_starts_with($vieja, 'img/estandarizados/')
                && !str_ends_with($vieja, '.svg')
            ) {
                $archivo = __DIR__ . '/../../../' . $vieja;
                if (is_file($archivo)) {
                    @unlink($archivo);
                }
            }
        }

        return true;
    }

    public function eliminarEstandarizado(int $id): array
    {
        $prod = $this->obtenerEstandarizado($id);
        if ($prod === null) {
            return ['status' => 'error', 'message' => 'Producto estandarizado no encontrado'];
        }

        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS total FROM productos WHERE id_producto_estandar = ?"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $usado = (int)$stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        if ($usado > 0) {
            return ['status' => 'error', 'message' => 'No se puede eliminar: hay productos de productores vinculados a este estandarizado'];
        }

        $stmt = $this->conn->prepare("DELETE FROM productos_estandarizados WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($afectado === 0) {
            return ['status' => 'error', 'message' => 'Producto estandarizado no encontrado'];
        }

        $imagen = $prod['imagen'] ?? '';
        if ($imagen !== ''
            && str_starts_with($imagen, 'img/estandarizados/')
            && !str_ends_with($imagen, '.svg')
        ) {
            $archivo = __DIR__ . '/../../../' . $imagen;
            if (is_file($archivo)) {
                @unlink($archivo);
            }
        }

        return ['status' => 'success', 'message' => 'Producto estandarizado eliminado correctamente'];
    }

    public function crearEstandarizado(array $data): array
    {
        $nombre = trim($data['nombre'] ?? '');
        $idCategoria = !empty($data['id_categoria']) ? (int)$data['id_categoria'] : null;
        $estado = in_array($data['estado'] ?? '', ['activo', 'inactivo'], true) ? $data['estado'] : 'activo';

        if ($nombre === '') {
            return ['status' => 'error', 'message' => 'El nombre del producto es obligatorio'];
        }
        if (mb_strlen($nombre) > 150) {
            return ['status' => 'error', 'message' => 'El nombre no puede exceder 150 caracteres'];
        }

        $norm = self::normalizaNombre($nombre);
        if ($this->existeNombre($norm)) {
            return ['status' => 'error', 'message' => 'Ya existe un producto estandarizado con ese nombre'];
        }

        $stmt = $this->conn->prepare(
            "INSERT INTO productos_estandarizados (id_categoria, nombre, nombre_norm, imagen, estado, created_at)
             VALUES (?, ?, ?, '', ?, NOW())"
        );
        $stmt->bind_param('isss', $idCategoria, $nombre, $norm, $estado);
        $stmt->execute();
        $id = $stmt->insert_id;
        $stmt->close();

        if ($id <= 0) {
            return ['status' => 'error', 'message' => 'Error al crear el producto estandarizado'];
        }

        $ruta = $this->regenerarImagenSVG($id, $nombre, $idCategoria);
        return ['status' => 'success', 'message' => 'Producto estandarizado creado correctamente', 'id' => $id, 'imagen' => $ruta];
    }

    public function actualizarEstandarizado(array $data): array
    {
        $id = (int)($data['id'] ?? 0);
        $nombre = trim($data['nombre'] ?? '');
        $idCategoria = !empty($data['id_categoria']) ? (int)$data['id_categoria'] : null;
        $estado = in_array($data['estado'] ?? '', ['activo', 'inactivo'], true) ? $data['estado'] : 'activo';

        if ($id <= 0) {
            return ['status' => 'error', 'message' => 'ID de producto inválido'];
        }
        if ($nombre === '') {
            return ['status' => 'error', 'message' => 'El nombre del producto es obligatorio'];
        }
        if (mb_strlen($nombre) > 150) {
            return ['status' => 'error', 'message' => 'El nombre no puede exceder 150 caracteres'];
        }

        $norm = self::normalizaNombre($nombre);
        $stmt = $this->conn->prepare(
            "SELECT id FROM productos_estandarizados WHERE nombre_norm = ? AND id <> ?"
        );
        $stmt->bind_param('si', $norm, $id);
        $stmt->execute();
        $dup = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($dup) {
            return ['status' => 'error', 'message' => 'Ya existe un producto estandarizado con ese nombre'];
        }

        // Decisión de imagen: archivo nuevo > URL nueva > mantener > restablecer automática
        $quitarImagen = (($data['quitar_imagen'] ?? '') === '1');
        $nuevaImagen = trim($data['imagen_nueva'] ?? '');

        $cur = $this->obtenerEstandarizado($id);
        $curImg = $cur['imagen'] ?? '';

        $imagenFinal = null; // null = no tocar imagen
        if ($quitarImagen && $nuevaImagen === '') {
            $imagenFinal = $this->regenerarImagenSVG($id, $nombre, $idCategoria);
        } elseif ($nuevaImagen !== '') {
            $imagenFinal = $nuevaImagen;
        }

        if ($imagenFinal === null) {
            $stmt = $this->conn->prepare(
                "UPDATE productos_estandarizados SET nombre = ?, nombre_norm = ?, id_categoria = ?, estado = ?, updated_at = NOW() WHERE id = ?"
            );
            $stmt->bind_param('ssisi', $nombre, $norm, $idCategoria, $estado, $id);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE productos_estandarizados SET nombre = ?, nombre_norm = ?, id_categoria = ?, estado = ?, imagen = ?, updated_at = NOW() WHERE id = ?"
            );
            $stmt->bind_param('ssissi', $nombre, $norm, $idCategoria, $estado, $imagenFinal, $id);
        }
        $stmt->execute();
        $stmt->close();

        // Limpiar archivo subido viejo si ya no se usa
        if ($imagenFinal !== null && $imagenFinal !== $curImg
            && $curImg !== ''
            && str_starts_with($curImg, 'img/estandarizados/')
            && !str_ends_with($curImg, '.svg')
        ) {
            $viejo = __DIR__ . '/../../../' . $curImg;
            if (is_file($viejo)) {
                @unlink($viejo);
            }
        }

        return [
            'status' => 'success',
            'message' => 'Producto estandarizado actualizado correctamente',
            'imagen' => $imagenFinal ?? $curImg
        ];
    }

    private function existeNombre(string $norm): bool
    {
        $stmt = $this->conn->prepare("SELECT id FROM productos_estandarizados WHERE nombre_norm = ?");
        $stmt->bind_param('s', $norm);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row !== null;
    }

    public function regenerarImagenSVG(int $id, string $nombre, ?int $idCategoria): string
    {
        $dirImgSVG = __DIR__ . '/../../../img/estandarizados';
        if (!is_dir($dirImgSVG)) {
            @mkdir($dirImgSVG, 0775, true);
        }
        $archivo = $dirImgSVG . '/est_' . $id . '.svg';
        if (file_put_contents($archivo, self::svgPlaceholder($nombre, $idCategoria)) !== false) {
            $ruta = 'img/estandarizados/est_' . $id . '.svg';
            $upd = $this->conn->prepare("UPDATE productos_estandarizados SET imagen = ? WHERE id = ?");
            $upd->bind_param('si', $ruta, $id);
            $upd->execute();
            $upd->close();
            return $ruta;
        }
        return 'img/estandarizados/est_' . $id . '.svg';
    }

    private static function escXml(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    public static function svgPlaceholder(string $nombre, ?int $idCat): string
    {
        $palette = [
            1  => ['#C8E6C9', '#2E7D32'],  // verduras
            2  => ['#FFE0B2', '#E65100'],  // frutas
            3  => ['#D7CCC8', '#3E2723'],  // café
            4  => ['#FFF9C4', '#F9A825'],  // miel
            5  => ['#BBDEFB', '#1565C0'],  // lácteos
            6  => ['#FFCDD2', '#C62828'],  // carnes
            7  => ['#DCEDC8', '#558B2F'],  // granos
            8  => ['#F8BBD0', '#AD1457'],  // tubérculos
            9  => ['#C8E6C9', '#33691E'],  // hierbas
            19 => ['#B2DFDB', '#00695C'],  // hortalizas
            20 => ['#D1C4E9', '#4527A0'],  // semillas
            21 => ['#E3F2FD', '#0277BD'],  // leche
            22 => ['#FFF9C4', '#F57F17'],  // huevos
            23 => ['#D7CCC8', '#4E342E'],  // cacao
            24 => ['#FFCCBC', '#BF360C'],  // especias
        ];
        [$c1, $c2] = $palette[$idCat] ?? ['#E0E0E0', '#616161'];

        $maxW = 380;
        $fontSize = 34;
        $words = preg_split('/\s+/', trim($nombre));
        $lines = [];
        $line = '';
        foreach ($words as $w) {
            $try = $line === '' ? $w : $line . ' ' . $w;
            if (mb_strlen($try) * $fontSize * 0.62 <= $maxW) {
                $line = $try;
            } else {
                if ($line !== '') {
                    $lines[] = $line;
                }
                $line = $w;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        $long = max(array_map('mb_strlen', $lines));
        if ($long * $fontSize * 0.62 > $maxW) {
            $fontSize = (int)floor($maxW / ($long * 0.62));
        }

        $lh = $fontSize * 1.4;
        $totalH = count($lines) * $lh;
        $y = 235 - $totalH / 2 + $lh / 2;

        $textos = '';
        foreach ($lines as $idx => $ln) {
            $ty = $y + $idx * $lh;
            $textos .= sprintf(
                '<text x="230" y="%.1f" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="%d" font-weight="bold" fill="#ffffff" style="paint-order:stroke" stroke="rgba(0,0,0,0.35)" stroke-width="2">%s</text>',
                $ty, $fontSize, self::escXml($ln)
            );
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="460" height="460" viewBox="0 0 460 460">'
            . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
            . '<stop offset="0" stop-color="' . $c1 . '"/>'
            . '<stop offset="1" stop-color="' . $c2 . '"/>'
            . '</linearGradient></defs>'
            . '<rect width="460" height="460" fill="url(#g)"/>'
            . '<circle cx="400" cy="60" r="140" fill="#ffffff" opacity="0.12"/>'
            . '<circle cx="50" cy="420" r="110" fill="#000000" opacity="0.07"/>'
            . '<rect x="60" y="52" width="340" height="34" rx="17" fill="#ffffff" opacity="0.22"/>'
            . '<text x="230" y="75" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="15" letter-spacing="2.5" font-weight="600" fill="#ffffff" opacity="0.95">CATALOGO ESTANDARIZADO</text>'
            . $textos
            . '</svg>';
    }

    public function generarCodigoProducto(?int $idCategoria, string $nombreReferencia): string
    {
        return CodigoProductoUtil::generarCodigo($this->conn, $idCategoria, $nombreReferencia);
    }

    public function obtenerProductoProductor(int $idProducto): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT p.*, COALESCE(c.nombre, 'Sin categoría') AS categoria
             FROM productos p
             LEFT JOIN categorias c ON p.id_categoria = c.id
             WHERE p.id = ?"
        );
        $stmt->bind_param('i', $idProducto);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function actualizarProductoProductor(array $data, ?array $imagenNuevaBlob = null): array
    {
        $id = (int)($data['id'] ?? 0);
        $nombre = trim($data['nombre'] ?? '');
        $descripcion = trim($data['descripcion'] ?? '');
        $precio = (float)($data['precio'] ?? 0);
        $cantidad = (int)($data['cantidad'] ?? 0);
        $descuentoEnviado = isset($data['descuento']) && $data['descuento'] !== '';
        $descuento = $descuentoEnviado ? (float) $data['descuento'] : null;
        $unidadVendida = trim($data['unidad_vendida'] ?? '');
        $idCategoria = !empty($data['id_categoria']) ? (int)$data['id_categoria'] : null;
        $idProductoEstandar = !empty($data['id_producto_estandar']) ? (int)$data['id_producto_estandar'] : null;
        $estado = isset($data['estado']) ? (int)$data['estado'] : 1;
        $estadoAprobacion = in_array($data['estado_aprobacion'] ?? '', ['pendiente', 'aprobado', 'rechazado', 'inactivo'], true)
            ? $data['estado_aprobacion'] : 'pendiente';
        $motivoRechazo = $estadoAprobacion === 'rechazado' ? trim($data['motivo_rechazo'] ?? '') : null;

        if ($id <= 0) {
            return ['status' => 'error', 'message' => 'ID de producto inválido'];
        }
        if ($nombre === '') {
            return ['status' => 'error', 'message' => 'El nombre del producto es obligatorio'];
        }
        if (mb_strlen($nombre) > 150) {
            return ['status' => 'error', 'message' => 'El nombre no puede exceder 150 caracteres'];
        }
        if ($precio <= 0) {
            return ['status' => 'error', 'message' => 'El precio debe ser mayor a 0'];
        }
        if ($cantidad < 0) {
            return ['status' => 'error', 'message' => 'La cantidad no puede ser negativa'];
        }
        if ($descuento !== null && ($descuento < 0 || $descuento > 90)) {
            return ['status' => 'error', 'message' => 'El descuento debe estar entre 0 y 90%'];
        }
        if ($unidadVendida === '') {
            return ['status' => 'error', 'message' => 'Debe indicar la unidad de venta'];
        }

        $actual = $this->obtenerProductoProductor($id);
        if ($actual === null) {
            return ['status' => 'error', 'message' => 'Producto no encontrado'];
        }
        // Sin campo de descuento en la peticion se conserva el del productor.
        if ($descuento === null) {
            $descuento = (float) ($actual['descuento'] ?? 0);
        }

        // Decisión de imagen principal: BLOB nuevo > URL > mantener > quitar
        $quitarImagen = (($data['quitar_imagen'] ?? '') === '1');
        $nuevaImagenUrl = trim($data['imagen_nueva'] ?? '');
        $imagenIdActual = (int) ($actual['imagen_id'] ?? 0);

        if ($imagenNuevaBlob !== null) {
            // Insertar nuevo BLOB y actualizar imagen_id
            $idUsuario = (int) ($actual['id_usuario'] ?? 0);
            $ins = $this->conn->prepare(
                "INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
                 VALUES (?, ?, ?, ?, ?, 1, ?, 0)"
            );
            $ins->bind_param(
                'isbsiii',
                $idUsuario, $imagenNuevaBlob['bytes'], $imagenNuevaBlob['mime'],
                $imagenNuevaBlob['nombre'], $imagenNuevaBlob['tamano'], $id
            );
            $ins->execute();
            $nuevoImagenId = (int) $ins->insert_id;
            $ins->close();

            $upd = $this->conn->prepare("UPDATE productos SET imagen_id = ? WHERE id = ?");
            $upd->bind_param('ii', $nuevoImagenId, $id);
            $upd->execute();
            $upd->close();

            // Eliminar BLOB viejo si existía
            if ($imagenIdActual > 0) {
                $del = $this->conn->prepare("DELETE FROM imagenes_prod_productores WHERE id = ? AND id_producto = ?");
                $del->bind_param('ii', $imagenIdActual, $id);
                $del->execute();
                $del->close();
            }
        } elseif ($quitarImagen && $nuevaImagenUrl === '') {
            // Quitar imagen: eliminar BLOB y limpiar imagen_id
            if ($imagenIdActual > 0) {
                $del = $this->conn->prepare("DELETE FROM imagenes_prod_productores WHERE id = ? AND id_producto = ?");
                $del->bind_param('ii', $imagenIdActual, $id);
                $del->execute();
                $del->close();
            }
            $upd = $this->conn->prepare("UPDATE productos SET imagen_id = NULL WHERE id = ?");
            $upd->bind_param('i', $id);
            $upd->execute();
            $upd->close();
        } elseif ($nuevaImagenUrl !== '') {
            // URL externa: guardar en columna imagen como string
            $stmt = $this->conn->prepare(
                "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, descuento = ?, cantidad = ?,
                        unidad_vendida = ?, id_categoria = ?, id_producto_estandar = ?,
                        estado = ?, estado_aprobacion = ?, motivo_rechazo = ?, imagen = ?, imagen_id = NULL, updated_at = NOW()
                 WHERE id = ?"
            );
            $stmt->bind_param(
                'ssddisiiisssi',
                $nombre, $descripcion, $precio, $descuento, $cantidad, $unidadVendida,
                $idCategoria, $idProductoEstandar, $estado, $estadoAprobacion,
                $motivoRechazo, $nuevaImagenUrl, $id
            );
            $stmt->execute();
            $stmt->close();

            return [
                'status' => 'success',
                'message' => 'Producto actualizado correctamente',
                'imagen' => $nuevaImagenUrl
            ];
        }

        $stmt = $this->conn->prepare(
            "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, descuento = ?, cantidad = ?,
                    unidad_vendida = ?, id_categoria = ?, id_producto_estandar = ?,
                    estado = ?, estado_aprobacion = ?, motivo_rechazo = ?, updated_at = NOW()
             WHERE id = ?"
        );
        // motivo_rechazo es texto: se enlaza como 's' (antes 'i' lo guardaba como 0).
        $stmt->bind_param(
            'ssddisiiissi',
            $nombre, $descripcion, $precio, $descuento, $cantidad, $unidadVendida,
            $idCategoria, $idProductoEstandar, $estado, $estadoAprobacion,
            $motivoRechazo, $id
        );
        $stmt->execute();
        $stmt->close();

        $imagenResultado = '';
        if ($imagenNuevaBlob !== null) {
            $imagenResultado = 'imagen_blob';
        } elseif ($imagenIdActual > 0) {
            $imagenResultado = 'imagen_blob';
        }

        return [
            'status' => 'success',
            'message' => 'Producto actualizado correctamente',
            'imagen' => $imagenResultado
        ];
    }

    public function guardarGaleria(int $idProducto, array $galeriaBlobs, int $idUsuario): void
    {
        if (count($galeriaBlobs) === 0) {
            return;
        }
        $stmt = $this->conn->prepare(
            "SELECT COALESCE(MAX(orden), 0) + 1 AS sig FROM imagenes_prod_productores WHERE id_producto = ?"
        );
        $stmt->bind_param('i', $idProducto);
        $stmt->execute();
        $orden = (int)$stmt->get_result()->fetch_assoc()['sig'];
        $stmt->close();

        $ins = $this->conn->prepare(
            "INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?)"
        );
        foreach ($galeriaBlobs as $blob) {
            $ins->bind_param(
                'isbsiii',
                $idUsuario, $blob['bytes'], $blob['mime'], $blob['nombre'], $blob['tamano'], $idProducto, $orden
            );
            $ins->execute();
            $orden++;
        }
        $ins->close();
    }

    public function eliminarImagenesGaleria(int $idProducto, array $ids): void
    {
        $ids = array_filter(array_map('intval', $ids), fn ($i) => $i > 0);
        if (count($ids) === 0) {
            return;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $del = $this->conn->prepare("DELETE FROM imagenes_prod_productores WHERE id_producto = ? AND es_principal = 0 AND id IN ($in)");
        $this->bindParams($del, 'i' . str_repeat('i', count($ids)), array_merge([$idProducto], $ids));
        $del->execute();
        $del->close();
    }

    public function cambiarEstadoProducto(int $idProducto, string $nuevoEstado, string $motivo = ''): array
    {
        $validos = ['pendiente', 'aprobado', 'rechazado', 'inactivo'];
        if (!in_array($nuevoEstado, $validos, true)) {
            return ['status' => 'error', 'message' => 'Estado no válido'];
        }

        if ($nuevoEstado === 'rechazado' && $motivo === '') {
            return ['status' => 'error', 'message' => 'Debe indicar un motivo de rechazo'];
        }

        $motivo = $nuevoEstado === 'rechazado' ? $motivo : null;
        $stmt = $this->conn->prepare(
            "UPDATE productos SET estado_aprobacion = ?, motivo_rechazo = ? WHERE id = ?"
        );
        $stmt->bind_param('ssi', $nuevoEstado, $motivo, $idProducto);
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($afectado === 0) {
            return ['status' => 'error', 'message' => 'Producto no encontrado'];
        }

        require_once __DIR__ . '/../../Services/NotificacionProductoService.php';
        $notifSvc = new NotificacionProductoService($this->conn);
        $notifSvc->notificarCambioEstado($idProducto, $nuevoEstado, $motivo);

        return ['status' => 'success', 'message' => 'Estado actualizado correctamente'];
    }
}