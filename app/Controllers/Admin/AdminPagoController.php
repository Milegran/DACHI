<?php

class AdminPagoController implements AdminControllerInterface
{
    private AdminPagoService $service;
    private array $session;

    public function __construct(AdminPagoService $service)
    {
        $this->service = $service;
    }

    public function handle(array $get, array $post, array $session): void
    {
        $this->session = $session;
        $accion = $get['accion'] ?? ($post['accion'] ?? 'pagos_dashboard');

        if ($accion === 'pagos_reportes') {
            $this->pagosReportes($get['tipo'] ?? 'mensual');
            return;
        }
        if ($accion === 'pagos_ajax') {
            $this->responderJson($post);
            return;
        }

        $this->pagosDashboard();
    }

    private function pagosDashboard(): void
    {
        $resumen = $this->service->obtenerResumenFinanciero();
        $pagos = $this->service->obtenerPagos();
        $transferencias = $this->service->obtenerTransferenciasProductor();
        $pagosLogistica = $this->service->obtenerPagosLogistica();
        $distribucion = $this->service->obtenerDistribucionFondos();
        $pagosVsPendientes = $this->service->obtenerPagosVsPendientes();
        $metodosPago = $this->service->obtenerMetodosPago();
        $productores = $this->service->obtenerProductores();
        $reportes = $this->service->obtenerReportes('mensual');
        $metodosData = $this->service->obtenerPagosPorMetodo();
        $tendencia = $this->service->obtenerTotalesPorDiaUltimoMes();
        $historial = $this->service->obtenerHistorialCompleto();

        $this->renderView('admin/pagos/dashboard', [
            'resumen' => $resumen,
            'pagos' => $pagos,
            'transferencias' => $transferencias,
            'pagos_logistica' => $pagosLogistica,
            'distribucion' => $distribucion,
            'pagos_vs_pendientes' => $pagosVsPendientes,
            'metodos_pago' => $metodosPago,
            'productores' => $productores,
            'reportes' => $reportes,
            'metodos_data' => $metodosData,
            'tendencia' => $tendencia,
            'historial' => $historial,
            'submodulo' => 'pagos'
        ]);
    }

    private function pagosReportes(string $tipo): void
    {
        $reportes = $this->service->obtenerReportes($tipo);
        $resumen = $this->service->obtenerResumenFinanciero();
        $historial = $this->service->obtenerHistorialCompleto();

        $this->renderView('admin/pagos/dashboard', [
            'resumen' => $resumen,
            'pagos' => $this->service->obtenerPagos(),
            'transferencias' => $this->service->obtenerTransferenciasProductor(),
            'pagos_logistica' => $this->service->obtenerPagosLogistica(),
            'distribucion' => $this->service->obtenerDistribucionFondos(),
            'pagos_vs_pendientes' => $this->service->obtenerPagosVsPendientes(),
            'metodos_pago' => $this->service->obtenerMetodosPago(),
            'productores' => $this->service->obtenerProductores(),
            'reportes' => $reportes,
            'metodos_data' => $this->service->obtenerPagosPorMetodo(),
            'tendencia' => $this->service->obtenerTotalesPorDiaUltimoMes(),
            'historial' => $historial,
            'tipo_reporte' => $tipo,
            'submodulo' => 'pagos'
        ]);
    }

    private function responderJson(array $post): void
    {
        header('Content-Type: application/json');
        $accion = $post['ajax_accion'] ?? '';

        if ($accion === 'filtrar_pagos') {
            echo json_encode($this->service->obtenerPagos($post));
            return;
        }
        if ($accion === 'filtrar_transferencias') {
            echo json_encode($this->service->obtenerTransferenciasProductor($post));
            return;
        }
        if ($accion === 'filtrar_pagos_logistica') {
            echo json_encode($this->service->obtenerPagosLogistica($post));
            return;
        }
        if ($accion === 'reportes') {
            echo json_encode($this->service->obtenerReportes($post['tipo'] ?? 'mensual'));
            return;
        }
        echo json_encode(['error' => 'Acción no válida']);
    }

    private function renderView(string $view, array $data): void
    {
        $data['usuarioAdmin'] = $this->session['usuario'] ?? [];
        extract($data);
        $contenido = __DIR__ . "/../../../views/{$view}.php";
        require __DIR__ . '/../../../views/admin/layout.php';
    }
}
