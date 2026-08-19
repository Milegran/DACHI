<?php

require_once __DIR__ . '/../../Services/Producer/ProductorProductoService.php';
require_once __DIR__ . '/../../Services/Producer/ProductorPerfilService.php';
require_once __DIR__ . '/../../Repositories/NotificacionRepository.php';

class ProductorController
{
    private ProductorProductoService $productos;
    private ProductorPerfilService $perfil;
    private array $usuario;

    public function __construct(mysqli $conn, array $usuario)
    {
        $this->productos = new ProductorProductoService($conn);
        $this->perfil = new ProductorPerfilService($conn);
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

        if (isset($post['eliminar_producto'])) {
            $this->productos->eliminar((int) ($post['id_producto'] ?? 0), $idProductor);
            return $this->urlProductos('Producto+eliminado+correctamente');
        }

        if (isset($post['toggle_estado_producto'])) {
            $estadoNuevo = (int) ($post['nuevo_estado'] ?? 1);
            $this->productos->toggleEstado((int) ($post['id_producto'] ?? 0), $estadoNuevo, $idProductor);
            return $this->urlProductos($estadoNuevo === 1 ? 'Producto+activado+correctamente' : 'Producto+desactivado+correctamente');
        }

        if (isset($post['reenviar_aprobacion'])) {
            $this->productos->reenviarAprobacion((int) ($post['id_producto'] ?? 0), $idProductor);
            return $this->urlProductos('Producto+reenviado+para+aprobación');
        }

        if (isset($post['actualizar_descuento'])) {
            $descuento = (float) ($post['descuento'] ?? 0);
            $this->productos->actualizarDescuento((int) ($post['id_producto'] ?? 0), $descuento, $idProductor);
            return $this->urlProductos($descuento > 0 ? 'Descuento+actualizado+correctamente' : 'Descuento+eliminado+correctamente');
        }

        if (isset($post['editar_producto'])) {
            $this->productos->editar($post, $idProductor);
            return $this->urlProductos('Producto+actualizado+correctamente');
        }

        if (isset($post['crear_producto'])) {
            $resultado = $this->productos->crear($post, $files, $idProductor, $nombreCompleto);
            if ($resultado['status'] === 'success') {
                return $this->urlProductos('Producto+creado+correctamente');
            }
            return 'productor.php?accion=nuevo_producto&error=' . urlencode($resultado['message'] ?? 'Error al crear el producto');
        }

        return $this->urlProductos('');
    }

    private function responderJson(array $resultado, mysqli $conn): void
    {
        header('Content-Type: application/json');
        echo json_encode($resultado);
        $conn->close();
        exit;
    }

    private function urlProductos(string $success): string
    {
        if ($success === '') {
            return 'productor.php?accion=productos';
        }
        return 'productor.php?accion=productos&success=' . $success;
    }
}