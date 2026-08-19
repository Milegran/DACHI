<?php

class AdminReporteController implements AdminControllerInterface
{
    private AdminReporteService $service;
    private array $session;

    public function __construct(AdminReporteService $service)
    {
        $this->service = $service;
    }

    public function handle(array $get, array $post, array $session): void
    {
        $this->session = $session;
        $this->reportesDashboard();
    }

    private function reportesDashboard(): void
    {
        $resumen = $this->service->obtenerResumenGeneral();
        $usuarios_rol = $this->service->obtenerUsuariosPorRol();
        $usuarios_mes = $this->service->obtenerUsuariosPorMes(12);
        $productos_categoria = $this->service->obtenerProductosPorCategoria();
        $pedidos_estado = $this->service->obtenerPedidosPorEstado();
        $productos_estado = $this->service->obtenerProductosPorEstado();
        $ingresos_mes = $this->service->obtenerIngresosPorMes(12);
        $pedidos_dia = $this->service->obtenerPedidosPorDia(30);
        $distribucion = $this->service->obtenerDistribucionFondos();
        $top_agricultores = $this->service->obtenerTopAgricultores(10);
        $crecimiento = $this->service->obtenerCrecimientoMensual(6);
        $tendencia_calif = $this->service->obtenerTendenciaCalificaciones(12);

        $this->renderView('admin/reportes/dashboard', [
            'resumen' => $resumen,
            'usuarios_rol' => $usuarios_rol,
            'usuarios_mes' => $usuarios_mes,
            'productos_categoria' => $productos_categoria,
            'pedidos_estado' => $pedidos_estado,
            'productos_estado' => $productos_estado,
            'ingresos_mes' => $ingresos_mes,
            'pedidos_dia' => $pedidos_dia,
            'distribucion' => $distribucion,
            'top_agricultores' => $top_agricultores,
            'crecimiento' => $crecimiento,
            'tendencia_calif' => $tendencia_calif,
            'submodulo' => 'reportes'
        ]);
    }

    private function renderView(string $view, array $data): void
    {
        $data['usuarioAdmin'] = $this->session['usuario'] ?? [];
        extract($data);
        $contenido = __DIR__ . "/../../../views/{$view}.php";
        require __DIR__ . '/../../../views/admin/layout.php';
    }
}
