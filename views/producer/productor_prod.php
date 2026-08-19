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
$errorMessage = '';
$categories = [];

$categoryResult = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
if ($categoryResult) {
    while ($category = $categoryResult->fetch_assoc()) {
        $categories[] = $category;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_producto'])) {
    $idProducto = (int)($_POST['id_producto'] ?? 0);
    $idUsuario = (int)($usuarioActual['id'] ?? 0);
    if ($idProducto > 0 && $idUsuario > 0) {
        $stmt = $conn->prepare("DELETE FROM productos WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('ii', $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
    header('Location: productor_prod.php?success=Producto+eliminado+correctamente');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_estado_producto'])) {
    $idProducto = (int)($_POST['id_producto'] ?? 0);
    $estadoNuevo = (int)($_POST['nuevo_estado'] ?? 1);
    $idUsuario = (int)($usuarioActual['id'] ?? 0);
    if ($idProducto > 0 && $idUsuario > 0) {
        $stmt = $conn->prepare("UPDATE productos SET estado = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('iii', $estadoNuevo, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
    header('Location: productor_prod.php?success=' . ($estadoNuevo === 1 ? 'Producto+activado+correctamente' : 'Producto+desactivado+correctamente'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reenviar_aprobacion'])) {
    $idProducto = (int)($_POST['id_producto'] ?? 0);
    $idUsuario = (int)($usuarioActual['id'] ?? 0);
    if ($idProducto > 0 && $idUsuario > 0) {
        $stmt = $conn->prepare(
            "UPDATE productos SET estado_aprobacion = 'pendiente', motivo_rechazo = NULL
             WHERE id = ? AND id_usuario = ?"
        );
        $stmt->bind_param('ii', $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();

        require_once __DIR__ . '/../../app/Services/NotificacionProductoService.php';
        $notifSvc = new NotificacionProductoService($conn);
        $nombreProd = '';
        $stmtN = $conn->prepare("SELECT nombre FROM productos WHERE id = ?");
        $stmtN->bind_param('i', $idProducto);
        $stmtN->execute();
        $fN = $stmtN->get_result()->fetch_assoc();
        $stmtN->close();
        $nombreProd = $fN['nombre'] ?? '';
        if ($nombreProd !== '') {
            $notifSvc->notificarProductoCreado($idProducto, $idUsuario, $nombreProd);
        }
    }
    $conn->close();
    header('Location: productor_prod.php?success=Producto+reenviado+para+aprobación');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_descuento'])) {
    $idProducto = (int)($_POST['id_producto'] ?? 0);
    $descuento = (float)($_POST['descuento'] ?? 0);
    $idUsuario = (int)($usuarioActual['id'] ?? 0);
    if ($descuento < 0) $descuento = 0;
    if ($descuento > 100) $descuento = 100;
    if ($idProducto > 0 && $idUsuario > 0) {
        $stmt = $conn->prepare("UPDATE productos SET descuento = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('dii', $descuento, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
    header('Location: productor_prod.php?success=' . ($descuento > 0 ? 'Descuento+actualizado+correctamente' : 'Descuento+eliminado+correctamente'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_producto'])) {
    $idProducto = (int)($_POST['id_producto'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    $unidadVendida = trim($_POST['unidad_vendida'] ?? '');
    $estado = isset($_POST['estado']) && $_POST['estado'] === '0' ? 0 : 1;
    $idUsuario = (int)($usuarioActual['id'] ?? 0);

    if ($nombre !== '' && $idProducto > 0 && $idUsuario > 0 && $unidadVendida !== '') {
        $stmt = $conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, cantidad = ?, unidad_vendida = ?, estado = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('ssdisiii', $nombre, $descripcion, $precio, $cantidad, $unidadVendida, $estado, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }
    $conn->close();
    header('Location: productor_prod.php?success=Producto+actualizado+correctamente');
    exit;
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
</style>

<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Productos</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Mis Productos</h2>
        <p class="text-body-sm text-secondary mt-1">Administra el catálogo de productos de <span class="font-semibold text-on-surface"><?= htmlspecialchars(($contexto['usuario']['nombre'] ?? 'Productor') . ' ' . ($contexto['usuario']['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></p>
    </div>
    <a href="productor_prod_nuevo.php" class="inline-flex items-center justify-center px-5 py-2.5 bg-primary text-white rounded-full font-semibold hover:bg-primary-dark transition-all gap-2 shadow-sm active:scale-[0.97]">
        <span class="material-symbols-outlined text-[20px]">add</span>
        Agregar Producto
    </a>
</div>

<?php if ($successMessage): ?>
    <div class="mb-6 rounded-2xl border border-success-badge-bg bg-success-badge-bg/30 px-4 py-3 text-sm text-on-primary-container"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></div>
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

<form method="get" action="productor.php?accion=productos" class="mb-stack-md">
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
        <button type="submit" class="px-6 py-2.5 bg-primary text-white rounded-full font-semibold hover:bg-primary-dark transition-colors flex items-center gap-2">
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
                <thead class="bg-primary/10">
                    <tr>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase">Imagen</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase">Código</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase">Producto</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase">Categoría</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase">Precio</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase text-center">Descuento</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase">Stock</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase text-center">Estado</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-primary tracking-wider uppercase text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php foreach ($productos as $producto): ?>
                        <?php $cantidadProd = (int) ($producto['cantidad'] ?? 0); ?>
                        <?php $stockLabel = $cantidadProd <= 0 ? 'Agotado' : ($cantidadProd <= 10 ? 'Bajo stock' : 'Disponible'); ?>
                        <?php
                        $stockClase = $stockLabel === 'Agotado' ? 'estado-rechazado' : ($stockLabel === 'Bajo stock' ? 'estado-pendiente' : 'estado-aprobado');
                        $aprobacion = strtolower(trim((string)($producto['estado_aprobacion'] ?? 'aprobado')));
                        $aprobLabel = $aprobacion === 'pendiente' ? 'Pendiente' : ($aprobacion === 'rechazado' ? 'Rechazado' : 'Aprobado');
                        $aprobClase = $aprobacion === 'pendiente' ? 'estado-pendiente' : ($aprobacion === 'rechazado' ? 'estado-rechazado' : 'badge-aprobado');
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
                            <td class="px-6 py-stack-md font-label-bold text-label-bold text-on-surface">$<?= number_format((float) ($producto['precio'] ?? 0), 2, ',', '.') ?></td>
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
                                <span class="estado-badge <?= $stockClase ?>"><?= $stockLabel ?></span>
                                <span class="block text-label-sm text-secondary mt-1"><?= $cantidadProd ?> <?= htmlspecialchars($producto['unidad_vendida'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <div class="flex flex-col items-center gap-1">
                                    <span class="estado-badge <?= (int)($producto['estado'] ?? 0) === 1 ? 'badge-activo' : 'estado-inactivo' ?>">
                                        <?= (int)($producto['estado'] ?? 0) === 1 ? 'Activo' : 'Inactivo' ?>
                                    </span>
                                    <span class="estado-badge <?= $aprobClase ?>"><?= $aprobLabel ?></span>
                                    <?php if ($aprobacion === 'rechazado'): ?>
                                        <form method="POST" action="productor.php?accion=productos" class="mt-1">
                                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id'] ?>">
                                            <button type="submit" name="reenviar_aprobacion"
                                                class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-primary font-label-bold text-label-sm hover:bg-primary/10 transition-all" title="Reenviar a aprobación">
                                                <span class="material-symbols-outlined text-[14px]">send</span>
                                                Reenviar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <div class="grid grid-cols-2 gap-1.5">
                                    <button onclick='event.stopPropagation();openDetailsModal(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="w-full px-2 py-1.5 rounded-lg bg-surface-container text-secondary font-label-bold text-label-sm hover:bg-primary hover:text-white transition-all inline-flex items-center justify-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">search</span>
                                        Ver
                                    </button>
                                    <button onclick='event.stopPropagation();openEditModal(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="w-full px-2 py-1.5 rounded-lg bg-surface-container text-secondary font-label-bold text-label-sm hover:bg-primary hover:text-white transition-all inline-flex items-center justify-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">edit</span>
                                        Editar
                                    </button>
                                    <?php if ((int)($producto['estado'] ?? 0) === 1): ?>
                                        <button type="button" onclick='event.stopPropagation();openDesactivarConfirm(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                            class="w-full px-2 py-1.5 rounded-lg text-muted font-label-bold text-label-sm hover:bg-surface-container-low transition-all inline-flex items-center justify-center gap-1" title="Desactivar">
                                            <span class="material-symbols-outlined text-[16px]">visibility_off</span>
                                            Desactivar
                                        </button>
                                    <?php else: ?>
                                        <form method="POST" action="productor.php?accion=productos" class="flex">
                                            <input type="hidden" name="id_producto" value="<?= (int)$producto['id'] ?>">
                                            <input type="hidden" name="nuevo_estado" value="1">
                                            <button type="submit" name="toggle_estado_producto"
                                                class="flex-1 px-2 py-1.5 rounded-lg text-primary font-label-bold text-label-sm hover:bg-primary/10 transition-all inline-flex items-center justify-center gap-1" title="Activar">
                                                <span class="material-symbols-outlined text-[16px]">visibility</span>
                                                Activar
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <button type="button"
                                        onclick='event.stopPropagation();openDeleteConfirm(<?= json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="w-full px-2 py-1.5 rounded-lg text-error font-label-bold text-label-sm hover:bg-error-container/20 transition-all inline-flex items-center justify-center gap-1" title="Eliminar">
                                        <span class="material-symbols-outlined text-[16px]">delete</span>
                                        Eliminar
                                    </button>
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