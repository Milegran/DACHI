<?php
$fmtNum = static fn ($n): string => number_format((float) $n);
$fmtMoney = static fn ($n): string => 'B/.' . number_format((float) $n, 2);
$mesesEs = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$hoyTexto = date('j') . ' de ' . $mesesEs[(int) date('n') - 1] . ' de ' . date('Y');
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$ticket = (int) ($resumen['total_pedidos'] ?? 0) > 0 ? ((float) ($resumen['total_ingresos'] ?? 0) / (int) $resumen['total_pedidos']) : 0;
$kpis = [
    ['Usuarios', $fmtNum($resumen['total_usuarios'] ?? 0), (int) ($resumen['total_productores'] ?? 0) . ' productores · ' . (int) ($resumen['total_logistas'] ?? 0) . ' logística · ' . (int) ($resumen['total_consumidores'] ?? 0) . ' consumidores', 'group', '#11663C'],
    ['Productos', $fmtNum($resumen['total_productos'] ?? 0), 'En el catálogo de la plataforma', 'inventory_2', '#0288d1'],
    ['Pedidos', $fmtNum($resumen['total_pedidos'] ?? 0), 'Ticket promedio ' . $fmtMoney($ticket), 'shopping_cart', '#7b1fa2'],
    ['Ingresos', $fmtMoney($resumen['total_ingresos'] ?? 0), 'Volumen total de ventas', 'payments', '#0d9488'],
    ['Calificación', number_format((float) ($resumen['calificacion_promedio'] ?? 0), 1) . ' / 5', 'Promedio de todas las reseñas', 'star', '#e6a700'],
];
?>
<header class="rp-header">
    <div>
        <p class="rp-eyebrow">Inteligencia de negocio</p>
        <h2 class="rp-title">Reportes de la plataforma</h2>
        <p class="rp-sub">Rendimiento de usuarios, catálogo, pedidos, ingresos y calidad del servicio.</p>
    </div>
    <div class="rp-header-tools">
        <span class="rp-chip"><span class="material-symbols-outlined">event</span><?= $e($hoyTexto) ?></span>
        <button class="rp-btn" onclick="window.print()" type="button"><span class="material-symbols-outlined">print</span>Imprimir</button>
    </div>
</header>

<section class="rp-kpis" aria-label="Indicadores principales">
    <?php foreach ($kpis as [$etiqueta, $valor, $detalle, $icono, $color]): ?>
        <article class="rp-kpi" style="--kpi: <?= $color ?>;">
            <div class="rp-kpi-top">
                <span class="rp-kpi-icon"><span class="material-symbols-outlined"><?= $icono ?></span></span>
                <span class="rp-kpi-label"><?= $e($etiqueta) ?></span>
            </div>
            <p class="rp-kpi-value"><?= $e($valor) ?></p>
            <p class="rp-kpi-detail"><?= $e($detalle) ?></p>
        </article>
    <?php endforeach; ?>
</section>

<h3 class="rp-section">Crecimiento e ingresos</h3>
<div class="rp-grid rp-grid-2">
    <article class="rp-card">
        <header class="rp-card-head">
            <div><h4>Crecimiento de usuarios</h4><p>Nuevos registros por rol, últimos 12 meses</p></div>
        </header>
        <div class="rp-chart rp-h280"><canvas id="usuariosMesChart"></canvas></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head">
            <div><h4>Ingresos mensuales</h4><p>Ventas y comisión de DACHI, últimos 12 meses</p></div>
        </header>
        <div class="rp-chart rp-h280"><canvas id="ingresosMesChart"></canvas></div>
    </article>
</div>

<h3 class="rp-section">Composición de la plataforma</h3>
<div class="rp-grid rp-grid-3">
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Usuarios por rol</h4><p>Distribución de cuentas</p></div></header>
        <div class="rp-donut"><div class="rp-chart rp-h180"><canvas id="usuariosRolChart"></canvas></div><ul class="rp-legend" id="legUsuariosRol"></ul></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Productos por estado</h4><p>Situación del catálogo</p></div></header>
        <div class="rp-donut"><div class="rp-chart rp-h180"><canvas id="productosEstadoChart"></canvas></div><ul class="rp-legend" id="legProductosEstado"></ul></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Pedidos por estado</h4><p>Avance de las órdenes</p></div></header>
        <div class="rp-donut"><div class="rp-chart rp-h180"><canvas id="pedidosEstadoChart"></canvas></div><ul class="rp-legend" id="legPedidosEstado"></ul></div>
    </article>
</div>

<h3 class="rp-section">Catálogo y finanzas</h3>
<div class="rp-grid rp-grid-2">
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Productos por categoría</h4><p>Cantidad de productos en cada categoría</p></div></header>
        <div class="rp-chart rp-h300"><canvas id="productosCategoriaChart"></canvas></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Distribución de fondos</h4><p>Cómo se reparte cada B/.1.00 vendido</p></div></header>
        <div class="rp-chart rp-h120"><canvas id="distribucionFondosChart"></canvas></div>
        <?php $dist = $distribucion ?? []; $netoProd = (float) ($dist['productos'] ?? 0) - (float) ($dist['comision'] ?? 0); ?>
        <ul class="rp-split">
            <li style="--c:#2e7d32"><span>Productores</span><strong><?= $fmtMoney($netoProd) ?></strong></li>
            <li style="--c:#0288d1"><span>Logística</span><strong><?= $fmtMoney($dist['logistica'] ?? 0) ?></strong></li>
            <li style="--c:#7b1fa2"><span>Comisión DACHI</span><strong><?= $fmtMoney($dist['comision'] ?? 0) ?></strong></li>
        </ul>
    </article>
</div>

<h3 class="rp-section">Calidad y operación</h3>
<div class="rp-grid rp-grid-2">
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Tendencia de calificaciones</h4><p>Promedio mensual, últimos 12 meses</p></div></header>
        <div class="rp-chart rp-h260"><canvas id="tendenciaCalifChart"></canvas></div>
    </article>
    <article class="rp-card">
        <header class="rp-card-head"><div><h4>Pedidos por día</h4><p>Órdenes recibidas, últimos 30 días</p></div></header>
        <div class="rp-chart rp-h260"><canvas id="pedidosDiaChart"></canvas></div>
    </article>
</div>

<h3 class="rp-section">Detalle</h3>
<div class="rp-grid rp-grid-2">
    <article class="rp-card rp-card-table">
        <header class="rp-card-head">
            <div><h4>Top agricultores</h4><p>Por calificación y ventas</p></div>
            <span class="rp-count"><?= count($top_agricultores) ?></span>
        </header>
        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead><tr><th>Agricultor</th><th class="c">Calif.</th><th class="c">Reseñas</th><th class="c">Ventas</th><th class="c">Prod.</th></tr></thead>
                <tbody>
                <?php if (count($top_agricultores) === 0): ?>
                    <tr><td colspan="5" class="rp-empty"><span class="material-symbols-outlined">agriculture</span>Sin datos de agricultores</td></tr>
                <?php else: foreach ($top_agricultores as $i => $a): ?>
                    <tr>
                        <td><span class="rp-rank<?= $i === 0 ? ' is-top' : '' ?>"><?= $i + 1 ?></span><span class="rp-person"><?= $e(trim(($a['nombre'] ?? '') . ' ' . ($a['apellido'] ?? ''))) ?></span></td>
                        <td class="c"><span class="rp-score"><span class="material-symbols-outlined">star</span><?= number_format((float) ($a['calificacion_promedio'] ?? 0), 1) ?></span></td>
                        <td class="c muted"><?= (int) ($a['total_resenas'] ?? 0) ?></td>
                        <td class="c strong"><?= (int) ($a['total_ventas'] ?? 0) ?></td>
                        <td class="c muted"><?= (int) ($a['total_productos'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="rp-card rp-card-table">
        <header class="rp-card-head">
            <div><h4>Crecimiento mensual</h4><p>Altas y facturación por mes</p></div>
            <span class="rp-count"><?= count($crecimiento) ?> meses</span>
        </header>
        <div class="rp-table-wrap">
            <table class="rp-table">
                <thead><tr><th>Mes</th><th class="c">Usuarios</th><th class="c">Productos</th><th class="c">Pedidos</th><th class="r">Ingresos</th></tr></thead>
                <tbody>
                <?php if (count($crecimiento) === 0): ?>
                    <tr><td colspan="5" class="rp-empty"><span class="material-symbols-outlined">trending_up</span>Sin datos de crecimiento</td></tr>
                <?php else: foreach ($crecimiento as $c): ?>
                    <tr>
                        <td class="strong"><?= $e($c['mes'] ?? '-') ?></td>
                        <td class="c"><?= (int) ($c['nuevos_usuarios'] ?? 0) ?></td>
                        <td class="c"><?= (int) ($c['nuevos_productos'] ?? 0) ?></td>
                        <td class="c"><?= (int) ($c['nuevos_pedidos'] ?? 0) ?></td>
                        <td class="r strong"><?= $fmtMoney($c['ingresos'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    var FONT = "'DM Sans', system-ui, sans-serif";
    var dark = document.documentElement.classList.contains('dark');
    var GRID = dark ? 'rgba(255,255,255,0.07)' : 'rgba(17,40,30,0.07)';
    var TEXT = dark ? '#a5aea7' : '#6b766f';
    Chart.defaults.font.family = FONT;
    Chart.defaults.font.size = 11;
    Chart.defaults.color = TEXT;
    Chart.defaults.plugins.tooltip.backgroundColor = '#12231b';
    Chart.defaults.plugins.tooltip.titleFont = { family: FONT, weight: '700', size: 12 };
    Chart.defaults.plugins.tooltip.bodyFont = { family: FONT, size: 12 };
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 10;
    Chart.defaults.plugins.tooltip.boxPadding = 4;
    Chart.defaults.plugins.tooltip.usePointStyle = true;

    var legendBottom = { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 16 } };
    var axisX = { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } };
    var axisY = { grid: { color: GRID }, border: { display: false }, ticks: { padding: 8 }, beginAtZero: true };
    var opt = function (extra) { return Object.assign({ responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false } }, extra); };
    var gradient = function (ctx, color) {
        var g = ctx.createLinearGradient(0, 0, 0, ctx.canvas.clientHeight || 260);
        g.addColorStop(0, color + '55'); g.addColorStop(1, color + '00');
        return g;
    };
    var money = function (v) { return 'B/.' + Number(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };

    // Leyenda propia de las dona: valor y porcentaje
    function donut(canvasId, legendId, labels, data, colors, pretty) {
        var el = document.getElementById(canvasId);
        if (!el) return;
        var total = data.reduce(function (a, b) { return a + b; }, 0);
        new Chart(el, {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: data, backgroundColor: colors, borderWidth: 3, borderColor: dark ? '#18211c' : '#ffffff', hoverOffset: 4 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { display: false } } },
            plugins: [{
                id: 'centro',
                afterDraw: function (chart) {
                    var c = chart.ctx, a = chart.chartArea, x = (a.left + a.right) / 2, y = (a.top + a.bottom) / 2;
                    c.save(); c.textAlign = 'center'; c.textBaseline = 'middle';
                    c.fillStyle = dark ? '#e5e9e2' : '#12231b'; c.font = '700 22px ' + FONT; c.fillText(total, x, y - 6);
                    c.fillStyle = TEXT; c.font = '500 11px ' + FONT; c.fillText('total', x, y + 14);
                    c.restore();
                }
            }]
        });
        var ul = document.getElementById(legendId);
        if (ul) {
            ul.innerHTML = labels.map(function (l, i) {
                var pct = total ? Math.round(data[i] * 100 / total) : 0;
                return '<li><span class="dot" style="background:' + colors[i % colors.length] + '"></span><span class="nm">' + (pretty ? pretty(l) : l) + '</span><strong>' + data[i] + '</strong><em>' + pct + '%</em></li>';
            }).join('');
        }
    }
    var cap = function (s) { s = String(s).replace(/_/g, ' ').trim(); return s.charAt(0).toUpperCase() + s.slice(1); };

    // 1. Crecimiento de usuarios
    var uLabels = <?= json_encode(array_map(fn($u) => $u['mes'] ?? '', $usuarios_mes), JSON_UNESCAPED_UNICODE) ?>;
    var uCons = <?= json_encode(array_map(fn($u) => (int) ($u['consumidores'] ?? 0), $usuarios_mes)) ?>;
    var uProd = <?= json_encode(array_map(fn($u) => (int) ($u['productores'] ?? 0), $usuarios_mes)) ?>;
    var uLog = <?= json_encode(array_map(fn($u) => (int) ($u['logistas'] ?? 0), $usuarios_mes)) ?>;
    var c1 = document.getElementById('usuariosMesChart');
    if (c1 && uLabels.length) {
        new Chart(c1, { type: 'bar', data: { labels: uLabels, datasets: [
            { label: 'Consumidores', data: uCons, backgroundColor: '#11663C', borderRadius: 4, borderSkipped: false, maxBarThickness: 26 },
            { label: 'Productores', data: uProd, backgroundColor: '#7b1fa2', borderRadius: 4, borderSkipped: false, maxBarThickness: 26 },
            { label: 'Logística', data: uLog, backgroundColor: '#0288d1', borderRadius: 4, borderSkipped: false, maxBarThickness: 26 }
        ] }, options: opt({ scales: { x: Object.assign({ stacked: true }, axisX), y: Object.assign({ stacked: true }, axisY, { ticks: { precision: 0, padding: 8 } }) }, plugins: { legend: legendBottom } }) });
    }

    // 2. Ingresos mensuales
    var iLabels = <?= json_encode(array_map(fn($i) => $i['mes'] ?? '', $ingresos_mes), JSON_UNESCAPED_UNICODE) ?>;
    var iData = <?= json_encode(array_map(fn($i) => (float) ($i['ingresos'] ?? 0), $ingresos_mes)) ?>;
    var iCom = <?= json_encode(array_map(fn($i) => (float) ($i['comision'] ?? 0), $ingresos_mes)) ?>;
    var c2 = document.getElementById('ingresosMesChart');
    if (c2 && iLabels.length) {
        var x2 = c2.getContext('2d');
        new Chart(c2, { type: 'line', data: { labels: iLabels, datasets: [
            { label: 'Ingresos', data: iData, borderColor: '#11663C', backgroundColor: gradient(x2, '#11663C'), fill: true, tension: 0.35, borderWidth: 2.5, pointRadius: 3, pointHoverRadius: 6, pointBackgroundColor: '#fff', pointBorderWidth: 2 },
            { label: 'Comisión', data: iCom, borderColor: '#7b1fa2', backgroundColor: 'transparent', tension: 0.35, borderWidth: 2, borderDash: [6, 4], pointRadius: 0, pointHoverRadius: 5 }
        ] }, options: opt({ scales: { x: axisX, y: Object.assign({}, axisY, { ticks: { padding: 8, callback: function (v) { return 'B/.' + v; } } }) }, plugins: { legend: legendBottom, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.y); } } } } }) });
    }

    // 3-5. Composición
    donut('usuariosRolChart', 'legUsuariosRol',
        <?= json_encode(array_map(fn($r) => $r['rol'] ?? '', $usuarios_rol), JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode(array_map(fn($r) => (int) ($r['cantidad'] ?? 0), $usuarios_rol)) ?>,
        ['#11663C', '#7b1fa2', '#0288d1', '#e6a700', '#0d9488'], cap);
    donut('productosEstadoChart', 'legProductosEstado',
        <?= json_encode(array_map(fn($p) => $p['estado'] ?? '', $productos_estado), JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode(array_map(fn($p) => (int) ($p['cantidad'] ?? 0), $productos_estado)) ?>,
        ['#2e7d32', '#e6a700', '#dc2626', '#9ca3af', '#0288d1'], cap);
    var pedLabels = <?= json_encode(array_map(fn($p) => $p['estado'] ?? '', $pedidos_estado), JSON_UNESCAPED_UNICODE) ?>;
    var estadoColors = { pendiente: '#e6a700', en_preparacion: '#0288d1', en_transito: '#7b1fa2', entregado: '#2e7d32', cancelado: '#dc2626' };
    donut('pedidosEstadoChart', 'legPedidosEstado', pedLabels,
        <?= json_encode(array_map(fn($p) => (int) ($p['cantidad'] ?? 0), $pedidos_estado)) ?>,
        pedLabels.map(function (l) { return estadoColors[String(l).trim()] || '#9ca3af'; }), cap);

    // 6. Productos por categoría
    var catLabels = <?= json_encode(array_map(fn($c) => $c['categoria'] ?? '', $productos_categoria), JSON_UNESCAPED_UNICODE) ?>;
    var catData = <?= json_encode(array_map(fn($c) => (int) ($c['cantidad'] ?? 0), $productos_categoria)) ?>;
    var c6 = document.getElementById('productosCategoriaChart');
    if (c6 && catLabels.length) {
        var pal = ['#11663C', '#0288d1', '#7b1fa2', '#e6a700', '#f97316', '#0d9488', '#d63384', '#dc2626', '#2e7d32', '#6366f1'];
        new Chart(c6, { type: 'bar', data: { labels: catLabels, datasets: [{ label: 'Productos', data: catData, backgroundColor: catLabels.map(function (_, i) { return pal[i % pal.length]; }), borderRadius: 6, borderSkipped: false, maxBarThickness: 18 }] },
            options: opt({ indexAxis: 'y', scales: { x: Object.assign({}, axisY, { grid: { color: GRID }, ticks: { precision: 0, padding: 6 } }), y: { grid: { display: false }, border: { display: false } } }, plugins: { legend: { display: false } } }) });
    }

    // 7. Distribución de fondos
    var d = <?= json_encode($distribucion ?? ['productos' => 0, 'logistica' => 0, 'comision' => 0]) ?>;
    var c7 = document.getElementById('distribucionFondosChart');
    if (c7 && (Number(d.productos) + Number(d.logistica) + Number(d.comision)) > 0) {
        new Chart(c7, { type: 'bar', data: { labels: ['Cada B/.1.00'], datasets: [
            { label: 'Productores', data: [d.productos - d.comision], backgroundColor: '#2e7d32', borderRadius: 8, borderSkipped: false },
            { label: 'Logística', data: [d.logistica], backgroundColor: '#0288d1', borderRadius: 8, borderSkipped: false },
            { label: 'Comisión DACHI', data: [d.comision], backgroundColor: '#7b1fa2', borderRadius: 8, borderSkipped: false }
        ] }, options: opt({ indexAxis: 'y', scales: { x: { stacked: true, display: false }, y: { stacked: true, display: false } }, plugins: { legend: legendBottom, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.x); } } } } }) });
    }

    // 8. Tendencia de calificaciones
    var tLabels = <?= json_encode(array_map(fn($t) => $t['mes'] ?? '', $tendencia_calif), JSON_UNESCAPED_UNICODE) ?>;
    var tData = <?= json_encode(array_map(fn($t) => (float) ($t['promedio'] ?? 0), $tendencia_calif)) ?>;
    var tCount = <?= json_encode(array_map(fn($t) => (int) ($t['total'] ?? 0), $tendencia_calif)) ?>;
    var c8 = document.getElementById('tendenciaCalifChart');
    if (c8) {
        var x8 = c8.getContext('2d');
        new Chart(c8, { type: 'line', data: { labels: tLabels, datasets: [{ label: 'Promedio', data: tData, borderColor: '#e6a700', backgroundColor: gradient(x8, '#e6a700'), fill: true, tension: 0.35, borderWidth: 2.5, pointRadius: 4, pointHoverRadius: 7, pointBackgroundColor: '#fff', pointBorderWidth: 2 }] },
            options: opt({ scales: { x: axisX, y: Object.assign({}, axisY, { min: 0, max: 5, ticks: { stepSize: 1, padding: 8 } }) }, plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: function (c) { return 'Reseñas: ' + (tCount[c.dataIndex] || 0); } } } } }) });
    }

    // 9. Pedidos por día
    var pLabels = <?= json_encode(array_map(fn($x) => $x['dia'] ?? '', $pedidos_dia), JSON_UNESCAPED_UNICODE) ?>;
    var pCount = <?= json_encode(array_map(fn($x) => (int) ($x['cantidad'] ?? 0), $pedidos_dia)) ?>;
    var pTotal = <?= json_encode(array_map(fn($x) => (float) ($x['total'] ?? 0), $pedidos_dia)) ?>;
    var c9 = document.getElementById('pedidosDiaChart');
    if (c9) {
        new Chart(c9, { type: 'bar', data: { labels: pLabels, datasets: [{ label: 'Pedidos', data: pCount, backgroundColor: '#11663C', borderRadius: 5, borderSkipped: false, maxBarThickness: 22 }] },
            options: opt({ scales: { x: Object.assign({}, axisX, { ticks: { maxTicksLimit: 12, maxRotation: 0 } }), y: Object.assign({}, axisY, { ticks: { precision: 0, padding: 8 } }) }, plugins: { legend: { display: false }, tooltip: { callbacks: { afterLabel: function (c) { return 'Total: ' + money(pTotal[c.dataIndex] || 0); } } } } }) });
    }

    // Gráficos sin datos: mensaje en lugar de un recuadro vacío
    document.querySelectorAll('.rp-chart canvas').forEach(function (cv) {
        if (Chart.getChart(cv)) return;
        cv.parentElement.classList.add('is-empty');
        cv.parentElement.innerHTML = '<div class="rp-nodata"><span class="material-symbols-outlined">insights</span><strong>Sin datos todavía</strong><small>Se mostrarán cuando haya actividad registrada.</small></div>';
    });
});
</script>
