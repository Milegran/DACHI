<?php

require_once __DIR__ . '/../Facades/SistemaDachiFacade.php';

/**
 * Controlador MVC - Catalogo.
 *
 * Coordina las solicitudes de busqueda/detalle y la carga inicial. La vista
 * catalogo.php solo se encarga de renderizar HTML y consumir estas respuestas.
 */
class CatalogoController
{
    public function __construct(private SistemaDachiFacade $system)
    {
    }

    public function handle(array $request): array
    {
        $accion = $request['accion'] ?? '';

        if ($accion === 'buscar') {
            $termino = Validador::busqueda($request['busqueda'] ?? '');
            if ($termino === null) {
                return ['status' => 'error', 'message' => 'Busqueda invalida: usa letras, numeros y espacios (maximo 60).'];
            }
            return $this->system->listarProductos($termino);
        }

        if ($accion === 'detalle') {
            $id = Validador::entero($request['id'] ?? null);
            if ($id === null) {
                return ['status' => 'error', 'message' => 'Producto invalido'];
            }
            return $this->system->obtenerProducto($id);
        }

        return ['status' => 'error', 'message' => 'Accion invalida'];
    }

    public function initialCatalog(): array
    {
        return $this->system->listarProductos('');
    }
}
