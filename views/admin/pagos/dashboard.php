<?php
$fm = static fn ($n): string => 'B/.' . number_format((float) $n, 2);
$tipoRep = $tipo_reporte ?? 'mensual';
$totalProc = (float) ($resumen['total_procesado'] ?? 0);
$comGen = (float) ($resumen['comision_generada'] ?? 0);
$tasa = $totalProc > 0 ? round($comGen * 100 / $totalProc, 1) : 0;
$kpisPago = [
    ['Ventas hoy', $fm($resumen['ventas_hoy'] ?? 0), 'Cobros recibidos hoy', 'today', '#11663C'],
    ['Ventas del mes', $fm($resumen['ventas_mes'] ?? 0), 'Cobros recibidos este mes', 'calendar_month', '#0d9488'],
    ['Total procesado', $fm($totalProc), 'Acumulado de pagos recibidos', 'account_balance_wallet', '#0288d1'],
    ['Comisión generada', $fm($comGen), $tasa . ' % del total procesado', 'percent', '#7b1fa2'],
    ['Pend. productores', $fm($resumen['pendiente_productores'] ?? 0), 'Por transferir a productores', 'agriculture', '#e6a700'],
    ['Pend. logística', $fm($resumen['pendiente_logistica'] ?? 0), 'Por pagar a repartidores', 'local_shipping', '#f97316'],
];
?>
<header class="rp-header">
    <div>
        <p class="rp-eyebrow">Finanzas</p>
        <h2 class="rp-title">Pagos y comisiones</h2>
        <p class="rp-sub">Control de cobros, comisiones y distribución de fondos del marketplace DACHI.</p>
    </div>
    <div class="rp-header-tools">
        <span class="rp-chip"><span class="material-symbols-outlined">currency_exchange</span>B/.1.00 = USD 1.00</span>
        <label class="rp-select-wrap">
            <span class="material-symbols-outlined">date_range</span>
            <select class="rp-select" id="reporteTipo" onchange="cambiarTipoReporte(this.value)">
                <option value="mensual" <?= $tipoRep === 'mensual' ? 'selected' : '' ?>>Mensual</option>
                <option value="semanal" <?= $tipoRep === 'semanal' ? 'selected' : '' ?>>Semanal</option>
                <option value="diario" <?= $tipoRep === 'diario' ? 'selected' : '' ?>>Diario</option>
            </select>
        </label>
    </div>
</header>

<section class="rp-kpis rp-kpis-6" aria-label="Indicadores financieros">
    <?php foreach ($kpisPago as [$etq, $val, $det, $ico, $col]): ?>
        <article class="rp-kpi" style="--kpi: <?= $col ?>;">
            <div class="rp-kpi-top">
                <span class="rp-kpi-icon"><span class="material-symbols-outlined"><?= $ico ?></span></span>
                <span class="rp-kpi-label"><?= htmlspecialchars($etq, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="rp-kpi-value"><?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?></p>
            <p class="rp-kpi-detail"><?= htmlspecialchars($det, ENT_QUOTES, 'UTF-8') ?></p>
        </article>
    <?php endforeach; ?>
</section>

<div class="rp-grid rp-grid-2 mt-6">
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Ingresos</h4><p>Cobros recibidos, últimos 30 días</p></div></header>
        <div class="rp-chart rp-h260"><canvas id="ingresosBarChart"></canvas></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Distribución de fondos</h4><p>Cómo se reparte lo cobrado</p></div></header>
        <div class="rp-donut"><div class="rp-chart rp-h180"><canvas id="distribucionDonutChart"></canvas></div><ul class="rp-legend" id="legDistribucion"></ul></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Pagos vs pendientes</h4><p>Lo pagado y lo que falta por pagar</p></div></header>
        <div class="rp-chart rp-h180"><canvas id="pagosVsPendientesChart"></canvas></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Métodos de pago</h4><p>Preferencia de los consumidores</p></div></header>
        <div class="rp-donut"><div class="rp-chart rp-h180"><canvas id="metodosDonutChart"></canvas></div><ul class="rp-legend" id="legMetodos"></ul></div>
    </article>
</div>
<div class="rp-tablas">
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
                            <td class="px-6 py-4 text-xs text-secondary"><?= !empty($p["fecha_pago"]) ? htmlspecialchars(date("d/m/Y", strtotime($p["fecha_pago"])), ENT_QUOTES, "UTF-8") : "-" ?></td>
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
                                <td class="px-4 py-3 text-xs text-secondary"><?= !empty($t['fecha']) ? htmlspecialchars(date('d/m/Y', strtotime($t['fecha'])), ENT_QUOTES, 'UTF-8') : '-' ?></td>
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
                                <td class="px-4 py-3 text-xs text-secondary"><?= !empty($pl['fecha']) ? htmlspecialchars(date('d/m/Y', strtotime($pl['fecha'])), ENT_QUOTES, 'UTF-8') : '-' ?></td>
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
                            <td class="px-4 py-3 text-xs text-secondary"><?= !empty($h['fecha']) ? htmlspecialchars(date('d/m/Y', strtotime($h['fecha'])), ENT_QUOTES, 'UTF-8') : '-' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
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
    if (typeof Chart === 'undefined') return;
    var FONT = "'DM Sans', system-ui, sans-serif";
    var dark = document.documentElement.classList.contains('dark');
    var GRID = dark ? 'rgba(255,255,255,0.07)' : 'rgba(17,40,30,0.07)';
    var TEXT = dark ? '#a5aea7' : '#6b766f';
    Chart.defaults.font.family = FONT;
    Chart.defaults.font.size = 11;
    Chart.defaults.color = TEXT;
    var tt = Chart.defaults.plugins.tooltip;
    tt.backgroundColor = '#12231b'; tt.padding = 10; tt.cornerRadius = 10; tt.boxPadding = 4; tt.usePointStyle = true;
    tt.titleFont = { family: FONT, weight: '700', size: 12 }; tt.bodyFont = { family: FONT, size: 12 };
    var money = function (v) { return 'B/.' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var base = function (extra) { return Object.assign({ responsive: true, maintainAspectRatio: false }, extra); };
    var legendBottom = { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16 } };

    function donut(canvasId, legendId, labels, data, colors) {
        var el = document.getElementById(canvasId);
        var total = data.reduce(function (a, b) { return a + b; }, 0);
        if (!el || total <= 0) return;
        new Chart(el, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 3, borderColor: dark ? '#18211c' : '#fff', hoverOffset: 4 }] },
            options: base({ cutout: '68%', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + (legendId === 'legMetodos' ? c.parsed : money(c.parsed)); } } } } })
        });
        var ul = document.getElementById(legendId);
        if (ul) {
            ul.innerHTML = labels.map(function (l, i) {
                var pct = Math.round(data[i] * 100 / total);
                var val = legendId === 'legMetodos' ? data[i] : money(data[i]);
                return '<li><span class="dot" style="background:' + colors[i % colors.length] + '"></span><span class="nm">' + l + '</span><strong>' + val + '</strong><em>' + pct + '%</em></li>';
            }).join('');
        }
    }

    // Ingresos (30 días)
    var c1 = document.getElementById('ingresosBarChart');
    if (c1 && tendenciaLabels.length > 0) {
        new Chart(c1, { type: 'bar', data: { labels: tendenciaLabels, datasets: [{ label: 'Ingresos', data: tendenciaData, backgroundColor: '#11663C', borderRadius: 6, borderSkipped: false, maxBarThickness: 28 }] },
            options: base({ scales: { x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } }, y: { beginAtZero: true, grid: { color: GRID }, border: { display: false }, ticks: { padding: 8, callback: function (v) { return 'B/.' + v; } } } }, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + money(c.parsed.y); } } } } }) });
    }

    // Distribución de fondos
    var dist = <?= json_encode($distribucion) ?>;
    donut('distribucionDonutChart', 'legDistribucion', ['Productores', 'Logística', 'Comisión DACHI'],
        [Math.max(0, dist.productos - dist.comision), dist.logistica, dist.comision], ['#2e7d32', '#0288d1', '#7b1fa2']);

    // Pagos vs pendientes
    var pvp = <?= json_encode($pagos_vs_pendientes) ?>;
    var c3 = document.getElementById('pagosVsPendientesChart');
    if (c3 && (pvp.productores_pagado + pvp.logistica_pagado + pvp.productores_pendiente + pvp.logistica_pendiente) > 0) {
        new Chart(c3, { type: 'bar', data: { labels: ['Productores', 'Logística'], datasets: [
            { label: 'Pagado', data: [pvp.productores_pagado, pvp.logistica_pagado], backgroundColor: '#2e7d32', borderRadius: 6, borderSkipped: false, maxBarThickness: 26 },
            { label: 'Pendiente', data: [pvp.productores_pendiente, pvp.logistica_pendiente], backgroundColor: '#e6a700', borderRadius: 6, borderSkipped: false, maxBarThickness: 26 }
        ] }, options: base({ indexAxis: 'y', scales: { x: { stacked: true, grid: { color: GRID }, border: { display: false }, ticks: { callback: function (v) { return 'B/.' + v; } } }, y: { stacked: true, grid: { display: false }, border: { display: false } } }, plugins: { legend: legendBottom, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.x); } } } } }) });
    }

    // Métodos de pago
    var metodos = <?= json_encode($metodos_data) ?>;
    donut('metodosDonutChart', 'legMetodos', metodos.map(function (m) { return m.metodo; }),
        metodos.map(function (m) { return parseInt(m.cantidad); }), ['#11663C', '#0288d1', '#e6a700', '#7b1fa2', '#f97316', '#0d9488']);

    // Gráficos sin datos
    document.querySelectorAll('.rp-chart canvas').forEach(function (cv) {
        if (Chart.getChart(cv)) return;
        var card = cv.closest('.rp-donut');
        var holder = cv.parentElement;
        holder.classList.add('is-empty');
        holder.innerHTML = '<div class="rp-nodata"><span class="material-symbols-outlined">insights</span><strong>Sin datos todavía</strong><small>Se mostrarán cuando haya movimientos registrados.</small></div>';
        if (card) { var lg = card.querySelector('.rp-legend'); if (lg) lg.remove(); }
    });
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
                html += '<td class="px-6 py-4 text-xs text-secondary">' + (p.fecha_pago ? p.fecha_pago.substr(0, 10).split('-').reverse().join('/') : '-') + '</td>';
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
