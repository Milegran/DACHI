<?php

class AdminProductoController implements AdminControllerInterface
{
    private AdminProductoService $service;
    private array $session;

    public function __construct(AdminProductoService $service)
    {
        $this->service = $service;
    }

    public function handle(array $get, array $post, array $session): void
    {
        $this->session = $session;
        $accion = $get['accion'] ?? ($post['accion'] ?? 'listar_productos');

        // Estado de productos del productor (aprobación) — usado por el perfil del proveedor
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar_estado_producto') {
            $this->ajaxCambiarEstadoProducto($post);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'cambiar_estado_estandar') {
            $this->ajaxCambiarEstadoEstandar($post);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'crear_producto') {
            $this->ajaxCrearEstandarizado($post, $_FILES);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'editar_producto') {
            $this->ajaxEditarEstandarizado($post, $_FILES);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'editar_producto_productor') {
            $this->ajaxEditarProductoProductor($post, $_FILES);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $accion === 'eliminar_estandarizado') {
            $this->ajaxEliminarEstandarizado($post);
            return;
        }

        $this->listarEstandarizados($get);
    }

    private function listarEstandarizados(array $get): void
    {
        $busqueda = $get['busqueda'] ?? '';
        $estado = $get['estado'] ?? '';
        $categoria = $get['categoria'] ?? '';
        $orden = $get['orden'] ?? 'id';
        $direccion = $get['direccion'] ?? 'DESC';
        $pagina = max(1, (int)($get['pagina'] ?? 1));
        $limite = 15;

        $productos = $this->service->obtenerEstandarizados($busqueda, $estado, $categoria, $orden, $direccion, $pagina, $limite);
        $total = $this->service->contarEstandarizados($busqueda, $estado, $categoria);
        $totalPaginas = max(1, (int)ceil($total / $limite));
        $stats = $this->service->obtenerEstadisticas();
        $categorias = $this->service->obtenerCategorias();
        $this->renderView('admin/productos_lista', [
            'productos' => $productos,
            'stats' => $stats,
            'categorias' => $categorias,
            'busqueda' => $busqueda,
            'filtro_estado' => $estado,
            'filtro_categoria' => $categoria,
            'orden' => $orden,
            'direccion' => $direccion,
            'pagina' => $pagina,
            'totalPaginas' => $totalPaginas,
            'total' => $total,
            'limite' => $limite,
            'submodulo' => 'productos'
        ]);
    }

    private function ajaxCambiarEstadoProducto(array $post): void
    {
        header('Content-Type: application/json');
        $id = (int)($post['id'] ?? 0);
        $estado = $post['estado'] ?? '';
        $motivo = $post['motivo'] ?? '';

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de producto inválido']);
            return;
        }

        $resultado = $this->service->cambiarEstadoProducto($id, $estado, $motivo);
        echo json_encode($resultado);
    }

    private function ajaxCambiarEstadoEstandar(array $post): void
    {
        header('Content-Type: application/json');
        $id = (int)($post['id'] ?? 0);
        $estado = $post['estado'] ?? '';

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de producto inválido']);
            return;
        }

        $resultado = $this->service->cambiarEstadoEstandarizado($id, $estado);
        echo json_encode($resultado);
    }

    private function ajaxCrearEstandarizado(array $post, array $files): void
    {
        header('Content-Type: application/json');

        $id = (int)($post['id'] ?? 0);
        $resultado = $this->service->crearEstandarizado($post);
        if (($resultado['status'] ?? '') !== 'success') {
            echo json_encode($resultado);
            return;
        }
        $id = (int)($resultado['id'] ?? $id);

        $rutaNueva = trim($post['imagen_url'] ?? '');
        if (!empty($files['imagen_archivo']) && $files['imagen_archivo']['error'] === UPLOAD_ERR_OK) {
            $archivo = $files['imagen_archivo'];
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed, true)) {
                echo json_encode(['status' => 'error', 'message' => 'Formato de imagen no válido. Permitidos: JPG, PNG, WebP, GIF']);
                return;
            }
            if ($archivo['size'] > 5 * 1024 * 1024) {
                echo json_encode(['status' => 'error', 'message' => 'La imagen no puede superar los 5 MB']);
                return;
            }
            $nombreUnico = 'est_' . $id . '_' . uniqid() . '.' . $ext;
            $destino = __DIR__ . '/../../../img/estandarizados/' . $nombreUnico;
            if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
                echo json_encode(['status' => 'error', 'message' => 'Error al subir la imagen']);
                return;
            }
            $rutaNueva = 'img/estandarizados/' . $nombreUnico;
        } elseif ($rutaNueva !== '' && !preg_match('#^https?://#i', $rutaNueva)) {
            echo json_encode(['status' => 'error', 'message' => 'El enlace debe comenzar con http(s)://']);
            return;
        }

        if ($rutaNueva !== '') {
            $this->service->actualizarImagenEstandarizado($id, $rutaNueva);
        }

        $resultado['imagen'] = $rutaNueva;
        echo json_encode($resultado);
    }

    private function ajaxEliminarEstandarizado(array $post): void
    {
        header('Content-Type: application/json');
        $id = (int)($post['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de producto inválido']);
            return;
        }

        echo json_encode($this->service->eliminarEstandarizado($id));
    }

    private function ajaxEditarEstandarizado(array $post, array $files): void
    {
        header('Content-Type: application/json');

        $rutaNueva = trim($post['imagen_url'] ?? '');

        if (!empty($files['imagen_archivo']) && $files['imagen_archivo']['error'] === UPLOAD_ERR_OK) {
            $archivo = $files['imagen_archivo'];
            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($ext, $allowed, true)) {
                echo json_encode(['status' => 'error', 'message' => 'Formato de imagen no válido. Permitidos: JPG, PNG, WebP, GIF']);
                return;
            }
            if ($archivo['size'] > 5 * 1024 * 1024) {
                echo json_encode(['status' => 'error', 'message' => 'La imagen no puede superar los 5 MB']);
                return;
            }
            $idProducto = (int)($post['id'] ?? 0);
            $nombreUnico = 'est_' . $idProducto . '_' . uniqid() . '.' . $ext;
            $destino = __DIR__ . '/../../../img/estandarizados/' . $nombreUnico;
            if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
                echo json_encode(['status' => 'error', 'message' => 'Error al subir la imagen']);
                return;
            }
            $rutaNueva = 'img/estandarizados/' . $nombreUnico;
        } elseif ($rutaNueva !== '' && !preg_match('#^https?://#i', $rutaNueva)) {
            echo json_encode(['status' => 'error', 'message' => 'El enlace debe comenzar con http(s)://']);
            return;
        }

        $post['imagen_nueva'] = $rutaNueva;
        $post['quitar_imagen'] = ($post['quitar_imagen'] ?? '') === '1' ? '1' : '0';
        $resultado = $this->service->actualizarEstandarizado($post);
        echo json_encode($resultado);
    }

    private function subirImagenProducto(array $archivo, int $idProducto, string $prefijo): array
    {
        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true)) {
            return ['error' => 'Formato de imagen no válido. Permitidos: JPG, PNG, WebP, GIF'];
        }
        if ($archivo['size'] > 5 * 1024 * 1024) {
            return ['error' => 'La imagen no puede superar los 5 MB'];
        }
        $bytes = @file_get_contents($archivo['tmp_name']);
        if ($bytes === false) {
            return ['error' => 'Error al leer la imagen'];
        }
        $mime = mime_content_type($archivo['tmp_name']) ?: 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext);
        return [
            'bytes'  => $bytes,
            'mime'   => $mime,
            'nombre' => $archivo['name'],
            'tamano' => strlen($bytes),
        ];
    }

    private function ajaxEditarProductoProductor(array $post, array $files): void
    {
        header('Content-Type: application/json');
        $idProducto = (int)($post['id'] ?? 0);
        if ($idProducto <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de producto inválido']);
            return;
        }

        // Imagen principal: archivo nuevo > URL > mantener
        $imagenNuevaBlob = null;
        $hayArchivo = !empty($files['imagen_archivo']) && $files['imagen_archivo']['error'] === UPLOAD_ERR_OK;
        if ($hayArchivo) {
            $res = $this->subirImagenProducto($files['imagen_archivo'], $idProducto, 'prod');
            if (isset($res['error'])) {
                echo json_encode(['status' => 'error', 'message' => $res['error']]);
                return;
            }
            $imagenNuevaBlob = $res;
        } elseif (!empty($post['imagen_url'])) {
            $rutaUrl = trim($post['imagen_url']);
            if (!preg_match('#^https?://#i', $rutaUrl)) {
                echo json_encode(['status' => 'error', 'message' => 'El enlace debe comenzar con http(s)://']);
                return;
            }
            // URL externa: guardar como string en imagen (sin BLOB)
            $post['imagen_nueva'] = $rutaUrl;
        }

        $post['quitar_imagen'] = ($post['quitar_imagen'] ?? '') === '1' ? '1' : '0';

        // Galería: eliminar fotos existentes
        $eliminar = $post['galeria_eliminar'] ?? [];
        if (!is_array($eliminar)) {
            $eliminar = $eliminar !== '' ? [$eliminar] : [];
        }
        $eliminarIds = array_filter(array_map('intval', $eliminar), fn ($i) => $i > 0);

        // Galería: subir fotos nuevas como BLOB
        $galeriaNuevas = [];
        if (!empty($files['galeria_nuevas']['name'][0] ?? '')) {
            $galArchivos = $files['galeria_nuevas'];
            $total = count($galArchivos['name']);
            if ($total > 5) {
                echo json_encode(['status' => 'error', 'message' => 'Máximo 5 imágenes por producto']);
                return;
            }
            for ($i = 0; $i < $total; $i++) {
                if (($galArchivos['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                if (($galArchivos['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    echo json_encode(['status' => 'error', 'message' => 'No se pudo subir una de las fotos']);
                    return;
                }
                $res = $this->subirImagenProducto([
                    'name' => $galArchivos['name'][$i],
                    'tmp_name' => $galArchivos['tmp_name'][$i],
                    'size' => $galArchivos['size'][$i],
                    'error' => $galArchivos['error'][$i]
                ], $idProducto, 'gal');
                if (isset($res['error'])) {
                    echo json_encode(['status' => 'error', 'message' => $res['error']]);
                    return;
                }
                $galeriaNuevas[] = $res;
            }
        }

        $resultado = $this->service->actualizarProductoProductor($post, $imagenNuevaBlob);
        if ($resultado['status'] === 'error') {
            echo json_encode($resultado);
            return;
        }

        if (count($eliminarIds) > 0) {
            $this->service->eliminarImagenesGaleria($idProducto, $eliminarIds);
        }
        if (count($galeriaNuevas) > 0) {
            $idUsuario = (int)($post['id_usuario'] ?? 0);
            $this->service->guardarGaleria($idProducto, $galeriaNuevas, $idUsuario);
        }

        echo json_encode($resultado);
    }

    private function renderView(string $view, array $data): void
    {
        $data['usuarioAdmin'] = $this->session['usuario'] ?? [];
        extract($data);
        $contenido = __DIR__ . "/../../../views/{$view}.php";
        require __DIR__ . '/../../../views/admin/layout.php';
    }
}