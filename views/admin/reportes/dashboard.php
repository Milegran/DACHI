<div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Inteligencia de Negocio</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Reportes DACHI</h2>
        <p class="text-body-sm text-secondary mt-1 max-w-2xl">Visión completa del rendimiento de la plataforma: usuarios, productos, pedidos, ingresos y calidad.</p>
    </div>
    <div class="flex items-center gap-2 flex-none">
        <span class="text-xs text-secondary bg-surface-container-low px-3 py-1.5 rounded-full">Actualizado en vivo</span>
    </div>
</div>

<div class="grid grid-cols-2 sm:grid-cols-5 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-primary">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-[18px] text-primary">group</span>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Usuarios</p>
        </div>
        <p class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= number_format((int)($resumen['total_usuarios'] ?? 0)) ?></p>
        <p class="text-xs text-secondary mt-0.5">
            <?= (int)($resumen['total_productores'] ?? 0) ?> prod · <?= (int)($resumen['total_logistas'] ?? 0) ?> log · <?= (int)($resumen['total_consumidores'] ?? 0) ?> cons
        </p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-blue-600">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-[18px] text-blue-600">inventory_2</span>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Productos</p>
        </div>
        <p class="font-headline-md text-headline-md font-bold text-blue-700 mt-1"><?= number_format((int)($resumen['total_productos'] ?? 0)) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-purple-500">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-[18px] text-purple-500">shopping_cart</span>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pedidos</p>
        </div>
        <p class="font-headline-md text-headline-md font-bold text-purple-700 mt-1"><?= number_format((int)($resumen['total_pedidos'] ?? 0)) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-emerald-600">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-[18px] text-emerald-600">payments</span>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Ingresos</p>
        </div>
        <p class="font-headline-md text-headline-md font-bold text-emerald-700 mt-1">B/.<?= number_format($resumen['total_ingresos'] ?? 0, 2) ?></p>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-5 botanical-shadow border-l-[3px] border-amber-500">
        <div class="flex items-center gap-2 mb-1">
            <span class="material-symbols-outlined text-[18px] text-amber-500">star</span>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Calificación</p>
        </div>
        <p class="font-headline-md text-headline-md font-bold text-amber-600 mt-1"><?= number_format($resumen['calificacion_promedio'] ?? 0, 1) ?> <span class="text-body-sm text-secondary font-normal">/ 5</span></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-headline-sm text-headline-sm text-primary">Crecimiento de Usuarios</h3>
            <span class="text-xs text-secondary">Últimos 12 meses</span>
        </div>
        <div class="relative" style="max-height:260px">
            <canvas id="usuariosMesChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-headline-sm text-headline-sm text-primary">Ingresos Mensuales</h3>
            <span class="text-xs text-secondary">Últimos 12 meses</span>
        </div>
        <div class="relative" style="max-height:260px">
            <canvas id="ingresosMesChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Usuarios por Rol</h3>
        <div class="relative" style="max-height:240px">
            <canvas id="usuariosRolChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Productos por Estado</h3>
        <div class="relative" style="max-height:240px">
            <canvas id="productosEstadoChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Pedidos por Estado</h3>
        <div class="relative" style="max-height:240px">
            <canvas id="pedidosEstadoChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Productos por Categoría</h3>
        <div class="relative" style="max-height:280px">
            <canvas id="productosCategoriaChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <h3 class="font-headline-sm text-headline-sm text-primary mb-4">Distribución de Fondos</h3>
        <div class="relative" style="max-height:280px">
            <canvas id="distribucionFondosChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-headline-sm text-headline-sm text-primary">Tendencia de Calificaciones</h3>
            <span class="text-xs text-secondary">Últimos 12 meses</span>
        </div>
        <div class="relative" style="max-height:250px">
            <canvas id="tendenciaCalifChart"></canvas>
        </div>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border border-outline-muted">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-headline-sm text-headline-sm text-primary">Pedidos por Día</h3>
            <span class="text-xs text-secondary">Últimos 30 días</span>
        </div>
        <div class="relative" style="max-height:250px">
            <canvas id="pedidosDiaChart"></canvas>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="px-6 py-5 border-b border-outline-muted flex items-center gap-3">
            <span class="material-symbols-outlined text-primary">agriculture</span>
            <h3 class="font-headline-sm text-headline-sm text-primary">Top Agricultores</h3>
            <span class="bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full"><?= count($top_agricultores) ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low/50">
                    <tr>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Agricultor</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Calif.</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Reseñas</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Ventas</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Prod.</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php if (count($top_agricultores) === 0): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-secondary text-sm">
                                <span class="material-symbols-outlined text-[32px] opacity-30 block mb-1">agriculture</span>
                                Sin datos de agricultores
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($top_agricultores as $i => $a): ?>
                            <tr class="table-row-hover">
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-2">
                                        <span class="w-6 h-6 rounded-full bg-primary/10 text-primary text-[10px] font-bold flex items-center justify-center flex-none"><?= $i + 1 ?></span>
                                        <span class="text-sm font-medium text-on-surface"><?= htmlspecialchars(($a['nombre'] ?? '') . ' ' . ($a['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex items-center gap-0.5 text-amber-600 text-sm font-bold"><?= number_format((float)($a['calificacion_promedio'] ?? 0), 1) ?> <span class="material-symbols-outlined text-[14px]">star</span></span>
                                </td>
                                <td class="px-4 py-2.5 text-center text-xs text-secondary"><?= (int)($a['total_resenas'] ?? 0) ?></td>
                                <td class="px-4 py-2.5 text-center text-sm font-semibold text-primary"><?= (int)($a['total_ventas'] ?? 0) ?></td>
                                <td class="px-4 py-2.5 text-center text-xs text-secondary"><?= (int)($a['total_productos'] ?? 0) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="px-6 py-5 border-b border-outline-muted flex items-center gap-3">
            <span class="material-symbols-outlined text-primary">trending_up</span>
            <h3 class="font-headline-sm text-headline-sm text-primary">Crecimiento Mensual</h3>
            <span class="bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full"><?= count($crecimiento) ?> meses</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-surface-container-low/50">
                    <tr>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs">Mes</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Usuarios</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Productos</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-center">Pedidos</th>
                        <th class="px-4 py-2.5 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-xs text-right">Ingresos</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php if (count($crecimiento) === 0): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-secondary text-sm">
                                <span class="material-symbols-outlined text-[32px] opacity-30 block mb-1">trending_up</span>
                                Sin datos de crecimiento
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($crecimiento as $c): ?>
                            <tr class="table-row-hover">
                                <td class="px-4 py-2.5 text-sm font-semibold text-on-surface"><?= htmlspecialchars($c['mes'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="px-4 py-2.5 text-sm text-center text-on-surface"><?= (int)($c['nuevos_usuarios'] ?? 0) ?></td>
                                <td class="px-4 py-2.5 text-sm text-center text-on-surface"><?= (int)($c['nuevos_productos'] ?? 0) ?></td>
                                <td class="px-4 py-2.5 text-sm text-center text-on-surface"><?= (int)($c['nuevos_pedidos'] ?? 0) ?></td>
                                <td class="px-4 py-2.5 text-sm text-right font-semibold text-primary">B/.<?= number_format((float)($c['ingresos'] ?? 0), 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var chartColors = {
        primary: '#11663C',
        primaryDim: '#aacec3',
        green: '#2e7d32',
        amber: '#e6a700',
        red: '#dc2626',
        blue: '#0288d1',
        purple: '#7b1fa2',
        orange: '#f97316',
        teal: '#0d9488',
        pink: '#d63384'
    };

    // 1. Crecimiento de Usuarios (barra + línea)
    var usuariosMesLabels = <?= json_encode(array_map(function($u) { return $u['mes'] ?? ''; }, $usuarios_mes), JSON_UNESCAPED_UNICODE) ?>;
    var usuariosMesData = <?= json_encode(array_map(function($u) { return (int)($u['total'] ?? 0); }, $usuarios_mes)) ?>;
    var usuariosConsData = <?= json_encode(array_map(function($u) { return (int)($u['consumidores'] ?? 0); }, $usuarios_mes)) ?>;
    var usuariosProdData = <?= json_encode(array_map(function($u) { return (int)($u['productores'] ?? 0); }, $usuarios_mes)) ?>;
    var usuariosLogData = <?= json_encode(array_map(function($u) { return (int)($u['logistas'] ?? 0); }, $usuarios_mes)) ?>;

    var ctx1 = document.getElementById('usuariosMesChart');
    if (ctx1 && usuariosMesLabels.length > 0) {
        new Chart(ctx1, {
            type: 'bar',
            data: {
                labels: usuariosMesLabels,
                datasets: [
                    { label: 'Consumidores', data: usuariosConsData, backgroundColor: '#11663C', borderRadius: 3 },
                    { label: 'Productores', data: usuariosProdData, backgroundColor: '#7b1fa2', borderRadius: 3 },
                    { label: 'Logística', data: usuariosLogData, backgroundColor: '#0288d1', borderRadius: 3 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true, scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' } } },
                    y: { stacked: true, grid: { color: 'rgba(113,121,118,0.1)' }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' } } }
                },
                plugins: { legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } } }
            }
        });
    }

    // 2. Ingresos Mensuales (área)
    var ingresosLabels = <?= json_encode(array_map(function($i) { return $i['mes'] ?? ''; }, $ingresos_mes), JSON_UNESCAPED_UNICODE) ?>;
    var ingresosData = <?= json_encode(array_map(function($i) { return (float)($i['ingresos'] ?? 0); }, $ingresos_mes)) ?>;
    var comisionData = <?= json_encode(array_map(function($i) { return (float)($i['comision'] ?? 0); }, $ingresos_mes)) ?>;

    var ctx2 = document.getElementById('ingresosMesChart');
    if (ctx2 && ingresosLabels.length > 0) {
        new Chart(ctx2, {
            type: 'line',
            data: {
                labels: ingresosLabels,
                datasets: [
                    { label: 'Ingresos', data: ingresosData, borderColor: '#11663C', backgroundColor: 'rgba(17,102,60,0.1)', fill: true, tension: 0.3, pointRadius: 3 },
                    { label: 'Comisión', data: comisionData, borderColor: '#7b1fa2', backgroundColor: 'rgba(123,31,162,0.1)', fill: true, tension: 0.3, pointRadius: 3, borderDash: [5,3] }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true,
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' } } },
                    y: { grid: { color: 'rgba(113,121,118,0.1)' }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' }, callback: function(v) { return 'B/.' + v; } } }
                },
                plugins: { legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } } }
            }
        });
    }

    // 3. Usuarios por Rol (donut)
    var ctx3 = document.getElementById('usuariosRolChart');
    if (ctx3) {
        var rolLabels = <?= json_encode(array_map(function($r) { return $r['rol'] ?? ''; }, $usuarios_rol), JSON_UNESCAPED_UNICODE) ?>;
        var rolData = <?= json_encode(array_map(function($r) { return (int)($r['cantidad'] ?? 0); }, $usuarios_rol)) ?>;
        new Chart(ctx3, {
            type: 'doughnut',
            data: {
                labels: rolLabels,
                datasets: [{ data: rolData, backgroundColor: ['#11663C', '#7b1fa2', '#0288d1', '#e6a700'], borderWidth: 0 }]
            },
            options: {
                responsive: true, maintainAspectRatio: true, cutout: '60%',
                plugins: { legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } } }
            }
        });
    }

    // 4. Productos por Estado (donut)
    var ctx4 = document.getElementById('productosEstadoChart');
    if (ctx4) {
        var peLabels = <?= json_encode(array_map(function($p) { return $p['estado'] ?? ''; }, $productos_estado), JSON_UNESCAPED_UNICODE) ?>;
        var peData = <?= json_encode(array_map(function($p) { return (int)($p['cantidad'] ?? 0); }, $productos_estado)) ?>;
        new Chart(ctx4, {
            type: 'doughnut',
            data: {
                labels: peLabels,
                datasets: [{ data: peData, backgroundColor: ['#2e7d32', '#e6a700', '#dc2626', '#9ca3af'], borderWidth: 0 }]
            },
            options: {
                responsive: true, maintainAspectRatio: true, cutout: '60%',
                plugins: { legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } } }
            }
        });
    }

    // 5. Pedidos por Estado (donut)
    var ctx5 = document.getElementById('pedidosEstadoChart');
    if (ctx5) {
        var pedLabels = <?= json_encode(array_map(function($p) { return $p['estado'] ?? ''; }, $pedidos_estado), JSON_UNESCAPED_UNICODE) ?>;
        var pedData = <?= json_encode(array_map(function($p) { return (int)($p['cantidad'] ?? 0); }, $pedidos_estado)) ?>;
        var estadoColors = { pendiente: '#e6a700', en_preparacion: '#0288d1', en_transito: '#7b1fa2', entregado: '#2e7d32', cancelado: '#dc2626' };
        var colors = pedLabels.map(function(l) { return estadoColors[l.trim()] || '#9ca3af'; });
        new Chart(ctx5, {
            type: 'doughnut',
            data: {
                labels: pedLabels,
                datasets: [{ data: pedData, backgroundColor: colors, borderWidth: 0 }]
            },
            options: {
                responsive: true, maintainAspectRatio: true, cutout: '60%',
                plugins: { legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } } }
            }
        });
    }

    // 6. Productos por Categoría (barra horizontal)
    var ctx6 = document.getElementById('productosCategoriaChart');
    if (ctx6) {
        var catLabels = <?= json_encode(array_map(function($c) { return $c['categoria'] ?? ''; }, $productos_categoria), JSON_UNESCAPED_UNICODE) ?>;
        var catData = <?= json_encode(array_map(function($c) { return (int)($c['cantidad'] ?? 0); }, $productos_categoria)) ?>;
        var catColors = catLabels.map(function(_, i) { var pal = ['#11663C','#0288d1','#7b1fa2','#e6a700','#f97316','#0d9488','#d63384','#dc2626','#2e7d32','#6366f1']; return pal[i % pal.length]; });
        new Chart(ctx6, {
            type: 'bar',
            data: {
                labels: catLabels,
                datasets: [{ label: 'Productos', data: catData, backgroundColor: catColors, borderRadius: 4 }]
            },
            options: {
                responsive: true, maintainAspectRatio: true, indexAxis: 'y',
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' } } },
                    y: { grid: { display: false }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' } } }
                },
                plugins: { legend: { display: false } }
            }
        });
    }

    // 7. Distribución de Fondos (barra horizontal apilada)
    var ctx7 = document.getElementById('distribucionFondosChart');
    if (ctx7) {
        var d = <?= json_encode($distribucion) ?>;
        var netoProductores = d.productos - d.comision;
        new Chart(ctx7, {
            type: 'bar',
            data: {
                labels: ['Distribución de cada B/.1.00'],
                datasets: [
                    { label: 'Productores', data: [netoProductores], backgroundColor: '#2e7d32', borderRadius: 4 },
                    { label: 'Logística', data: [d.logistica], backgroundColor: '#0288d1', borderRadius: 4 },
                    { label: 'Comisión DACHI', data: [d.comision], backgroundColor: '#7b1fa2', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true, indexAxis: 'y',
                scales: {
                    x: { stacked: true, grid: { display: false }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' }, callback: function(v) { return 'B/.' + v; } } },
                    y: { stacked: true, grid: { display: false }, ticks: { font: { size: 10, family: 'Plus Jakarta Sans' } } }
                },
                plugins: { legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } } }
            }
        });
    }

    // 8. Tendencia Calificaciones (línea)
    var ctx8 = document.getElementById('tendenciaCalifChart');
    if (ctx8) {
        var tcLabels = <?= json_encode(array_map(function($t) { return $t['mes'] ?? ''; }, $tendencia_calif), JSON_UNESCAPED_UNICODE) ?>;
        var tcData = <?= json_encode(array_map(function($t) { return (float)($t['promedio'] ?? 0); }, $tendencia_calif)) ?>;
        var tcCount = <?= json_encode(array_map(function($t) { return (int)($t['total'] ?? 0); }, $tendencia_calif)) ?>;
        new Chart(ctx8, {
            type: 'line',
            data: {
                labels: tcLabels,
                datasets: [
                    { label: 'Promedio', data: tcData, borderColor: '#11663C', backgroundColor: 'rgba(17,102,60,0.08)', fill: true, tension: 0.3, pointRadius: 4, pointBackgroundColor: '#11663C' }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: true,
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' } } },
                    y: { min: 0, max: 5, grid: { color: 'rgba(113,121,118,0.1)' }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' }, stepSize: 1 } }
                },
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 12, usePointStyle: true, font: { size: 10, family: 'Plus Jakarta Sans' } } },
                    tooltip: { callbacks: { afterLabel: function(ctx) { var i = ctx.dataIndex; return 'Reseñas: ' + (tcCount[i] || 0); } } }
                }
            }
        });
    }

    // 9. Pedidos por Día (barra)
    var ctx9 = document.getElementById('pedidosDiaChart');
    if (ctx9) {
        var pdLabels = <?= json_encode(array_map(function($d) { return $d['dia'] ?? ''; }, $pedidos_dia), JSON_UNESCAPED_UNICODE) ?>;
        var pdCount = <?= json_encode(array_map(function($d) { return (int)($d['cantidad'] ?? 0); }, $pedidos_dia)) ?>;
        var pdTotal = <?= json_encode(array_map(function($d) { return (float)($d['total'] ?? 0); }, $pedidos_dia)) ?>;
        new Chart(ctx9, {
            type: 'bar',
            data: {
                labels: pdLabels,
                datasets: [{
                    label: 'Pedidos',
                    data: pdCount,
                    backgroundColor: '#11663C',
                    borderRadius: 3
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: true,
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' }, maxTicksLimit: 15 } },
                    y: { grid: { color: 'rgba(113,121,118,0.1)' }, ticks: { font: { size: 9, family: 'Plus Jakarta Sans' } } }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { afterLabel: function(ctx) { var i = ctx.dataIndex; return 'Total: B/.' + (pdTotal[i] || 0).toFixed(2); } } }
                }
            }
        });
    }
});
</script>
