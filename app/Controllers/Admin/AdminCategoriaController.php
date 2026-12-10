<?php

class AdminCategoriaController implements AdminControllerInterface
{
    private AdminCategoriaService $service;
    private array $session;

    public function __construct(AdminCategoriaService $service)
    {
        $this->service = $service;
    }

    public function handle(array $get, array $post, array $session): void
    {
        $this->session = $session;
        $accion = $get['accion'] ?? ($post['accion'] ?? 'listar_categorias');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if ($accion === 'crear_categoria') {
                $this->ajaxCrearCategoria($post);
                return;
            }
            if ($accion === 'editar_categoria') {
                $this->ajaxEditarCategoria($post);
                return;
            }
            if ($accion === 'cambiar_estado_categoria') {
                $this->ajaxCambiarEstadoCategoria($post);
                return;
            }
            if ($accion === 'eliminar_categoria') {
                $this->ajaxEliminarCategoria($post);
                return;
            }
        }

        $this->listarCategorias($get);
    }

    private function listarCategorias(array $get): void
    {
        $busqueda = $get['busqueda'] ?? '';
        $orden = $get['orden'] ?? 'id';
        $direccion = $get['direccion'] ?? 'DESC';
        $estado = $get['estado'] ?? '';
        $pagina = max(1, (int)($get['pagina'] ?? 1));
        $limite = 15;

        $categorias = $this->service->obtenerCategorias($busqueda, $orden, $direccion, $pagina, $limite, $estado);
        $total = $this->service->contarCategorias($busqueda, $estado);
        $totalPaginas = max(1, (int)ceil($total / $limite));
        $stats = $this->service->obtenerEstadisticas();

        $this->renderView('admin/categorias_lista', [
            'categorias' => $categorias,
            'stats' => $stats,
            'busqueda' => $busqueda,
            'estado' => $estado,
            'orden' => $orden,
            'direccion' => $direccion,
            'pagina' => $pagina,
            'totalPaginas' => $totalPaginas,
            'total' => $total,
            'limite' => $limite,
            'submodulo' => 'categorias'
        ]);
    }

    private function ajaxCrearCategoria(array $post): void
    {
        header('Content-Type: application/json');
        $error = $this->validarImagenSubida();
        if ($error !== null) {
            echo json_encode(['status' => 'error', 'message' => $error]);
            return;
        }
        $resultado = $this->service->crearCategoria($post);
        if (($resultado['status'] ?? '') === 'success') {
            $resultado = $this->guardarImagenSubida((int) $resultado['id'], $resultado);
        }
        echo json_encode($resultado);
    }

    private function ajaxEditarCategoria(array $post): void
    {
        header('Content-Type: application/json');
        $error = $this->validarImagenSubida();
        if ($error !== null) {
            echo json_encode(['status' => 'error', 'message' => $error]);
            return;
        }
        $resultado = $this->service->actualizarCategoria($post);
        if (($resultado['status'] ?? '') === 'success') {
            $resultado = $this->guardarImagenSubida((int) ($post['id'] ?? 0), $resultado);
        }
        echo json_encode($resultado);
    }

    /**
     * Imagen de categoria: solo JPG, PNG o WebP de hasta 2 MB, comprobando
     * el contenido real (finfo) y no solo la extension. No se aceptan SVG
     * subidos para evitar scripts incrustados.
     */
    private function validarImagenSubida(): ?string
    {
        $archivo = $_FILES['imagen_archivo'] ?? null;
        if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            return 'No se pudo recibir la imagen';
        }
        if ($archivo['size'] > 2 * 1024 * 1024) {
            return 'La imagen no puede superar los 2 MB';
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            return 'Formato no válido. Usa JPG, PNG o WebP';
        }
        return null;
    }

    private function guardarImagenSubida(int $id, array $resultado): array
    {
        $archivo = $_FILES['imagen_archivo'] ?? null;
        if ($id <= 0 || !$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $resultado;
        }
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][(new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name'])] ?? 'jpg';
        $nombre = 'cat_' . $id . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $destino = __DIR__ . '/../../../img/categorias/' . $nombre;
        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            return ['status' => 'error', 'message' => 'Se guardaron los datos, pero no la imagen'];
        }
        $this->service->actualizarImagenCategoria($id, 'img/categorias/' . $nombre);
        $resultado['imagen'] = 'img/categorias/' . $nombre;
        return $resultado;
    }

    private function ajaxCambiarEstadoCategoria(array $post): void
    {
        header('Content-Type: application/json');
        $id = (int)($post['id'] ?? 0);
        $estado = $post['estado'] ?? '';
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de categoría inválido']);
            return;
        }
        $resultado = $this->service->cambiarEstadoCategoria($id, $estado);
        echo json_encode($resultado);
    }

    private function ajaxEliminarCategoria(array $post): void
    {
        header('Content-Type: application/json');
        $id = (int)($post['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de categoría inválido']);
            return;
        }
        $resultado = $this->service->eliminarCategoria($id);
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
