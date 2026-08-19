<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Finanzas</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Pagos y Comisiones</h2>
        <p class="text-body-sm text-secondary mt-1 max-w-2xl">Control financiero completo de pagos, comisiones y distribución del marketplace DACHI.</p>
    </div>
    <div class="flex items-center gap-2 flex-none">
        <span class="text-xs text-secondary bg-surface-container-low px-3 py-1.5 rounded-full">B/.1.00 = USD 1.00</span>
        <select class="text-xs bg-surface-container-low border-0 rounded-full px-3 py-1.5 outline-none font-semibold" id="reporteTipo" onchange="cambiarTipoReporte(this.value)">
            <option value="mensual" <?= ($tipo_reporte ?? 'mensual') === 'mensual' ? 'selected' : '' ?>>Mensual</option>
            <option value="semanal" <?= ($tipo_reporte ?? '') === 'semanal' ? 'selected' : '' ?>>Semanal</option>
            <option value="diario" <?= ($tipo_reporte ?? '') === 'diario' ? 'selected' : '' ?>>Diario</option>
        </select>
    </div>
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-primary">
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Ventas Hoy</p>
        <p class="font-headline-md text-headline-md font-bold text-primary mt-1">B/.<?= number_format($resumen['ventas_hoy'], 2) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-primary-fixed-dim">
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Ventas del Mes</p>
        <p class="font-headline-md text-headline-md font-bold text-primary mt-1">B/.<?= number_format($resumen['ventas_mes'], 2) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-blue-600">
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Total Procesado</p>
        <p class="font-headline-md text-headline-md font-bold text-blue-700 mt-1">B/.<?= number_format($resumen['total_procesado'], 2) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-purple-500">
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Comisión Generada</p>
        <p class="font-headline-md text-headline-md font-bold text-purple-700 mt-1">B/.<?= number_format($resumen['comision_generada'], 2) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-amber-500">
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pend. Productores</p>
        <p class="font-headline-md text-headline-md font-bold text-amber-600 mt-1">B/.<?= number_format($resumen['pendiente_productores'], 2) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-amber-500">
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pend. Logística</p>
        <p class="font-headline-md text-headline-md font-bold text-amber-600 mt-1">B/.<?= number_format($resumen['pendiente_logistica'], 2) ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-headline-sm text-headline-sm text-primary">Ingresos</h3>
            <span class="text-xs text-secondary">30 días</span>
        </div>
        <div class="relative" style="max-height:260px">
            <canvas id="ingresosBarChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Distribución de Fondos</h3>
        <div class="relative" style="max-height:260px">
            <canvas id="distribucionDonutChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Pagos vs Pendientes</h3>
        <div class="relative" style="max-height:240px">
            <canvas id="pagosVsPendientesChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Métodos de Pago</h3>
        <div class="relative" style="max-height:240px">
            <canvas id="metodosDonutChart"></canvas>
        </div>
    </div>
</div>

<div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted mb-stack-lg overflow-hidden">
    <div class="px-6 py-5 border-b border-outline-muted flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-primary">payments</span>
            <h3 class="font-headline-sm text-headline-sm text-primary">Pagos Recibidos</h3>
            <span class="bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full"><?= count($pagos) ?> registros</span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <select class="text-xs bg-surface-container-low border-0 rounded-full px-3 py-1.5 outline-none font-semibold" id="filtroEstadoPago" onchange="filtrarPagos()">
                <option value="">Todos</option>
                <option value="recibido">Recibido</option>
                <option value="pendiente">Pendiente</option>
                <option value="reembolsado">Reembolsado</option>
            </select>
            <select class="text-xs bg-surface-container-low border-0 rounded-full px-3 py-1.5 outline-none font-semibold" id="filtroMetodoPago" onchange="filtrarPagos()">
                <option value="">Todos los métodos</option>
                <?php foreach ($metodos_pago as $m): ?>
                    <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <select class="text-xs bg-surface-container-low border-0 rounded-full px-3 py-1.5 outline-none font-semibold" id="filtroProductorPago" onchange="filtrarPagos()">
                <option value="">Todos los productores</option>
                <?php foreach ($productores as $p): ?>
                    <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nombre'] . ' ' . $p['apellido'], ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-surface-container-low/50">
                <tr>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Pedido</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Consumidor</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Productos</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Logística</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Comisión</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Total</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Método</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Estado</th>
                    <th class="px-6 py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Fecha</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-muted" id="tablaPagosBody">
                <?php if (count($pagos) === 0): ?>
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center text-secondary font-body-md">
                            <span class="material-symbols-outlined text-[48px] opacity-30 block mb-2">payments</span>
                            No hay pagos registrados
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pagos as $p): ?>
                        <tr class="table-row-hover">
                            <td class="px-6 py-4 font-semibold text-on-surface">#<?= (int)$p['id_pedido'] ?></td>
                            <td class="px-6 py-4 text-on-surface"><?= htmlspecialchars($p['consumidor'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-6 py-4 text-secondary">B/.<?= number_format((float)$p['monto_productos'], 2) ?></td>
                            <td class="px-6 py-4 text-secondary">B/.<?= number_format((float)$p['costo_logistica'], 2) ?></td>
                            <td class="px-6 py-4 text-secondary">B/.<?= number_format((float)$p['monto_comision'], 2) ?> (<?= (float)$p['porcentaje_comision'] ?>%)</td>
                            <td class="px-6 py-4 font-semibold text-primary">B/.<?= number_format((float)$p['total_pagado'], 2) ?></td>
                            <td class="px-6 py-4 text-secondary text-sm"><?= htmlspecialchars($p['metodo_pago_nombre'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-6 py-4">
                                <span class="estado-badge <?= $p['estado'] === 'recibido' ? 'estado-aprobado' : ($p['estado'] === 'reembolsado' ? 'estado-rechazado' : 'estado-pendiente') ?>">
                                    <?= htmlspecialchars($p['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs text-secondary"><?= htmlspecialchars($p['fecha_pago'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="px-6 py-5 border-b border-outline-muted flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-primary">account_balance</span>
                <h3 class="font-headline-sm text-headline-sm text-primary">Transferencias a Productores</h3>
                <span class="bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full"><?= count($transferencias) ?> registros</span>
            </div>
            <select class="text-xs bg-surface-container-low border-0 rounded-full px-3 py-1.5 outline-none font-semibold" onchange="filtrarTransferencias(this.value)">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="transferido">Transferido</option>
                <option value="fallido">Fallido</option>
            </select>
        </div>
        <div class="overflow-x-auto" style="max-height:360px;overflow-y:auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low/50 sticky top-0">
                    <tr>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Productor</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Pedido</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Monto</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Estado</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Fecha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted" id="tablaTransferenciasBody">
                    <?php if (count($transferencias) === 0): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-secondary text-sm">
                                <span class="material-symbols-outlined text-[36px] opacity-30 block mb-1">account_balance</span>
                                Sin transferencias registradas
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transferencias as $t): ?>
                            <tr class="table-row-hover">
                                <td class="px-4 py-3 text-sm text-on-surface font-medium"><?= htmlspecialchars($t['productor'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-sm font-semibold text-on-surface">#<?= (int)$t['id_pedido'] ?></td>
                                <td class="px-4 py-3 text-sm font-semibold text-primary">B/.<?= number_format((float)$t['monto'], 2) ?></td>
                                <td class="px-4 py-3">
                                    <span class="estado-badge <?= $t['estado'] === 'transferido' ? 'estado-aprobado' : ($t['estado'] === 'fallido' ? 'estado-rechazado' : 'estado-pendiente') ?>">
                                        <?= htmlspecialchars($t['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-secondary"><?= htmlspecialchars($t['fecha'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="px-6 py-5 border-b border-outline-muted flex items-center justify-between">
            <div class="flex items-center gap-3">
                <span class="material-symbols-outlined text-primary">local_shipping</span>
                <h3 class="font-headline-sm text-headline-sm text-primary">Pagos a Logística</h3>
                <span class="bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full"><?= count($pagos_logistica) ?> registros</span>
            </div>
            <select class="text-xs bg-surface-container-low border-0 rounded-full px-3 py-1.5 outline-none font-semibold" onchange="filtrarPagosLogistica(this.value)">
                <option value="">Todos</option>
                <option value="pendiente">Pendiente</option>
                <option value="pagado">Pagado</option>
                <option value="fallido">Fallido</option>
            </select>
        </div>
        <div class="overflow-x-auto" style="max-height:360px;overflow-y:auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low/50 sticky top-0">
                    <tr>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Logista</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Pedido</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Monto</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Estado</th>
                        <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Fecha</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted" id="tablaPagosLogBody">
                    <?php if (count($pagos_logistica) === 0): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-secondary text-sm">
                                <span class="material-symbols-outlined text-[36px] opacity-30 block mb-1">local_shipping</span>
                                Sin pagos a logística registrados
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pagos_logistica as $pl): ?>
                            <tr class="table-row-hover">
                                <td class="px-4 py-3 text-sm text-on-surface font-medium"><?= htmlspecialchars($pl['logista'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-3 text-sm font-semibold text-on-surface">#<?= (int)$pl['id_pedido'] ?></td>
                                <td class="px-4 py-3 text-sm font-semibold text-primary">B/.<?= number_format((float)$pl['monto'], 2) ?></td>
                                <td class="px-4 py-3">
                                    <span class="estado-badge <?= $pl['estado'] === 'pagado' ? 'estado-aprobado' : ($pl['estado'] === 'fallido' ? 'estado-rechazado' : 'estado-pendiente') ?>">
                                        <?= htmlspecialchars($pl['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-xs text-secondary"><?= htmlspecialchars($pl['fecha'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted mb-stack-lg overflow-hidden">
    <div class="px-6 py-5 border-b border-outline-muted flex items-center gap-3">
        <span class="material-symbols-outlined text-primary">timeline</span>
        <h3 class="font-headline-sm text-headline-sm text-primary">Historial Financiero</h3>
        <span class="bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full"><?= count($historial) ?> registros</span>
    </div>
    <div class="overflow-x-auto" style="max-height:400px;overflow-y:auto">
        <table class="w-full text-left border-collapse">
            <thead class="bg-surface-container-low/50 sticky top-0">
                <tr>
                    <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Tipo</th>
                    <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Referencia</th>
                    <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Parte</th>
                    <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Monto</th>
                    <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Estado</th>
                    <th class="px-4 py-3 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Fecha</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-outline-muted">
                <?php if (count($historial) === 0): ?>
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-secondary text-sm">
                            <span class="material-symbols-outlined text-[36px] opacity-30 block mb-1">timeline</span>
                            Sin actividad financiera registrada
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($historial as $h): ?>
                        <tr class="table-row-hover">
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $h['tipo'] === 'pago' ? 'bg-blue-50 text-blue-700' : ($h['tipo'] === 'comision' ? 'bg-purple-50 text-purple-700' : ($h['tipo'] === 'transferencia' ? 'bg-green-50 text-green-700' : 'bg-amber-50 text-amber-700')) ?>">
                                    <span class="material-symbols-outlined text-[14px]">
                                        <?= $h['tipo'] === 'pago' ? 'payments' : ($h['tipo'] === 'comision' ? 'percent' : ($h['tipo'] === 'transferencia' ? 'account_balance' : 'local_shipping')) ?>
                                    </span>
                                    <?= htmlspecialchars($h['tipo'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm font-semibold text-on-surface">#<?= (int)$h['referencia'] ?></td>
                            <td class="px-4 py-3 text-sm text-secondary"><?= htmlspecialchars($h['parte'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-4 py-3 text-sm font-semibold <?= $h['tipo'] === 'comision' ? 'text-purple-700' : 'text-primary' ?>">B/.<?= number_format((float)$h['monto'], 2) ?></td>
                            <td class="px-4 py-3">
                                <span class="estado-badge <?= $h['estado'] === 'recibido' || $h['estado'] === 'transferido' || $h['estado'] === 'pagado' ? 'estado-aprobado' : ($h['estado'] === 'fallido' || $h['estado'] === 'reembolsado' ? 'estado-rechazado' : 'estado-pendiente') ?>">
                                    <?= htmlspecialchars($h['estado'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-secondary"><?= htmlspecialchars($h['fecha'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
var chartColors = {
    primary: '#11663C',
    primaryDim: '#aacec3',
    green: '#2e7d32',
    amber: '#e6a700',
    red: '#dc2626',
    blue: '#0288d1',
    purple: '#7b1fa2',
    orange: '#f97316',
    teal: '#0d9488'
};

var tendenciaLabels = <?= json_encode(array_map(function($d) { return $d['dia'] ?? ''; }, $tendencia), JSON_UNESCAPED_UNICODE) ?>;
var tendenciaData = <?= json_encode(array_map(function($d) { return (float)($d['total'] ?? 0); }, $tendencia)) ?>;

document.addEventListener('DOMContentLoaded', function () {
    var ingresosCtx = document.getElementById('ingresosBarChart');
    if (ingresosCtx && tendenciaLabels.length > 0) {
        new Chart(ingresosCtx, {
            type: 'bar',
            data: {
                labels: tendenciaLabels,
                datasets: [{
                    label: 'Ingresos',
                    data: tendenciaData,
                    backgroundColor: '#11663C',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' } } },
                    y: { grid: { color: 'rgba(113,121,118,0.1)' }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' }, callback: function(v) { return 'B/.' + v; } } }
                }
            }
        });
    }

    var distribucionCtx = document.getElementById('distribucionDonutChart');
    if (distribucionCtx) {
        var dist = <?= json_encode($distribucion) ?>;
        new Chart(distribucionCtx, {
            type: 'doughnut',
            data: {
                labels: ['Productores', 'Logística', 'Comisión DACHI'],
                datasets: [{
                    data: [dist.productos - dist.comision, dist.logistica, dist.comision],
                    backgroundColor: ['#2e7d32', '#0288d1', '#7b1fa2'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, font: { family: 'Plus Jakarta Sans', size: 11 } } }
                },
                cutout: '60%'
            }
        });
    }

    var pvpCtx = document.getElementById('pagosVsPendientesChart');
    if (pvpCtx) {
        var pvp = <?= json_encode($pagos_vs_pendientes) ?>;
        new Chart(pvpCtx, {
            type: 'bar',
            data: {
                labels: ['Productores', 'Logística'],
                datasets: [
                    { label: 'Pagado', data: [pvp.productores_pagado, pvp.logistica_pagado], backgroundColor: '#2e7d32', borderRadius: 4 },
                    { label: 'Pendiente', data: [pvp.productores_pendiente, pvp.logistica_pendiente], backgroundColor: '#e6a700', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                indexAxis: 'y',
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' }, callback: function(v) { return 'B/.' + v; } } },
                    y: { stacked: true, grid: { display: false }, ticks: { font: { size: 11, family: 'Plus Jakarta Sans' } } }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, font: { family: 'Plus Jakarta Sans', size: 11 } } }
                }
            }
        });
    }

    var metodosCtx = document.getElementById('metodosDonutChart');
    if (metodosCtx) {
        var metodos = <?= json_encode($metodos_data) ?>;
        var metColors = ['#11663C', '#0288d1', '#e6a700', '#7b1fa2', '#f97316', '#0d9488'];
        new Chart(metodosCtx, {
            type: 'doughnut',
            data: {
                labels: metodos.map(function(m) { return m.metodo; }),
                datasets: [{
                    data: metodos.map(function(m) { return parseInt(m.cantidad); }),
                    backgroundColor: metColors.slice(0, metodos.length),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 16, usePointStyle: true, font: { family: 'Plus Jakarta Sans', size: 11 } } }
                },
                cutout: '60%'
            }
        });
    }
});

function cambiarTipoReporte(tipo) {
    var params = new URLSearchParams(window.location.search);
    params.set('accion', 'pagos_reportes');
    params.set('tipo', tipo);
    window.location.search = params.toString();
}

function filtrarPagos() {
    var estado = document.getElementById('filtroEstadoPago').value;
    var metodo = document.getElementById('filtroMetodoPago').value;
    var productor = document.getElementById('filtroProductorPago').value;

    var formData = new FormData();
    formData.append('accion', 'pagos_ajax');
    formData.append('ajax_accion', 'filtrar_pagos');
    if (estado) formData.append('estado', estado);
    if (metodo) formData.append('metodo_pago', metodo);
    if (productor) formData.append('productor', productor);

    fetch('admin.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var tbody = document.getElementById('tablaPagosBody');
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="px-6 py-12 text-center text-secondary font-body-md"><span class="material-symbols-outlined text-[48px] opacity-30 block mb-2">payments</span>No se encontraron pagos</td></tr>';
                return;
            }
            var html = '';
            data.forEach(function(p) {
                var estadoClass = p.estado === 'recibido' ? 'estado-aprobado' : (p.estado === 'reembolsado' ? 'estado-rechazado' : 'estado-pendiente');
                html += '<tr class="table-row-hover">';
                html += '<td class="px-6 py-4 font-semibold text-on-surface">#' + p.id_pedido + '</td>';
                html += '<td class="px-6 py-4 text-on-surface">' + (p.consumidor || '-') + '</td>';
                html += '<td class="px-6 py-4 text-secondary">B/.' + parseFloat(p.monto_productos).toFixed(2) + '</td>';
                html += '<td class="px-6 py-4 text-secondary">B/.' + parseFloat(p.costo_logistica).toFixed(2) + '</td>';
                html += '<td class="px-6 py-4 text-secondary">B/.' + parseFloat(p.monto_comision).toFixed(2) + ' (' + parseFloat(p.porcentaje_comision) + '%)</td>';
                html += '<td class="px-6 py-4 font-semibold text-primary">B/.' + parseFloat(p.total_pagado).toFixed(2) + '</td>';
                html += '<td class="px-6 py-4 text-secondary text-sm">' + (p.metodo_pago_nombre || '-') + '</td>';
                html += '<td class="px-6 py-4"><span class="estado-badge ' + estadoClass + '">' + (p.estado || '') + '</span></td>';
                html += '<td class="px-6 py-4 text-xs text-secondary">' + (p.fecha_pago || '-') + '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
        });
}

function filtrarTransferencias(estado) {
    var formData = new FormData();
    formData.append('accion', 'pagos_ajax');
    formData.append('ajax_accion', 'filtrar_transferencias');
    if (estado) formData.append('estado', estado);
    fetch('admin.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var tbody = document.getElementById('tablaTransferenciasBody');
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-10 text-center text-secondary text-sm"><span class="material-symbols-outlined text-[36px] opacity-30 block mb-1">account_balance</span>Sin transferencias</td></tr>';
                return;
            }
            var html = '';
            data.forEach(function(t) {
                var ec = t.estado === 'transferido' ? 'estado-aprobado' : (t.estado === 'fallido' ? 'estado-rechazado' : 'estado-pendiente');
                html += '<tr class="table-row-hover"><td class="px-4 py-3 text-sm text-on-surface font-medium">' + (t.productor || '-') + '</td><td class="px-4 py-3 text-sm font-semibold text-on-surface">#' + t.id_pedido + '</td><td class="px-4 py-3 text-sm font-semibold text-primary">B/.' + parseFloat(t.monto).toFixed(2) + '</td><td class="px-4 py-3"><span class="estado-badge ' + ec + '">' + (t.estado || '') + '</span></td><td class="px-4 py-3 text-xs text-secondary">' + (t.fecha || '-') + '</td></tr>';
            });
            tbody.innerHTML = html;
        });
}

function filtrarPagosLogistica(estado) {
    var formData = new FormData();
    formData.append('accion', 'pagos_ajax');
    formData.append('ajax_accion', 'filtrar_pagos_logistica');
    if (estado) formData.append('estado', estado);
    fetch('admin.php', { method: 'POST', body: formData })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            var tbody = document.getElementById('tablaPagosLogBody');
            if (data.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-10 text-center text-secondary text-sm"><span class="material-symbols-outlined text-[36px] opacity-30 block mb-1">local_shipping</span>Sin pagos</td></tr>';
                return;
            }
            var html = '';
            data.forEach(function(pl) {
                var ec = pl.estado === 'pagado' ? 'estado-aprobado' : (pl.estado === 'fallido' ? 'estado-rechazado' : 'estado-pendiente');
                html += '<tr class="table-row-hover"><td class="px-4 py-3 text-sm text-on-surface font-medium">' + (pl.logista || '-') + '</td><td class="px-4 py-3 text-sm font-semibold text-on-surface">#' + pl.id_pedido + '</td><td class="px-4 py-3 text-sm font-semibold text-primary">B/.' + parseFloat(pl.monto).toFixed(2) + '</td><td class="px-4 py-3"><span class="estado-badge ' + ec + '">' + (pl.estado || '') + '</span></td><td class="px-4 py-3 text-xs text-secondary">' + (pl.fecha || '-') + '</td></tr>';
            });
            tbody.innerHTML = html;
        });
}
</script>
