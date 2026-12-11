<?php

require_once __DIR__ . '/../../Validators/AuthValidator.php';

if (!function_exists('urlImagen')) {
    require_once __DIR__ . '/../../Helpers/ImagenHelper.php';
}

class AdminUsuarioService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function obtenerProductores(string $busqueda = '', bool $soloInactivos = false): array
    {
        $sql = "SELECT u.id, u.id_rol, u.nombre, u.apellido, u.correo, u.telefono, u.estado,
                       u.fecha_registro, u.ubicacion_finca, u.ultimo_acceso,
                       (SELECT COUNT(*) FROM productos p WHERE p.id_usuario = u.id) AS total_productos
                FROM usuarios u
                WHERE u.id_rol = 2";

        if ($soloInactivos) {
            $sql .= " AND u.estado = 'inactivo'";
        }

        if ($busqueda !== '') {
            $busqueda = '%' . $busqueda . '%';
            $sql .= " AND (u.nombre LIKE ? OR u.apellido LIKE ? OR u.correo LIKE ?)";
            $stmt = $this->conn->prepare($sql . " ORDER BY u.estado = 'inactivo' ASC, u.id DESC");
            $stmt->bind_param('sss', $busqueda, $busqueda, $busqueda);
        } else {
            $stmt = $this->conn->prepare($sql . " ORDER BY u.estado = 'inactivo' ASC, u.id DESC");
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $productores = [];
        while ($row = $result->fetch_assoc()) {
            $row['calificacion_promedio'] = $this->obtenerCalificacionProductor((int)$row['id']);
            $productores[] = $row;
        }
        $stmt->close();
        return $productores;
    }

    public function obtenerProductor(int $id): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT u.id, u.nombre, u.apellido, u.cedula, u.correo, u.telefono, u.estado,
                    u.fecha_registro, u.ultimo_acceso, u.foto_perfil,
                    u.ubicacion_finca, u.datos_bancarios, u.practicas_produccion,
                    u.tipos_producto, u.nombre_negocio, u.tipo_productor, u.descripcion_negocio,
                    u.finca_provincia, u.finca_distrito, u.finca_corregimiento,
                    u.finca_direccion, u.finca_latitud, u.finca_longitud,
                    u.despacho_direccion, u.despacho_latitud, u.despacho_longitud
             FROM usuarios u
             WHERE u.id = ? AND u.id_rol = 2"
        );
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $productor = $result->fetch_assoc();
        $stmt->close();

        if ($productor === null) {
            return null;
        }

        // Campos cifrados en reposo: se descifran solo para la vista del admin.
        $productor['cedula'] = Cifrado::descifrar($productor['cedula'] ?? null);
        $productor['datos_bancarios'] = Cifrado::descifrar($productor['datos_bancarios'] ?? null);

        $productor['calificacion_promedio'] = $this->obtenerCalificacionProductor($id);
        $productor['total_productos'] = $this->contarProductosProductor($id);
        $productor['total_ventas'] = $this->contarVentasProductor($id);
        return $productor;
    }

    public function obtenerCalificacionProductor(int $idProductor): float
    {
        $stmt = $this->conn->prepare(
            "SELECT ROUND(AVG(c.calificacion), 1) AS promedio
             FROM calificacion c
             JOIN productos p ON c.id_producto = p.id
             WHERE p.id_usuario = ? AND c.tipo = 'producto'"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return (float)($row['promedio'] ?? 0);
    }

    private function contarProductosProductor(int $idProductor): int
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM productos WHERE id_usuario = ?");
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return (int)$row['total'];
    }

    private function contarVentasProductor(int $idProductor): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(DISTINCT ip.id_pedidos) AS total
             FROM info_pedidos ip
             JOIN productos p ON ip.id_productos = p.id
             WHERE p.id_usuario = ?"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return (int)$row['total'];
    }

    public function obtenerProductosPorProductor(int $idProductor): array
    {
        $stmt = $this->conn->prepare(
            "SELECT p.id, p.codigo, p.nombre, p.descripcion, p.precio, p.descuento, p.cantidad AS stock,
                    p.imagen_id, p.imagen, p.estado_aprobacion, p.motivo_rechazo,
                    p.created_at, p.updated_at,
                    p.id_categoria, p.id_producto_estandar, p.unidad_vendida, p.estado,
                    COALESCE(c.nombre, 'Sin categoría') AS categoria,
                    COALESCE(pe.nombre, '') AS estandar_nombre,
                    COALESCE(pe.imagen, '') AS estandar_imagen
             FROM productos p
             LEFT JOIN categorias c ON p.id_categoria = c.id
             LEFT JOIN productos_estandarizados pe ON pe.id = p.id_producto_estandar
             WHERE p.id_usuario = ?
             ORDER BY p.id DESC"
        );
        $stmt->bind_param('i', $idProductor);
        $stmt->execute();
        $result = $stmt->get_result();
        $productos = [];
        $ids = [];
        while ($row = $result->fetch_assoc()) {
            // Precio final en tienda = precio con el descuento del productor.
            $row['descuento'] = round((float) ($row['descuento'] ?? 0), 2);
            $row['precio_final'] = number_format(round((float) $row['precio'] * (1 - $row['descuento'] / 100), 2), 2, '.', '');
            $row['precio'] = number_format((float)$row['precio'], 2, '.', '');
            $row['imagen'] = urlImagenProducto($row);
            $row['galeria'] = [];
            $productos[] = $row;
            $ids[] = (int)$row['id'];
        }
        $stmt->close();

        if (count($ids) > 0) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->conn->prepare(
                "SELECT id, id_producto FROM imagenes_prod_productores WHERE id_producto IN ($in) AND es_principal = 0 ORDER BY orden ASC, id ASC"
            );
            $this->bindInts($stmt, $ids);
            $stmt->execute();
            $imgs = $stmt->get_result();
            $galeria = [];
            while ($g = $imgs->fetch_assoc()) {
                $galeria[(int)$g['id_producto']][] = [
                    'id' => (int)$g['id'],
                    'ruta' => urlImagenProductor((int)$g['id'])
                ];
            }
            $stmt->close();
            foreach ($productos as &$p) {
                $p['galeria'] = $galeria[(int)$p['id']] ?? [];
            }
            unset($p);
        }

        return $productos;
    }

    private function bindInts(mysqli_stmt $stmt, array $ids): void
    {
        $types = str_repeat('i', count($ids));
        $params = [$types];
        foreach ($ids as $i => &$v) {
            $params[] = &$v;
        }
        unset($v);
        call_user_func_array([$stmt, 'bind_param'], $params);
    }

    public function obtenerCategoriasParaModal(): array
    {
        $result = $this->conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
        $cats = [];
        while ($row = $result->fetch_assoc()) {
            $cats[] = $row;
        }
        return $cats;
    }

    public function obtenerEstandarizadosParaModal(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT id, id_categoria, nombre FROM productos_estandarizados WHERE estado = 'activo' ORDER BY nombre ASC"
        );
        $stmt->execute();
        $result = $stmt->get_result();
        $agrupados = [];
        while ($row = $result->fetch_assoc()) {
            $agrupados[(int)$row['id_categoria']][] = [
                'id' => (int)$row['id'],
                'nombre' => $row['nombre']
            ];
        }
        $stmt->close();
        return $agrupados;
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

        return ['status' => 'success', 'message' => 'Estado actualizado correctamente'];
    }

    public function obtenerDashboardStats(): array
    {
        $stats = [];

        require_once __DIR__ . '/../../Services/NotificacionProductoService.php';
        $notifSvc = new NotificacionProductoService($this->conn);
        $notifSvc->autoaprobarVencidos();

        $result = $this->conn->query("SELECT COUNT(*) AS total FROM productos");
        $stats['total_productos'] = (int)$result->fetch_assoc()['total'];

        // Ofertas visibles en la tienda del consumidor (mismos filtros que el catalogo).
        $stats['ofertas_activas'] = [];
        $result = $this->conn->query(
            "SELECT p.id, p.nombre, p.nom_productor, p.id_usuario, p.precio, p.descuento, p.cantidad,
                    ROUND(p.precio * (1 - p.descuento / 100), 2) AS precio_final
             FROM productos p
             LEFT JOIN categorias c ON c.id = p.id_categoria
             WHERE p.descuento > 0 AND p.estado = 1 AND p.estado_aprobacion = 'aprobado'
               AND (c.id IS NULL OR c.estado = 'activo')
             ORDER BY p.descuento DESC, p.nombre ASC"
        );
        while ($result && ($fila = $result->fetch_assoc())) {
            $stats['ofertas_activas'][] = $fila;
        }
        $stats['total_ofertas'] = count($stats['ofertas_activas']);
        $stats['descuento_promedio'] = $stats['total_ofertas']
            ? round(array_sum(array_column($stats['ofertas_activas'], 'descuento')) / $stats['total_ofertas'], 1)
            : 0;

        $result = $this->conn->query("SELECT COUNT(*) AS total FROM usuarios");
        $stats['total_usuarios'] = (int)$result->fetch_assoc()['total'];

        $result = $this->conn->query("SELECT COUNT(*) AS total FROM pedidos");
        $stats['total_pedidos'] = (int)$result->fetch_assoc()['total'];

        $result = $this->conn->query("SELECT COALESCE(SUM(total_compra), 0) AS total FROM pedidos");
        $stats['total_ingresos'] = (float)$result->fetch_assoc()['total'];

        $result = $this->conn->query("SELECT ROUND(AVG(calificacion), 1) AS promedio FROM calificacion");
        $row = $result->fetch_assoc();
        $stats['calificacion_promedio'] = $row['promedio'] ? (float)$row['promedio'] : 0;

        $result = $this->conn->query("SELECT COUNT(*) AS total FROM calificacion");
        $stats['total_comentarios'] = (int)$result->fetch_assoc()['total'];

        $pedidos = $this->conn->query(
            "SELECT p.id, p.fecha, p.total_compra, p.estado,
                    u.nombre, u.apellido, u.correo
             FROM pedidos p
             JOIN usuarios u ON p.id_consumer = u.id
             ORDER BY p.id DESC
             LIMIT 5"
        );
        $stats['pedidos_recientes'] = [];
        while ($row = $pedidos->fetch_assoc()) {
            $stats['pedidos_recientes'][] = $row;
        }

        $pendientes = $this->conn->query(
            "SELECT p.id, p.nombre, p.descripcion, p.precio, p.descuento, p.cantidad, p.unidad_vendida, p.created_at, p.id_usuario,
                    p.imagen_id, p.imagen, p.lugar_origen, p.fecha_cosecha, p.metodo_cultivo, p.lote,
                    COALESCE(c.nombre, 'Sin categoría') AS categoria,
                    u.nombre AS prod_nombre, u.apellido AS prod_apellido, COALESCE(u.nombre_negocio, '') AS prod_negocio,
                    DATEDIFF(DATE_ADD(p.created_at, INTERVAL 3 DAY), CURDATE()) AS dias_restantes
             FROM productos p
             LEFT JOIN usuarios u ON u.id = p.id_usuario
             LEFT JOIN categorias c ON c.id = p.id_categoria
             WHERE p.estado_aprobacion = 'pendiente'
             ORDER BY p.created_at ASC
             LIMIT 20"
        );
        $stats['pendientes_aprobacion'] = $pendientes ? $pendientes->fetch_all(MYSQLI_ASSOC) : [];
        foreach ($stats['pendientes_aprobacion'] as &$pendiente) {
            $pendiente['imagen'] = urlImagenProducto($pendiente);
            $pendiente['galeria'] = [];
            $stmtGal = $this->conn->prepare("SELECT id FROM imagenes_prod_productores WHERE id_producto = ? AND es_principal = 0 ORDER BY orden ASC, id ASC");
            $idPend = (int) $pendiente['id'];
            $stmtGal->bind_param('i', $idPend);
            $stmtGal->execute();
            foreach ($stmtGal->get_result()->fetch_all(MYSQLI_ASSOC) as $g) {
                $pendiente['galeria'][] = urlImagenProductor((int) $g['id']);
            }
            $stmtGal->close();
        }
        unset($pendiente);

        $countPend = $this->conn->query(
            "SELECT COUNT(*) AS total FROM productos WHERE estado_aprobacion = 'pendiente'"
        );
        $stats['total_pendientes_aprobacion'] = (int)($countPend->fetch_assoc()['total'] ?? 0);

        return $stats;
    }

    public function crearUsuario(array $data): array
    {
        $idRol = (int)($data['id_rol'] ?? 0);
        $nombre = trim($data['nombre'] ?? '');
        $apellido = trim($data['apellido'] ?? '');
        $correo = trim($data['correo'] ?? '');
        $telefono = trim($data['telefono'] ?? '');
        $password = $data['password'] ?? '';

        if ($idRol < 1 || $idRol > 4) {
            return ['status' => 'error', 'message' => 'Rol inválido'];
        }
        if ($nombre === '' || $apellido === '' || $correo === '' || $password === '') {
            return ['status' => 'error', 'message' => 'Campos obligatorios: nombre, apellido, correo, contraseña'];
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => 'Correo electrónico inválido'];
        }
        if ($idRol === 4 && !(new AuthValidator())->contrasenaValida($password)) {
            return ['status' => 'error', 'message' => 'La contraseña del administrador debe tener al menos 8 caracteres, mayúscula, minúscula, número y símbolo (!@#$%&*_-).'];
        }

        $check = $this->conn->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $check->bind_param('s', $correo);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $check->close();
            return ['status' => 'error', 'message' => 'El correo ya está registrado'];
        }
        $check->close();

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->conn->prepare(
            "INSERT INTO usuarios (id_rol, nombre, apellido, correo, contraseña, telefono, estado)
             VALUES (?, ?, ?, ?, ?, ?, 'activo')"
        );
        $stmt->bind_param('isssss', $idRol, $nombre, $apellido, $correo, $hash, $telefono);
        $stmt->execute();
        $id = $stmt->insert_id;
        $stmt->close();

        if ($id <= 0) {
            return ['status' => 'error', 'message' => 'Error al crear el usuario'];
        }

        return ['status' => 'success', 'message' => 'Usuario creado correctamente', 'id' => $id];
    }

    public function actualizarUsuario(int $id, array $data): array
    {
        $nombre = trim($data['nombre'] ?? '');
        $apellido = trim($data['apellido'] ?? '');
        $correo = trim($data['correo'] ?? '');
        $telefono = trim($data['telefono'] ?? '');
        $password = $data['password'] ?? '';

        if ($nombre === '' || $apellido === '' || $correo === '') {
            return ['status' => 'error', 'message' => 'Campos obligatorios: nombre, apellido, correo'];
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return ['status' => 'error', 'message' => 'Correo electrónico inválido'];
        }

        $check = $this->conn->prepare("SELECT id FROM usuarios WHERE correo = ? AND id != ?");
        $check->bind_param('si', $correo, $id);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $check->close();
            return ['status' => 'error', 'message' => 'El correo ya está en uso por otro usuario'];
        }
        $check->close();

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->conn->prepare(
                "UPDATE usuarios SET nombre=?, apellido=?, correo=?, telefono=?, contraseña=? WHERE id=?"
            );
            $stmt->bind_param('sssssi', $nombre, $apellido, $correo, $telefono, $hash, $id);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE usuarios SET nombre=?, apellido=?, correo=?, telefono=? WHERE id=?"
            );
            $stmt->bind_param('ssssi', $nombre, $apellido, $correo, $telefono, $id);
        }
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($afectado === 0) {
            return ['status' => 'error', 'message' => 'Usuario no encontrado o sin cambios'];
        }

        return ['status' => 'success', 'message' => 'Usuario actualizado correctamente'];
    }

    public function eliminarUsuario(int $id): array
    {
        $stmt = $this->conn->prepare("UPDATE usuarios SET estado='inactivo' WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($afectado === 0) {
            return ['status' => 'error', 'message' => 'Usuario no encontrado'];
        }

        return ['status' => 'success', 'message' => 'Usuario desactivado correctamente.'];
    }

    public function activarUsuario(int $id): array
    {
        $stmt = $this->conn->prepare("UPDATE usuarios SET estado='activo' WHERE id=?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $afectado = $stmt->affected_rows;
        $stmt->close();

        if ($afectado === 0) {
            return ['status' => 'error', 'message' => 'Usuario no encontrado'];
        }

        return ['status' => 'success', 'message' => 'Usuario activado correctamente. Ya puede acceder a la plataforma.'];
    }

    public function obtenerHistorialActividad(int $idUsuario): array
    {
        $stmt = $this->conn->prepare(
            "SELECT 'ultimo_acceso' AS tipo, u.ultimo_acceso AS fecha, 'Inicio de sesión' AS descripcion
             FROM usuarios u WHERE u.id = ?
             UNION ALL
             SELECT 'pedido' AS tipo, p.fecha AS fecha, CONCAT('Pedido #', p.id, ' - $', p.total_compra) AS descripcion
             FROM info_pedidos ip
             JOIN productos pr ON ip.id_productos = pr.id
             JOIN pedidos p ON ip.id_pedidos = p.id
             WHERE pr.id_usuario = ?
             UNION ALL
             SELECT 'producto' AS tipo, p.created_at AS fecha, CONCAT('Producto: ', p.nombre) AS descripcion
             FROM productos p WHERE p.id_usuario = ?
             ORDER BY fecha DESC
             LIMIT 20"
        );
        $stmt->bind_param('iii', $idUsuario, $idUsuario, $idUsuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $actividad = [];
        while ($row = $result->fetch_assoc()) {
            $actividad[] = $row;
        }
        $stmt->close();
        return $actividad;
    }
}
