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

$successMessage = $_GET['success'] ?? '';
$successTipo = $_GET['tipo'] ?? '';
$errorMessage = '';
$categories = [];

$categoryResult = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
if ($categoryResult) {
    while ($category = $categoryResult->fetch_assoc()) {
        $categories[] = $category;
    }
}

$pageTitle = 'Mis Productos';

$contexto = obtenerContextoProductor($conn, $usuarioActual);
$conn->close();

// --- Filtros de la tabla (solo presentación) ---
$fBusqueda = trim($_GET['busqueda'] ?? '');
$fEstado = $_GET['estado'] ?? '';
$fCategoria = $_GET['categoria'] ?? '';

$productos = $contexto['productos'];
if ($fBusqueda !== '') {
    $productos = array_values(array_filter($productos, function ($p) use ($fBusqueda) {
        return stripos((string)($p['nombre'] ?? ''), $fBusqueda) !== false
            || stripos((string)($p['codigo'] ?? ''), $fBusqueda) !== false;
    }));
}
if ($fEstado === 'activo') {
    $productos = array_values(array_filter($productos, fn($p) => (int)($p['estado'] ?? 0) === 1));
} elseif ($fEstado === 'inactivo') {
    $productos = array_values(array_filter($productos, fn($p) => (int)($p['estado'] ?? 0) === 0));
}
if ($fCategoria !== '') {
    $productos = array_values(array_filter($productos, fn($p) => (string)($p['id_categoria'] ?? '') === $fCategoria));
}
usort($productos, function ($a, $b) {
    $peso = function ($p) {
        if (strtolower(trim((string)($p['estado_aprobacion'] ?? ''))) === 'rechazado') {
            return 2;
        }
        return (int)($p['estado'] ?? 0) === 0 ? 1 : 0;
    };
    return $peso($a) <=> $peso($b);
});

$totalProductos = (int) $contexto['totalProductos'];
$activos = count(array_filter($contexto['productos'], fn($p) => (int)($p['estado'] ?? 0) === 1));
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<style>
    input[type=number]::-webkit-inner-spin-button,
    input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
    input[type=number] { -moz-appearance: textfield; }

    .estado-badge { min-width: 92px; justify-content: center; }
    .badge-activo { background: #E8F2EA; color: #1a3c34; }
    .badge-aprobado { background: #dbeafe; color: #1d4ed8; }
    html.dark .badge-activo { background: rgba(197, 234, 223, 0.18); color: #c5eadf; }
    html.dark .badge-aprobado { background: rgba(147, 197, 253, 0.18); color: #93c5fd; }

    :root {
        --navy-dark:#122943;
        --gold-light:#f7edcf;
        --green:#2f8f5b;
        --green-light:#e5f5ec;
        --amber:#c98a12;
        --amber-light:#fbf0dc;
        --blue:#2e6ea6;
        --blue-light:#e7f1fa;
        --red:#c23b3b;
        --red-light:#fbe9e9;
        --gray-light:#eef0f2;
    }

    .pill { display:inline-block; padding:5px 12px; border-radius:20px; font-size:12.5px; font-weight:700; }
    .pill-gray { background:var(--gray-light); color:#555; }
    .pill-green { background:var(--green-light); color:var(--green); }
    .pill-amber { background:var(--amber-light); color:var(--amber); }
    .pill-blue { background:var(--blue-light); color:var(--blue); }
    .pill-red { background:var(--red-light); color:var(--red); }

    .actions { display:flex; gap:6px; align-items:center; justify-content:center; }

    .action-btn {
        display:flex; flex-direction:column; align-items:center; justify-content:center;
        width:46px; height:42px;
        border-radius:9px;
        border:1.5px solid transparent;
        background:var(--gray-light);
        color:#3a3a3a;
        cursor:pointer;
        font-size:10px;
        font-weight:700;
        line-height:1.1;
        gap:2px;
        transition:transform .08s ease, box-shadow .12s ease, background .12s ease, color .12s ease, border-color .12s ease;
    }
    .action-btn:hover { transform:translateY(-2px); box-shadow:0 3px 8px rgba(0,0,0,.12); }
    .action-btn:active { transform:translateY(0); }
    .action-btn svg { width:17px; height:17px; }

    .action-btn.ver { background:var(--blue-light); color:var(--blue); border-color:#cfe1f2; }
    .action-btn.editar { background:var(--gold-light); color:#8a6d0f; border-color:#eddca0; }
    .action-btn.estado-on { background:var(--green-light); color:var(--green); border-color:#cdeadb; }
    .action-btn.estado-off { background:var(--gray-light); color:#6b7280; border-color:#dcdfe3; }
    .action-btn.eliminar { background:var(--red-light); color:var(--red); border-color:#f3cccc; }

    .action-btn.ver:hover       { background:var(--blue);  color:#fff; border-color:var(--blue); }
    .action-btn.editar:hover    { background:#c9a227;      color:#fff; border-color:#c9a227; }
    .action-btn.estado-on:hover { background:var(--green); color:#fff; border-color:var(--green); }
    .action-btn.estado-off:hover{ background:#6b7280;      color:#fff; border-color:#6b7280; }
    .action-btn.eliminar:hover  { background:var(--red);   color:#fff; border-color:var(--red); }

    .action-wrap { position:relative; }
    .tooltip {
        position:absolute; bottom:calc(100% + 8px); left:50%; transform:translateX(-50%);
        background:var(--navy-dark); color:#fff; font-size:12px; font-weight:500;
        padding:6px 10px; border-radius:6px; white-space:nowrap;
        opacity:0; pointer-events:none; transition:opacity .12s ease;
        z-index:5;
    }
    .tooltip::after {
        content:""; position:absolute; top:100%; left:50%; transform:translateX(-50%);
        border:5px solid transparent; border-top-color:var(--navy-dark);
    }
    .action-wrap:hover .tooltip, .action-wrap:focus-within .tooltip { opacity:1; }

    html.dark .pill-gray { background:rgba(238,240,242,.15); color:#c3c9cf; }
    html.dark .pill-green { background:rgba(47,143,91,.22); color:#7fd4a4; }
    html.dark .pill-amber { background:rgba(201,138,18,.22); color:#ecc06a; }
    html.dark .pill-blue { background:rgba(46,110,166,.25); color:#8ec2ee; }
    html.dark .pill-red { background:rgba(194,59,59,.22); color:#f0a3a3; }
    html.dark .action-btn.ver { background:rgba(46,110,166,.22); color:#8ec2ee; border-color:rgba(142,194,238,.35); }
    html.dark .action-btn.editar { background:rgba(201,162,39,.18); color:#dfc26a; border-color:rgba(223,194,106,.35); }
    html.dark .action-btn.estado-on { background:rgba(47,143,91,.20); color:#7fd4a4; border-color:rgba(127,212,164,.35); }
    html.dark .action-btn.estado-off { background:rgba(107,114,128,.20); color:#b6bcc4; border-color:rgba(182,188,196,.3); }
    html.dark .action-btn.eliminar { background:rgba(194,59,59,.20); color:#f0a3a3; border-color:rgba(240,163,163,.35); }

    html.dark .bg-lime-100 { background-color:rgba(163,230,53,.12); }
    html.dark .border-lime-400 { border-color:rgba(163,230,53,.4); }
    html.dark .text-lime-900 { color:#d9f99d; }
    html.dark .text-lime-700 { color:#c8ec6b; }
</style>

<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Productos</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Mis Productos</h2>
        <p class="text-body-sm text-secondary mt-1">Administra el catálogo de productos de <span class="font-semibold text-on-surface"><?= htmlspecialchars(($contexto['usuario']['nombre'] ?? 'Productor') . ' ' . ($contexto['usuario']['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></p>
    </div>
    <a href="productor.php?accion=nuevo_producto" class="inline-flex items-center justify-center px-5 py-2.5 bg-primary text-white rounded-full font-semibold hover:bg-primary-dark transition-all gap-2 shadow-sm active:scale-[0.97]">
        <span class="material-symbols-outlined text-[20px]">add</span>
        Agregar Producto
    </a>
</div>

<?php if ($successMessage): ?>
    <?php if ($successTipo === 'creado'): ?>
        <div class="mb-6 rounded-2xl border border-amber-400 bg-amber-50 px-4 py-3 flex items-start gap-2">
            <span class="material-symbols-outlined text-[20px] text-amber-600 flex-none">hourglass_top</span>
            <p class="text-sm text-amber-900">Tu producto se registró correctamente y está en espera de aprobación por parte del administrador. Aparecerá en el catálogo una vez sea aprobado.</p>
        </div>
    <?php elseif ($successTipo === 'reenviado'): ?>
        <div class="mb-6 rounded-2xl border border-amber-400 bg-amber-50 px-4 py-3 flex items-start gap-2">
            <span class="material-symbols-outlined text-[20px] text-amber-600 flex-none">hourglass_top</span>
            <p class="text-sm text-amber-900">Tu producto fue reenviado para aprobación y está pendiente de revisión por parte del administrador. Aparecerá en el catálogo una vez sea aprobado.</p>
        </div>
    <?php elseif ($successTipo === 'eliminado'): ?>
        <div class="mb-6 rounded-2xl border border-lime-400 bg-lime-100 px-4 py-3 flex items-start gap-2">
            <span class="material-symbols-outlined text-[20px] text-lime-700 flex-none">delete</span>
            <p class="text-sm text-lime-900"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php else: ?>
        <div class="mb-6 rounded-2xl border border-success-badge-bg bg-success-badge-bg/30 px-4 py-3 text-sm text-on-primary-container"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
<?php endif; ?>
<?php if ($errorMessage): ?>
    <div class="mb-6 rounded-2xl border border-error-container bg-error-container px-4 py-3 text-sm text-on-error-container"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #11663C;">
        <div class="w-10 h-10 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-4">
            <span class="material-symbols-outlined font-bold">inventory_2</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Productos</p>
        <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= $totalProductos ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #2e7d32;">
        <div class="w-10 h-10 rounded-2xl bg-green-50 flex items-center justify-center text-green-700 mb-4">
            <span class="material-symbols-outlined font-bold">check_circle</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Activos</p>
        <h2 class="font-headline-md text-headline-md font-bold text-green-700 mt-1"><?= $activos ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #b45309;">
        <div class="w-10 h-10 rounded-2xl bg-amber-50 flex items-center justify-center text-amber-700 mb-4">
            <span class="material-symbols-outlined font-bold">priority_high</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Stock bajo</p>
        <h2 class="font-headline-md text-headline-md font-bold text-amber-700 mt-1"><?= (int) $contexto['stockBajo'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #ba1a1a;">
        <div class="w-10 h-10 rounded-2xl bg-error-container flex items-center justify-center text-error mb-4">
            <span class="material-symbols-outlined font-bold">block</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Agotados</p>
        <h2 class="font-headline-md text-headline-md font-bold text-error mt-1"><?= (int) $contexto['agotados'] ?></h2>
    </div>
</div>

<form method="get" action="productor.php" class="mb-stack-md">
    <input type="hidden" name="accion" value="productos" />
    <div class="flex flex-wrap gap-3 items-end">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
            <input type="search" name="busqueda" value="<?= htmlspecialchars($fBusqueda, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Buscar por nombre o código..."
                class="w-full pl-11 pr-4 py-2.5 rounded-full border border-outline-variant bg-surface-container text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-surface-lowest transition-all" />
        </div>
        <select name="estado"
            class="px-4 py-2.5 rounded-full border border-outline-variant bg-surface-container text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-surface-lowest transition-all min-w-[150px]">
            <option value="">Todos los estados</option>
            <option value="activo" <?= $fEstado === 'activo' ? 'selected' : '' ?>>Activo</option>
            <option value="inactivo" <?= $fEstado === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
        </select>
        <select name="categoria"
            class="px-4 py-2.5 rounded-full border border-outline-variant bg-surface-container text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-surface-lowest transition-all min-w-[170px]">
            <option value="">Todas las categorías</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= $fCategoria === (string)$cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-6 py-2.5 bg-neutral-800 text-white rounded-full font-semibold hover:bg-neutral-700 transition-colors flex items-center gap-2">
            <span class="material-symbols-outlined">search</span>
            Filtrar
        </button>
        <?php if ($fBusqueda !== '' || $fEstado !== '' || $fCategoria !== ''): ?>
            <a href="productor.php?accion=productos" class="px-4 py-2.5 rounded-full border border-outline-variant text-muted hover:bg-surface-container-low transition-colors flex items-center gap-1">
                <span class="material-symbols-outlined text-[18px]">close</span>
                Limpiar
            </a>
        <?php endif; ?>
    </div>
</form>

<?php if (count($productos) === 0): ?>
    <div class="bg-surface-lowest botanical-shadow rounded-2xl border border-outline-muted p-12 text-center">
        <span class="material-symbols-outlined text-[64px] text-outline/40">inventory_2</span>
        <h2 class="text-lg font-semibold text-muted mt-4">No hay productos</h2>
        <p class="text-sm text-muted/60 mt-1"><?= $fBusqueda !== '' || $fEstado !== '' || $fCategoria !== '' ? 'Ningún producto coincide con los filtros aplicados.' : 'Publica tu primer producto con el botón "Agregar Producto".' ?></p>
    </div>
<?php else: ?>
    <div class="bg-surface-lowest botanical-shadow rounded-2xl overflow-hidden border border-outline-muted">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-primary">
                    <tr>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase">Imagen</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase">Código</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase">Producto</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase">Categoría</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase">Precio</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase text-center">Descuento</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase">Stock</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase text-center">Estado</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-white tracking-wider uppercase text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php foreach ($productos as $producto): ?>
                        <?php $cantidadProd = (int) ($producto['cantidad'] ?? 0); ?>
                        <?php $stockLabel = $cantidadProd <= 0 ? 'Agotado' : ($cantidadProd <= 10 ? 'Bajo stock' : 'Disponible'); ?>
                        <?php
                        $stockClase = $stockLabel === 'Agotado' ? 'pill-red' : ($stockLabel === 'Bajo stock' ? 'pill-amber' : 'pill-green');
                        $aprobacion = strtolower(trim((string)($producto['estado_aprobacion'] ?? 'aprobado')));
                        $aprobLabel = $aprobacion === 'pendiente' ? 'Pendiente' : ($aprobacion === 'rechazado' ? 'Rechazado' : 'Aprobado');
                        $aprobClase = $aprobacion === 'pendiente' ? 'pill-amber' : ($aprobacion === 'rechazado' ? 'pill-red' : 'pill-blue');
                        ?>
                        <tr class="group hover:bg-surface transition-colors">
                            <td class="px-6 py-stack-md">
                                <?php if (!empty($producto['imagen'])): ?>
                                    <img src="<?= htmlspecialchars($producto['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-12 h-12 rounded-xl object-cover border border-outline-variant/30 flex-none" />
                                <?php else: ?>
                                    <div class="w-12 h-12 rounded-xl bg-surface-container-low flex items-center justify-center text-muted flex-none">
                                        <span class="material-symbols-outlined text-[20px]">image</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-stack-md">
                                <span class="font-label-bold text-label-bold text-on-surface font-mono"><?= htmlspecialchars($producto['codigo'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="px-6 py-stack-md">
                                <p class="font-label-bold text-label-bold text-on-surface group-hover:text-primary transition-colors"><?= htmlspecialchars($producto['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                <?php if (!empty($producto['estandar_nombre'])): ?>
                                    <p class="text-label-sm text-secondary mt-0.5"><?= htmlspecialchars($producto['estandar_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-stack-md">
                                <?php if (!empty($producto['categoria_nombre'])): ?>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-secondary font-label-sm text-label-sm">
                                        <span class="material-symbols-outlined text-[14px]">category</span>
                                        <?= htmlspecialchars($producto['categoria_nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-secondary text-body-sm">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-stack-md font-label-bold text-label-bold text-on-surface">
                                <?php $descPrecio = (float) ($producto['descuento'] ?? 0); ?>
                                <?php if ($descPrecio > 0): ?>
                                    <?php $precioTienda = round((float) ($producto['precio'] ?? 0) * (1 - $descPrecio / 100), 2); ?>
                                    <span class="block text-error">$<?= number_format($precioTienda, 2, ',', '.') ?></span>
                                    <span class="block text-xs font-normal text-on-surface-variant"><s>$<?= number_format((float) ($producto['precio'] ?? 0), 2, ',', '.') ?></s> &middot; precio en tienda</span>
                                <?php else: ?>
                                    $<?= number_format((float) ($producto['precio'] ?? 0), 2, ',', '.') ?>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <?php $descuentoProd = (float) ($producto['descuento'] ?? 0); ?>
                                <?php if ($descuentoProd > 0): ?>
                                    <span class="estado-badge estado-pendiente inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[12px]">sell</span><?= rtrim(rtrim(number_format($descuentoProd, 2, ',', '.'), '0'), ',') ?>% OFF
                                    </span>
                                    <div class="flex items-center justify-center gap-1 mt-1.5">
                                        <button type="button" onclick='event.stopPropagation();openEditDiscountModal(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            class="px-2 py-1 rounded-lg text-secondary font-label-bold text-label-sm hover:bg-primary/10 hover:text-primary transition-all inline-flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">edit</span>
                                            Editar
                                        </button>
                                        <button type="button" onclick='event.stopPropagation();removerDescuento(<?= (int) $producto['id'] ?>)'
                                            class="px-2 py-1 rounded-lg text-error font-label-bold text-label-sm hover:bg-error-container/20 transition-all inline-flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">close</span>
                                            Quitar
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span class="estado-badge estado-inactivo">No</span>
                                    <button type="button" onclick='event.stopPropagation();openDiscountModal(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-2 py-1 rounded-lg text-secondary font-label-bold text-label-sm hover:bg-primary hover:text-white transition-all inline-flex items-center gap-1 mt-1.5">
                                        <span class="material-symbols-outlined text-[14px]">add</span>
                                        Agregar
                                    </button>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-stack-md">
                                <span class="pill <?= $stockClase ?>"><?= $stockLabel ?></span>
                                <span class="block text-label-sm text-secondary mt-1.5"><?= $cantidadProd ?> <?= htmlspecialchars($producto['unidad_vendida'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span class="pill <?= (int)($producto['estado'] ?? 0) === 1 ? 'pill-green' : 'pill-gray' ?>">
                                        <?= (int)($producto['estado'] ?? 0) === 1 ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                    <span class="pill <?= $aprobClase ?>"><?= $aprobLabel ?></span>
                                    <?php if ($aprobacion === 'rechazado'): ?>
                                        <form method="POST" action="productor.php?accion=productos">
                                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id'] ?>">
                                            <button type="submit" name="reenviar_aprobacion"
                                                class="inline-flex items-center gap-1 px-3 py-1 rounded-full pill-blue font-bold cursor-pointer hover:brightness-95 transition-all" title="Reenviar a aprobación">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:14px;height:14px;"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4 20-7z"/></svg>
                                                Reenviar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <div class="actions justify-center">
                                    <div class="action-wrap">
                                        <button class="action-btn ver" aria-label="Ver producto"
                                            onclick='event.stopPropagation();openDetailsModal(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                            Ver
                                        </button>
                                        <div class="tooltip">Ver detalles del producto</div>
                                    </div>
                                    <div class="action-wrap">
                                        <button class="action-btn editar" aria-label="Editar producto"
                                            onclick='event.stopPropagation();openEditModal(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Editar
                                        </button>
                                        <div class="tooltip">Cambiar datos del producto</div>
                                    </div>
                                    <?php if ((int)($producto['estado'] ?? 0) === 1): ?>
                                        <div class="action-wrap">
                                            <button type="button" class="action-btn estado-on" aria-label="Desactivar producto"
                                                onclick='event.stopPropagation();openDesactivarConfirm(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 7v5"/><path d="M9 4.5A8 8 0 1 0 15 4.5"/></svg>
                                                Apagar
                                            </button>
                                            <div class="tooltip">Ocultar producto de la tienda o catálogo</div>
                                        </div>
                                    <?php else: ?>
                                        <div class="action-wrap">
                                            <form method="POST" action="productor.php?accion=productos">
                                                <input type="hidden" name="id_producto" value="<?= (int)$producto['id'] ?>">
                                                <input type="hidden" name="nuevo_estado" value="1">
                                                <button type="submit" name="toggle_estado_producto" class="action-btn estado-off" aria-label="Activar producto"
                                                    onclick='event.stopPropagation();'>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 8l8 8"/><path d="M16 8l-8 8"/></svg>
                                                    Prender
                                                </button>
                                            </form>
                                            <div class="tooltip">Mostrar producto de nuevo en la tienda o catálogo</div>
                                        </div>
                                    <?php endif; ?>
                                    <div class="action-wrap">
                                        <button type="button" class="action-btn eliminar" aria-label="Eliminar producto"
                                            onclick='event.stopPropagation();openDeleteConfirm(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                            Borrar
                                        </button>
                                        <div class="tooltip">Eliminar producto para siempre</div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-6 flex items-center justify-between border-t border-outline-muted bg-surface-container-low/30">
            <p class="text-body-sm text-secondary">Mostrando <span class="font-semibold text-on-surface"><?= count($productos) ?></span> de <?= $totalProductos ?> productos</p>
        </div>
    </div>
<?php endif; ?>

<!-- MODAL DETALLES PRODUCTO -->
<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="detailsModal">
    <div class="bg-white rounded-[24px] w-full max-w-md max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline-sm text-headline-sm text-primary">Detalle del Producto</h3>
            <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeDetailsModal()"><span class="material-symbols-outlined">close</span></button>
        </div>
        <div id="detailsBody"></div>
    </div>
</div>

<!-- MODAL EDITAR PRODUCTO -->
<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="editProductModal">
    <div class="bg-white rounded-[24px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline-sm text-headline-sm text-primary">Editar Producto</h3>
            <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeEditModal()"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form method="POST" action="productor.php?accion=productos" class="space-y-stack-md">
            <input type="hidden" name="editar_producto" value="1">
            <input type="hidden" name="id_producto" id="editIdProducto">
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Nombre</label>
                <input type="text" name="nombre" id="editNombre" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required />
            </div>
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Descripción</label>
                <textarea name="descripcion" id="editDescripcion" rows="3" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required></textarea>
            </div>
            <div class="grid grid-cols-2 gap-stack-md">
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Precio</label>
                    <input type="number" name="precio" id="editPrecio" min="0" step="0.01" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Unidad de venta</label>
                    <select name="unidad_vendida" id="editUnidad" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required>
                        <option value="">Selecciona</option>
                        <option>Kg</option>
                        <option>lb</option>
                        <option>Docena</option>
                        <option>Unidad</option>
                        <option>Litro</option>
                        <option>Caja</option>
                    </select>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Cantidad</label>
                    <input type="number" name="cantidad" id="editCantidad" min="0" step="1" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Estado</label>
                    <select name="estado" id="editEstado" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]">GUARDAR CAMBIOS</button>
        </form>
    </div>
</div>

<form method="POST" action="productor.php?accion=productos" id="deleteProductForm" class="hidden">
    <input type="hidden" name="eliminar_producto" value="1">
    <input type="hidden" name="id_producto" id="deleteIdProducto">
</form>

<form method="POST" action="productor.php?accion=productos" id="deactivateProductForm" class="hidden">
    <input type="hidden" name="toggle_estado_producto" value="1">
    <input type="hidden" name="id_producto" id="deactivateIdProducto">
    <input type="hidden" name="nuevo_estado" value="0">
</form>

<form method="POST" action="productor.php?accion=productos" id="removeDiscountForm" class="hidden">
    <input type="hidden" name="actualizar_descuento" value="1">
    <input type="hidden" name="id_producto" id="removeDiscountIdProducto">
    <input type="hidden" name="descuento" value="0">
</form>

<!-- MODAL DESCUENTO -->
<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="discountModal">
    <div class="bg-white rounded-[24px] w-full max-w-sm p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline-sm text-headline-sm text-primary" id="discountModalTitle">Agregar Descuento</h3>
            <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeDiscountModal()"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form method="POST" action="productor.php?accion=productos" class="space-y-stack-md" id="discountFormModal">
            <input type="hidden" name="actualizar_descuento" value="1">
            <input type="hidden" name="id_producto" id="discountIdProducto">
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="discountInput">Porcentaje de descuento (%)</label>
                <input type="number" name="descuento" id="discountInput" min="0" max="100" step="0.01" inputmode="decimal" autocomplete="off" required
                    class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" placeholder="Ej. 15" oninput="updateDiscountPreview()" />
                <p class="font-label-sm text-label-sm text-primary mt-1 ml-1 hidden" id="discountPrecioFinal"></p>
            </div>
            <button type="submit" class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]">GUARDAR DESCUENTO</button>
        </form>
    </div>
</div>

<script>
function openDetailsModal(p) {
    const b = document.getElementById('detailsBody');
    const img = p.imagen
        ? '<img src="' + p.imagen + '" class="w-full h-44 rounded-2xl object-cover border border-outline-variant/30 mb-5" alt="' + (p.nombre || '') + '" />'
        : '<div class="w-full h-44 rounded-2xl bg-surface-container-low flex items-center justify-center mb-5"><span class="material-symbols-outlined text-[48px] text-muted">image</span></div>';
    b.innerHTML = img + '<div class="space-y-3">'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Código</span><span class="font-mono text-label-bold text-on-surface">' + (p.codigo || '—') + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Categoría</span><span class="font-label-bold text-label-bold text-on-surface">' + (p.categoria_nombre || '—') + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Referencia</span><span class="font-label-bold text-label-bold text-on-surface">' + (p.estandar_nombre || '—') + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Precio</span><span class="font-label-bold text-label-bold text-primary">$' + Number(p.precio || 0).toFixed(2).replace('.', ',') + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Stock</span><span class="font-label-bold text-label-bold text-on-surface">' + (p.cantidad || 0) + ' ' + (p.unidad_vendida || '') + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Estado</span><span>' + ((Number(p.estado) === 1) ? '<span class="estado-badge badge-activo">Activo</span>' : '<span class="estado-badge estado-inactivo">Inactivo</span>') + '</span></div>'
        + (p.descripcion ? '<div class="pt-3 border-t border-outline-muted"><p class="text-label-sm text-on-surface-variant mb-1">Descripción</p><p class="text-body-sm text-on-surface">' + p.descripcion + '</p></div>' : '')
        + '</div>';
    document.getElementById('detailsModal').classList.remove('hidden');
    document.getElementById('detailsModal').classList.add('flex');
}

function closeDetailsModal() {
    document.getElementById('detailsModal').classList.add('hidden');
    document.getElementById('detailsModal').classList.remove('flex');
}

function openEditModal(p) {
    document.getElementById('editIdProducto').value = p.id;
    document.getElementById('editNombre').value = p.nombre || '';
    document.getElementById('editDescripcion').value = p.descripcion || '';
    document.getElementById('editPrecio').value = p.precio || 0;
    document.getElementById('editCantidad').value = p.cantidad || 0;
    document.getElementById('editUnidad').value = p.unidad_vendida || '';
    document.getElementById('editEstado').value = p.estado ?? 1;
    document.getElementById('editProductModal').classList.remove('hidden');
    document.getElementById('editProductModal').classList.add('flex');
}
function closeEditModal() {
    document.getElementById('editProductModal').classList.add('hidden');
    document.getElementById('editProductModal').classList.remove('flex');
}

let discountPrecioBase = 0;

function updateDiscountPreview() {
    const input = document.getElementById('discountInput');
    const el = document.getElementById('discountPrecioFinal');
    if (!input || !el) return;
    const d = parseFloat(input.value) || 0;
    const p = discountPrecioBase || 0;
    if (d > 0 && p > 0) {
        const dMonto = p * Math.min(d, 100) / 100;
        const fin = p - dMonto;
        el.textContent = 'Descuento de B/ ' + dMonto.toFixed(2) + ' · Precio final: B/ ' + fin.toFixed(2);
        el.classList.remove('hidden');
    } else {
        el.classList.add('hidden');
    }
}

function openDiscountModal(p) {
    document.getElementById('discountModalTitle').textContent = 'Agregar Descuento';
    document.getElementById('discountIdProducto').value = p.id;
    discountPrecioBase = Number(p.precio || 0);
    document.getElementById('discountInput').value = '';
    updateDiscountPreview();
    document.getElementById('discountModal').classList.remove('hidden');
    document.getElementById('discountModal').classList.add('flex');
    setTimeout(function () { document.getElementById('discountInput').focus(); }, 60);
}

function openEditDiscountModal(p) {
    document.getElementById('discountModalTitle').textContent = 'Editar Descuento';
    document.getElementById('discountIdProducto').value = p.id;
    discountPrecioBase = Number(p.precio || 0);
    document.getElementById('discountInput').value = Number(p.descuento || 0);
    updateDiscountPreview();
    document.getElementById('discountModal').classList.remove('hidden');
    document.getElementById('discountModal').classList.add('flex');
    setTimeout(function () { document.getElementById('discountInput').focus(); }, 60);
}

function closeDiscountModal() {
    document.getElementById('discountModal').classList.add('hidden');
    document.getElementById('discountModal').classList.remove('flex');
}

function removerDescuento(id) {
    document.getElementById('removeDiscountIdProducto').value = id;
    document.getElementById('removeDiscountForm').submit();
}

document.getElementById('discountFormModal')?.addEventListener('submit', function (e) {
    const d = parseFloat(document.getElementById('discountInput').value) || 0;
    if (d < 0 || d > 100) {
        e.preventDefault();
        alert('El descuento debe estar entre 0 y 100%.');
    }
});

function openDesactivarConfirm(p) {
    openConfirmModal(
        'Desactivar producto',
        '¿Estás de acuerdo en desactivar el producto "' + (p.nombre || 'Producto') + '" con código ' + (p.codigo || '—') + '? Al desactivarlo dejará de mostrarse en el catálogo, no recibirá nuevos pedidos y podrás reactivarlo cuando quieras.',
        'warning',
        'bg-amber-100 text-amber-700',
        'Sí, desactivar',
        'bg-red-700',
        function () {
            document.getElementById('deactivateIdProducto').value = p.id;
            document.getElementById('deactivateProductForm').submit();
        }
    );
}

function openDeleteConfirm(p) {
    openConfirmModal(
        'Eliminar producto',
        'Se eliminará "' + (p.nombre || 'Producto') + '" de forma permanente. Esta acción no se puede deshacer.',
        'delete',
        'bg-error-container',
        'Eliminar',
        'bg-red-700',
        function () {
            document.getElementById('deleteIdProducto').value = p.id;
            document.getElementById('deleteProductForm').submit();
        }
    );
}

document.addEventListener('click', function(e) {
    const overlay = e.target.closest('.modal-overlay');
    if (overlay && e.target === overlay && overlay.id !== 'confirmModal') {
        overlay.classList.add('hidden');
        overlay.classList.remove('flex');
    }
});
</script>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>