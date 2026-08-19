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
$pagosData = obtenerPagosProductor($conn, $usuarioActual);
$conn->close();

$totalPagos = count($pagosData['pagos']);

$pageTitle = 'Pagos y Comisiones';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<div class="flex items-end justify-between mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Finanzas</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Pagos y Comisiones</h2>
        <p class="text-body-sm text-secondary mt-1">Consulta los pagos de tus pedidos, tus transferencias y las comisiones generadas por <?= htmlspecialchars(($contexto['usuario']['nombre'] ?? 'Productor') . ' ' . ($contexto['usuario']['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>.</p>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #2e7d32;">
        <div class="w-10 h-10 rounded-2xl bg-green-50 flex items-center justify-center text-green-700 mb-4">
            <span class="material-symbols-outlined font-bold">payments</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Transferido</p>
        <h2 class="font-headline-md text-headline-md font-bold text-green-700 mt-1">$<?= number_format($pagosData['totalTransferido'], 2, ',', '.') ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #5f2f00;">
        <div class="w-10 h-10 rounded-2xl bg-orange-50 flex items-center justify-center text-orange-700 mb-4">
            <span class="material-symbols-outlined font-bold">schedule</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pendiente</p>
        <h2 class="font-headline-md text-headline-md font-bold text-tertiary mt-1">$<?= number_format($pagosData['totalPendiente'], 2, ',', '.') ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #7a8893;">
        <div class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-muted mb-4">
            <span class="material-symbols-outlined font-bold">percent</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Comisiones</p>
        <h2 class="font-headline-md text-headline-md font-bold text-muted mt-1">$<?= number_format($pagosData['totalComisiones'], 2, ',', '.') ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #11663C;">
        <div class="w-10 h-10 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-4">
            <span class="material-symbols-outlined font-bold">receipt_long</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pagos registrados</p>
        <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= $totalPagos ?></h2>
    </div>
</div>

<div class="space-y-stack-lg">
    <section class="bg-surface-lowest rounded-[24px] botanical-shadow overflow-hidden border border-outline-muted">
        <div class="p-6 border-b border-outline-muted flex items-center justify-between">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-on-surface">Pagos de tus pedidos</h3>
                <p class="text-label-sm text-secondary mt-1">Movimientos recibidos en DACHI por ventas que incluyen tus productos.</p>
            </div>
        </div>
        <?php if (empty($pagosData['pagos'])): ?>
            <div class="p-12 text-center">
                <span class="material-symbols-outlined text-[64px] text-outline/40">payments</span>
                <h2 class="text-lg font-semibold text-muted mt-4">Aún no hay pagos</h2>
                <p class="text-sm text-muted/60 mt-1">Cuando se generen pagos por tus productos, aparecerán aquí.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-low/50">
                        <tr>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Pedido</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Consumidor</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Método</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-right">Productos</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-right">Comisión</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-right">Total</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Estado</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-muted">
                        <?php foreach ($pagosData['pagos'] as $pago): ?>
                            <?php
                            $estadoPago = strtolower(trim((string)($pago['estado'] ?? 'recibido')));
                            $clasePago = $estadoPago === 'reembolsado' ? 'estado-rechazado' : 'estado-aprobado';
                            ?>
                            <tr class="hover:bg-surface transition-colors">
                                <td class="px-6 py-stack-md font-label-bold text-label-bold text-primary">#<?= (int) $pago['id_pedido'] ?></td>
                                <td class="px-6 py-stack-md text-body-sm text-on-surface"><?= htmlspecialchars($pago['consumidor'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-6 py-stack-md text-body-sm text-secondary"><?= htmlspecialchars($pago['metodo_pago_nombre'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-6 py-stack-md text-right font-label-bold text-label-bold text-on-surface">$<?= number_format((float) $pago['monto_productos'], 2, ',', '.') ?></td>
                                <td class="px-6 py-stack-md text-right text-body-sm text-secondary">$<?= number_format((float) $pago['monto_comision'], 2, ',', '.') ?><span class="block text-label-sm text-outline">(<?= number_format((float) $pago['porcentaje_comision'], 1, ',', '.') ?>%)</span></td>
                                <td class="px-6 py-stack-md text-right font-label-bold text-label-bold text-primary">$<?= number_format((float) $pago['total_pagado'], 2, ',', '.') ?></td>
                                <td class="px-6 py-stack-md">
                                    <span class="estado-badge <?= $clasePago ?>"><?= $estadoPago === 'reembolsado' ? 'Reembolsado' : 'Recibido' ?></span>
                                </td>
                                <td class="px-6 py-stack-md text-body-sm text-secondary"><?= htmlspecialchars(date('d/m/Y', strtotime($pago['fecha_pago'])), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="bg-surface-lowest rounded-[24px] botanical-shadow overflow-hidden border border-outline-muted">
        <div class="p-6 border-b border-outline-muted">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Transferencias a tu cuenta</h3>
            <p class="text-label-sm text-secondary mt-1">Pagos que DACHI te ha transferido o tiene pendiente por transferir.</p>
        </div>
        <?php if (empty($pagosData['transferencias'])): ?>
            <div class="p-12 text-center">
                <span class="material-symbols-outlined text-[64px] text-outline/40">account_balance_wallet</span>
                <h2 class="text-lg font-semibold text-muted mt-4">Sin transferencias</h2>
                <p class="text-sm text-muted/60 mt-1">Las transferencias a tu cuenta aparecerán aquí.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-low/50">
                        <tr>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Pedido</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-right">Monto</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Estado</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-muted">
                        <?php foreach ($pagosData['transferencias'] as $trans): ?>
                            <?php
                            $estadoTrans = strtolower(trim((string)($trans['estado'] ?? 'pendiente')));
                            $claseTrans = $estadoTrans === 'transferido' ? 'estado-aprobado' : 'estado-pendiente';
                            ?>
                            <tr class="hover:bg-surface transition-colors">
                                <td class="px-6 py-stack-md font-label-bold text-label-bold text-primary">#<?= (int) $trans['id_pedido'] ?></td>
                                <td class="px-6 py-stack-md text-right font-label-bold text-label-bold text-on-surface">$<?= number_format((float) $trans['monto'], 2, ',', '.') ?></td>
                                <td class="px-6 py-stack-md">
                                    <span class="estado-badge <?= $claseTrans ?>"><?= $estadoTrans === 'transferido' ? 'Transferido' : 'Pendiente' ?></span>
                                </td>
                                <td class="px-6 py-stack-md text-body-sm text-secondary"><?= htmlspecialchars(date('d/m/Y', strtotime($trans['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="bg-surface-lowest rounded-[24px] botanical-shadow overflow-hidden border border-outline-muted">
        <div class="p-6 border-b border-outline-muted">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Comisiones</h3>
            <p class="text-label-sm text-secondary mt-1">Comisiones de la plataforma aplicadas a pedidos con tus productos.</p>
        </div>
        <?php if (empty($pagosData['comisiones'])): ?>
            <div class="p-12 text-center">
                <span class="material-symbols-outlined text-[64px] text-outline/40">percent</span>
                <h2 class="text-lg font-semibold text-muted mt-4">Sin comisiones</h2>
                <p class="text-sm text-muted/60 mt-1">Las comisiones generadas aparecerán aquí.</p>
            </div>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-surface-container-low/50">
                        <tr>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Pedido</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-right">Monto</th>
                            <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-muted">
                        <?php foreach ($pagosData['comisiones'] as $com): ?>
                            <tr class="hover:bg-surface transition-colors">
                                <td class="px-6 py-stack-md font-label-bold text-label-bold text-primary">#<?= (int) $com['id_pedido'] ?></td>
                                <td class="px-6 py-stack-md text-right font-label-bold text-label-bold text-on-surface">$<?= number_format((float) $com['monto'], 2, ',', '.') ?></td>
                                <td class="px-6 py-stack-md text-body-sm text-secondary"><?= htmlspecialchars(date('d/m/Y', strtotime($com['fecha'])), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>