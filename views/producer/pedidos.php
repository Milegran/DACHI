<?php
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/productor_panel_data.php';

if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    header('Location: ../../index.php');
    exit;
}

$usuarioActual = $_SESSION['usuario'];
$rolSesion = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
if (!in_array($rolSesion, ['productor', 'administrador', 'admin'], true)) {
    header('Location: ../../panel.php');
    exit;
}

$contexto = obtenerContextoProductor($conn, $usuarioActual);
$pedidosData = obtenerPedidosProductor($conn, $usuarioActual);
$conn->close();

$estadosLabel = [
    0 => 'Nuevo',
    1 => 'En Preparación',
    2 => 'Enviado',
    3 => 'Completado',
    4 => 'Cancelado',
];

$estadosClase = [
    0 => 'estado-pendiente',
    1 => 'estado-pendiente',
    2 => 'estado-aprobado',
    3 => 'estado-aprobado',
    4 => 'estado-rechazado',
];

$totalPedidos = count($pedidosData['pedidos']);

$pageTitle = 'Gestión de Pedidos';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<div class="flex items-end justify-between mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Gestión de Pedidos</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Pedidos de <?= htmlspecialchars(($contexto['usuario']['nombre'] ?? 'Productor') . ' ' . ($contexto['usuario']['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #11663C;">
        <div class="w-10 h-10 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-4">
            <span class="material-symbols-outlined font-bold">shopping_basket</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pedidos Hoy</p>
        <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= (int) $pedidosData['pedidosHoy'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #5f2f00;">
        <div class="w-10 h-10 rounded-2xl bg-orange-50 flex items-center justify-center text-orange-700 mb-4">
            <span class="material-symbols-outlined font-bold">pending_actions</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pendientes</p>
        <h2 class="font-headline-md text-headline-md font-bold text-tertiary mt-1"><?= (int) $pedidosData['pendientes'] ?></h2>
        <p class="text-label-sm text-secondary mt-1">Requieren atención</p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #2e7d32;">
        <div class="w-10 h-10 rounded-2xl bg-green-50 flex items-center justify-center text-green-700 mb-4">
            <span class="material-symbols-outlined font-bold">payments</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Ingresos Mes</p>
        <h2 class="font-headline-md text-headline-md font-bold text-green-700 mt-1">$<?= number_format($pedidosData['ingresosMes'], 2, ',', '.') ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #ba1a1a;">
        <div class="w-10 h-10 rounded-2xl bg-error-container flex items-center justify-center text-error mb-4">
            <span class="material-symbols-outlined font-bold">warning</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Incidencias</p>
        <h2 class="font-headline-md text-headline-md font-bold text-error mt-1"><?= (int) $pedidosData['incidencias'] ?></h2>
    </div>
</div>

<div class="bg-surface-lowest botanical-shadow rounded-2xl overflow-hidden border border-outline-muted">
    <div class="overflow-x-auto">
        <table class="w-full text-left">
            <thead class="bg-surface-container-low/50">
                <tr>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">ID Pedido</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Fecha</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Cliente</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Productos</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Entrega</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-right">Total</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Estado</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-muted">
                <?php if (empty($pedidosData['pedidos'])): ?>
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <span class="material-symbols-outlined text-[64px] text-outline/40">shopping_bag</span>
                            <p class="text-lg font-semibold text-muted mt-4">No hay pedidos registrados</p>
                            <p class="text-sm text-muted/60 mt-1">Cuando los clientes compren tus productos, sus pedidos aparecerán aquí.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pedidosData['pedidos'] as $pedido): ?>
                        <?php
                        $estado = (int) ($pedido['estado'] ?? 0);
                        $label = $estadosLabel[$estado] ?? 'Desconocido';
                        $clase = $estadosClase[$estado] ?? 'estado-inactivo';
                        $iniciales = strtoupper(substr($pedido['comprador_nombre'] ?? '', 0, 1) . substr($pedido['comprador_apellido'] ?? '', 0, 1));
                        $listaProductos = [];
                        foreach ($pedido['productos'] as $prod) {
                            $listaProductos[] = htmlspecialchars($prod['producto_nombre'], ENT_QUOTES, 'UTF-8') . ' (' . $prod['cantidad'] . ')';
                        }
                        $productosTexto = implode(', ', $listaProductos);
                        if (strlen($productosTexto) > 80) {
                            $productosTexto = mb_substr($productosTexto, 0, 80, 'UTF-8') . '...';
                        }
                        ?>
                        <?php
                        $fechaLimite = $pedido['fecha_limite_entrega'] ?? null;
                        $entregaBadge = null;
                        if ($fechaLimite === null || $fechaLimite === '') {
                            $entregaBadge = '<span class="text-secondary text-body-sm">—</span>';
                        } else {
                            $diasEntrega = (int) ((strtotime($fechaLimite) - strtotime(date('Y-m-d'))) / 86400);
                            if ($diasEntrega < 0) {
                                $entregaBadge = '<span class="estado-badge estado-rechazado">Atrasado ' . abs($diasEntrega) . ' día' . (abs($diasEntrega) !== 1 ? 's' : '') . '</span>';
                            } elseif ($diasEntrega === 0) {
                                $entregaBadge = '<span class="estado-badge estado-pendiente">Vence hoy</span>';
                            } elseif ($diasEntrega <= 3) {
                                $entregaBadge = '<span class="estado-badge estado-pendiente">Vence en ' . $diasEntrega . ' día' . ($diasEntrega !== 1 ? 's' : '') . '</span>';
                            } else {
                                $entregaBadge = '<span class="estado-badge estado-aprobado">' . htmlspecialchars(date('d M Y', strtotime($fechaLimite)), ENT_QUOTES, 'UTF-8') . '</span>';
                            }
                        }
                        ?>
                        <tr class="hover:bg-surface transition-colors">
                            <td class="px-6 py-stack-md font-label-bold text-label-bold text-primary">#<?= (int) $pedido['id'] ?></td>
                            <td class="px-6 py-stack-md text-body-sm text-on-surface"><?= htmlspecialchars(date('d M Y, H:i', strtotime($pedido['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-6 py-stack-md">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-success-badge-bg flex items-center justify-center text-primary font-bold text-label-sm flex-none"><?= $iniciales ?></div>
                                    <p class="font-label-bold text-label-bold text-on-surface"><?= htmlspecialchars(($pedido['comprador_nombre'] ?? '') . ' ' . ($pedido['comprador_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                </div>
                            </td>
                            <td class="px-6 py-stack-md text-body-sm text-on-surface"><?= $productosTexto ?></td>
                            <td class="px-6 py-stack-md"><?= $entregaBadge ?></td>
                            <td class="px-6 py-stack-md text-right font-label-bold text-label-bold text-on-surface">$<?= number_format($pedido['total_compra'], 2, ',', '.') ?></td>
                            <td class="px-6 py-stack-md">
                                <span class="estado-badge <?= $clase ?>"><?= $label ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="p-6 flex items-center justify-between border-t border-outline-muted bg-surface-container-low/30">
        <p class="text-body-sm text-secondary">Mostrando <?= $totalPedidos ?> pedido<?= $totalPedidos !== 1 ? 's' : '' ?></p>
    </div>
</div>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>