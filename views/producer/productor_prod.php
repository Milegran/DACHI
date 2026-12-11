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
    header('Location: ../../index.php');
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

$pageTitle = 'Mis productos';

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
if ($fEstado === 'pendiente') {
    $productos = array_values(array_filter($productos, fn($p) => strtolower(trim((string)($p['estado_aprobacion'] ?? ''))) === 'pendiente'));
} elseif ($fEstado === 'agotado') {
    $productos = array_values(array_filter($productos, fn($p) => (int)($p['cantidad'] ?? 0) <= 0));
} elseif ($fEstado === 'activo') {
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

<header class="pd-head">
    <div>
        <p class="pd-head-kicker"><span class="material-symbols-outlined">inventory_2</span>Lo que vendes</p>
        <h1>Mis productos</h1>
        <p>Aquí están todos tus productos. Usa los botones de cada uno para cambiar el precio, la cantidad o esconderlo de la tienda.</p>
    </div>
    <a href="productor.php?accion=nuevo_producto" class="pd-btn pd-btn-primario pd-btn-grande">
        <span class="material-symbols-outlined">add</span>Agregar producto
    </a>
</header>

<?php if (empty($contexto['finca_completa'])): ?>
    <div class="pd-aviso pd-aviso-azul">
        <span class="material-symbols-outlined">location_on</span>
        <div class="pd-aviso-txt">
            <strong>Falta la ubicación de tu finca</strong>
            <p>Dinos en qué provincia, distrito y corregimiento produces. Así podemos recoger y entregar tus pedidos.</p>
        </div>
        <button type="button" class="pd-btn pd-btn-primario" onclick="openProfileModal()"><span class="material-symbols-outlined">edit_location_alt</span>Completar ahora</button>
    </div>
<?php endif; ?>

<?php if ($successMessage): ?>
    <?php if ($successTipo === 'creado' || $successTipo === 'reenviado'): ?>
        <div class="pd-aviso pd-aviso-ambar">
            <span class="material-symbols-outlined">hourglass_top</span>
            <div class="pd-aviso-txt">
                <strong><?= $successTipo === 'creado' ? '¡Listo! Tu producto se guardó' : 'Tu producto se envió de nuevo' ?></strong>
                <p>Ahora DACHI lo revisa. Cuando lo aprueben aparecerá en la tienda y te avisaremos.</p>
            </div>
        </div>
    <?php elseif ($successTipo === 'eliminado'): ?>
        <div class="pd-aviso pd-aviso-verde">
            <span class="material-symbols-outlined">delete</span>
            <div class="pd-aviso-txt"><strong><?= pdEsc($successMessage) ?></strong></div>
        </div>
    <?php else: ?>
        <div class="pd-aviso pd-aviso-verde">
            <span class="material-symbols-outlined">check_circle</span>
            <div class="pd-aviso-txt"><strong><?= pdEsc($successMessage) ?></strong></div>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php if ($errorMessage): ?>
    <div class="pd-aviso pd-aviso-rojo">
        <span class="material-symbols-outlined">error</span>
        <div class="pd-aviso-txt"><strong><?= pdEsc($errorMessage) ?></strong></div>
    </div>
<?php endif; ?>

<?php
$conteo = ['' => count($contexto['productos']), 'activo' => 0, 'inactivo' => 0, 'pendiente' => 0, 'agotado' => 0];
foreach ($contexto['productos'] as $pc) {
    $aprob = strtolower(trim((string) ($pc['estado_aprobacion'] ?? '')));
    if ($aprob === 'pendiente') { $conteo['pendiente']++; }
    if ((int) ($pc['estado'] ?? 0) === 1) { $conteo['activo']++; } else { $conteo['inactivo']++; }
    if ((int) ($pc['cantidad'] ?? 0) <= 0) { $conteo['agotado']++; }
}
$chips = [
    '' => ['apps', 'Todos'],
    'activo' => ['storefront', 'A la venta'],
    'inactivo' => ['visibility_off', 'Escondidos'],
    'pendiente' => ['hourglass_top', 'En revisión'],
    'agotado' => ['remove_shopping_cart', 'Agotados'],
];
$urlFiltro = function (string $estado) use ($fBusqueda): string {
    $q = ['accion' => 'productos'];
    if ($estado !== '') { $q['estado'] = $estado; }
    if ($fBusqueda !== '') { $q['busqueda'] = $fBusqueda; }
    return 'productor.php?' . http_build_query($q);
};
?>
<form method="get" action="productor.php" class="flex flex-wrap gap-3 mb-4">
    <input type="hidden" name="accion" value="productos" />
    <?php if ($fEstado !== ''): ?><input type="hidden" name="estado" value="<?= pdEsc($fEstado) ?>" /><?php endif; ?>
    <label class="pd-buscar">
        <span class="material-symbols-outlined">search</span>
        <input type="search" name="busqueda" value="<?= pdEsc($fBusqueda) ?>" placeholder="Buscar un producto por su nombre" aria-label="Buscar producto" />
    </label>
    <button type="submit" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined">search</span>Buscar</button>
    <?php if ($fBusqueda !== '' || $fEstado !== '' || $fCategoria !== ''): ?>
        <a href="productor.php?accion=productos" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined">close</span>Quitar filtros</a>
    <?php endif; ?>
</form>
<nav class="pd-chips" aria-label="Filtrar productos">
    <?php foreach ($chips as $clave => [$ico, $txt]): ?>
        <a href="<?= pdEsc($urlFiltro($clave)) ?>" class="pd-chip <?= $fEstado === $clave ? 'is-on' : '' ?>">
            <span class="material-symbols-outlined" style="font-size:19px;"><?= $ico ?></span><?= $txt ?> <em><?= $conteo[$clave] ?></em>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (count($productos) === 0): ?>
    <div class="pd-card pd-vacio">
        <span class="material-symbols-outlined">inventory_2</span>
        <?php if ($fBusqueda !== '' || $fEstado !== '' || $fCategoria !== ''): ?>
            <strong>No encontramos productos con ese filtro</strong>
            <p>Prueba con otra palabra o toca "Quitar filtros" para ver todos.</p>
            <a href="productor.php?accion=productos" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined">close</span>Quitar filtros</a>
        <?php else: ?>
            <strong>Aún no tienes productos</strong>
            <p>Agrega tu primer producto y empieza a vender. Te guiamos paso a paso.</p>
            <a href="productor.php?accion=nuevo_producto" class="pd-btn pd-btn-primario"><span class="material-symbols-outlined">add</span>Agregar producto</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <section class="pd-productos">
        <?php foreach ($productos as $producto): ?>
            <?php
            $pj = json_encode($producto, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
            $cant = (int) ($producto['cantidad'] ?? 0);
            $unidad = (string) ($producto['unidad_vendida'] ?? '');
            $activo = (int) ($producto['estado'] ?? 0) === 1;
            $aprob = strtolower(trim((string) ($producto['estado_aprobacion'] ?? 'aprobado')));
            $desc = (float) ($producto['descuento'] ?? 0);
            $precio = (float) ($producto['precio'] ?? 0);
            $esTomateUnidad = preg_match('/tomat/iu', (string) ($producto['nombre'] ?? ''))
                && !in_array(mb_strtolower($unidad), ['kg', 'lb'], true);
            $precioFinal = $desc > 0 ? round($precio * (1 - $desc / 100), 2) : $precio;
            if ($aprob === 'rechazado') {
                $tag = ['pd-tag-rojo', 'cancel', 'No aprobado'];
            } elseif ($aprob === 'pendiente') {
                $tag = ['pd-tag-ambar', 'hourglass_top', 'En revisión'];
            } elseif (!$activo) {
                $tag = ['pd-tag-gris', 'visibility_off', 'Escondido'];
            } else {
                $tag = ['pd-tag-verde', 'storefront', 'A la venta'];
            }
            $claseCant = $cant <= 0 ? 'is-agotado' : ($cant <= (int) ($producto['aviso_cantidad'] ?? 10) ? 'is-alerta' : '');
            ?>
            <article class="pd-card pd-prod <?= $activo ? '' : 'is-oculto' ?>">
                <div class="pd-prod-foto" onclick='openDetailsModal(<?= $pj ?>)' title="Ver detalles">
                    <span class="pd-prod-sinfoto" aria-hidden="true"><span class="material-symbols-outlined">image</span></span>
                    <?php if (!empty($producto['imagen'])): ?>
                        <img src="<?= pdEsc($producto['imagen']) ?>" alt="<?= pdEsc($producto['nombre'] ?? '') ?>" loading="lazy" onerror="this.remove()" />
                    <?php endif; ?>
                    <span class="pd-tag <?= $tag[0] ?> pd-prod-estado"><span class="material-symbols-outlined"><?= $tag[1] ?></span><?= $tag[2] ?></span>
                    <?php if ($desc > 0): ?>
                        <span class="pd-tag pd-prod-oferta"><span class="material-symbols-outlined">sell</span><?= rtrim(rtrim(number_format($desc, 2), '0'), '.') ?>% menos</span>
                    <?php endif; ?>
                </div>
                <div class="pd-prod-cuerpo">
                    <div>
                        <p class="pd-prod-nombre"><?= pdEsc($producto['nombre'] ?? '') ?></p>
                        <?php if (!empty($producto['categoria_nombre'])): ?><p class="pd-prod-cat"><?= pdEsc($producto['categoria_nombre']) ?></p><?php endif; ?>
                    </div>
                    <div class="pd-prod-datos">
                        <div class="pd-prod-dato">
                            <small>Precio</small>
                            <b><?= pdDinero($precioFinal) ?><?= $unidad !== '' ? ' <span style="font-weight:500;font-size:.85rem;">/ ' . pdEsc($unidad) . '</span>' : '' ?></b>
                            <?php if ($desc > 0): ?><s><?= pdDinero($precio) ?></s><?php endif; ?>
                        </div>
                        <div class="pd-prod-dato <?= $claseCant ?>">
                            <small>Me quedan</small>
                            <b><?= $cant <= 0 ? 'Agotado' : $cant . ' ' . pdEsc($unidad) ?></b>
                        </div>
                    </div>
                    <?php if ($aprob === 'rechazado'): ?>
                        <p class="pd-prod-nota" style="color:var(--pd-rojo);"><span class="material-symbols-outlined">info</span>DACHI no aprobó este producto. Corrígelo con "Cambiar" y envíalo otra vez.</p>
                    <?php elseif ($esTomateUnidad): ?>
                        <p class="pd-prod-nota" style="color:var(--pd-ambar);"><span class="material-symbols-outlined">warning</span>El tomate debe venderse por lb o Kg. Cambia la presentación y vuelve a ingresar el precio por peso.</p>
                    <?php elseif ($aprob === 'pendiente'): ?>
                        <p class="pd-prod-nota"><span class="material-symbols-outlined" style="color:var(--pd-ambar);">schedule</span>Lo estamos revisando. Saldrá en la tienda cuando lo aprueben.</p>
                    <?php elseif ($cant > 0 && $cant <= 10): ?>
                        <p class="pd-prod-nota"><span class="material-symbols-outlined" style="color:var(--pd-ambar);">warning</span>Te queda poco. Si cosechaste más, actualiza la cantidad.</p>
                    <?php elseif ($cant <= 0): ?>
                        <p class="pd-prod-nota"><span class="material-symbols-outlined" style="color:var(--pd-rojo);">remove_shopping_cart</span>Los clientes no lo pueden comprar. Agrega más cantidad con "Cambiar".</p>
                    <?php endif; ?>
                </div>
                <div class="pd-prod-acciones">
                    <button type="button" class="pd-btn pd-btn-claro" onclick='mostrarSugerenciaPrecio(<?= $pj ?>)'><span class="material-symbols-outlined">price_check</span>Sugerir precio</button>
                    <button type="button" class="pd-btn pd-btn-primario" onclick='openEditModal(<?= $pj ?>)'><span class="material-symbols-outlined">edit</span>Cambiar</button>
                    <?php if ($aprob === 'rechazado'): ?>
                        <form method="POST" action="productor.php?accion=productos">
                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id'] ?>">
                            <button type="submit" name="reenviar_aprobacion" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined">send</span>Enviar otra vez</button>
                        </form>
                    <?php elseif ($activo): ?>
                        <button type="button" class="pd-btn pd-btn-claro" onclick='openDesactivarConfirm(<?= $pj ?>)'><span class="material-symbols-outlined">visibility_off</span>Esconder</button>
                    <?php else: ?>
                        <form method="POST" action="productor.php?accion=productos">
                            <input type="hidden" name="id_producto" value="<?= (int) $producto['id'] ?>">
                            <input type="hidden" name="nuevo_estado" value="1">
                            <button type="submit" name="toggle_estado_producto" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined">visibility</span>Mostrar</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($desc > 0): ?>
                        <button type="button" class="pd-btn pd-btn-claro" onclick='openEditDiscountModal(<?= $pj ?>)'><span class="material-symbols-outlined">sell</span>Oferta</button>
                        <button type="button" class="pd-btn pd-btn-claro" onclick='openQuitarOfertaConfirm(<?= $pj ?>)'><span class="material-symbols-outlined">money_off</span>Quitar oferta</button>
                    <?php else: ?>
                        <button type="button" class="pd-btn pd-btn-claro" onclick='openDiscountModal(<?= $pj ?>)'><span class="material-symbols-outlined">sell</span>Poner oferta</button>
                    <?php endif; ?>
                    <button type="button" class="pd-btn pd-btn-peligro" onclick='openDeleteConfirm(<?= $pj ?>)'><span class="material-symbols-outlined">delete</span>Borrar</button>
                </div>
                <div id="precioSugerencia<?= (int) $producto['id'] ?>" class="hidden rounded-xl border border-primary/20 bg-primary/5 p-4 text-sm" aria-live="polite"></div>
            </article>
        <?php endforeach; ?>
    </section>
    <p class="text-center mt-6" style="color:var(--pd-tenue);">Mostrando <?= count($productos) ?> de <?= $totalProductos ?> productos</p>
<?php endif; ?>

<!-- MODAL DETALLES PRODUCTO -->
<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="detailsModal" role="dialog" aria-modal="true">
    <div class="bg-white rounded-[24px] w-full max-w-md max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline-sm text-headline-sm text-primary">Detalle del producto</h3>
            <button type="button" class="p-3 hover:bg-surface-container-low rounded-full" aria-label="Cerrar" title="Cerrar" onclick="closeDetailsModal()"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <div id="detailsBody"></div>
    </div>
</div>

<!-- MODAL EDITAR PRODUCTO -->
<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="editProductModal" role="dialog" aria-modal="true">
    <div class="bg-white rounded-[24px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline-sm text-headline-sm text-primary">Cambiar producto</h3>
            <button type="button" class="p-3 hover:bg-surface-container-low rounded-full" aria-label="Cerrar" title="Cerrar" onclick="closeEditModal()"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <form method="POST" action="productor.php?accion=productos" class="space-y-stack-md">
            <input type="hidden" name="editar_producto" value="1">
            <input type="hidden" name="id_producto" id="editIdProducto">
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editNombre">Nombre <span class="font-normal text-outline">(de 3 a 30 letras)</span></label>
                <input type="text" name="nombre" id="editNombre" maxlength="30" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required />
            </div>
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editDescripcion">Descripción</label>
                <textarea name="descripcion" id="editDescripcion" rows="3" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required></textarea>
            </div>
                <div class="rounded-xl border border-outline-variant p-4 space-y-3" style="margin-top:12px;">
                    <p class="font-label-md text-label-md text-on-surface-variant"><strong>De dónde viene</strong> <span class="font-normal">(opcional, ayuda al cliente a confiar)</span></p>
                    <div>
                        <label class="block text-sm mb-1" for="editLugarOrigen">Lugar de origen</label>
                        <input type="text" name="lugar_origen" id="editLugarOrigen" maxlength="120" placeholder="Ej. Boquete, Chiriquí" class="w-full px-4 py-3 rounded-xl border border-outline-variant" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm mb-1" for="editFechaCosecha">Fecha de cosecha</label>
                            <input type="date" name="fecha_cosecha" id="editFechaCosecha" max="<?= date('Y-m-d') ?>" class="w-full px-4 py-3 rounded-xl border border-outline-variant" />
                        </div>
                        <div>
                            <label class="block text-sm mb-1" for="editLote">Lote <span class="font-normal text-outline">(opcional)</span></label>
                            <div class="flex gap-2">
                            <input type="text" name="lote" id="editLote" maxlength="40" placeholder="Ej. MAN-101226" class="w-full px-4 py-3 rounded-xl border border-outline-variant" />
                            <button type="button" id="editLoteSugerir" class="px-4 py-3 rounded-xl border border-primary text-primary font-label-bold whitespace-nowrap">Sugerir</button></div>
                            <p class="font-label-sm text-label-sm text-on-surface-variant mt-1 ml-1">Un lote es el grupo de producto que cosechaste el mismo día. Escribe las 3 primeras letras del producto y la fecha de cosecha. Ejemplo: MAN-101226. Si no sabes, toca "Sugerir".</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm mb-1" for="editMetodoCultivo">Cómo se cultiva</label>
                        <select name="metodo_cultivo" id="editMetodoCultivo" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white">
                            <option value="">No especificar</option><option>Tradicional</option><option>Orgánico</option><option>Agroecológico</option><option>Hidropónico</option>
                        </select>
                    </div>
                </div>
            <div class="grid grid-cols-2 gap-stack-md">
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editPrecio">Precio (B/.)</label>
                    <input type="number" name="precio" id="editPrecio" min="0" step="0.01" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editCosto">Tu costo por presentación (B/.)</label>
                    <input type="number" name="costo_unitario" id="editCosto" min="0" max="9999.99" step="0.01" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" placeholder="Opcional" />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editUnidad">¿Cómo lo vendes?</label>
                    <select name="unidad_vendida" id="editUnidad" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required>
                        <option value="">Selecciona</option>
                        <option>Kg</option>
                        <option>lb</option>
                        <option>Docena</option>
                        <option>Unidad</option>
                        <option>Litro</option>
                        <option>Caja</option>
                    </select>
                    <p id="editUnidadAviso" class="hidden mt-1 text-sm text-amber-800">Para tomates, elige lb o Kg y vuelve a ingresar el precio por peso.</p>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editCantidad">¿Cuánto tienes?</label>
                    <input type="number" name="cantidad" id="editCantidad" min="0" step="1" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" required />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editAviso">Avísame cuando me queden pocos</label>
                    <input type="number" name="aviso_cantidad" id="editAviso" min="0" max="99999" step="1" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" />
                    <p class="mt-1 ml-1 text-sm text-on-surface-variant">Escribe con cuántas unidades quieres que DACHI te avise que se te está acabando. Ejemplo: 10.</p>
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="editEstado">¿Mostrar en la tienda?</label>
                    <select name="estado" id="editEstado" class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest">
                        <option value="1">Sí, mostrarlo</option>
                        <option value="0">No, esconderlo</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]">Guardar cambios</button>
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
<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="discountModal" role="dialog" aria-modal="true">
    <div class="bg-white rounded-[24px] w-full max-w-sm p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <h3 class="font-headline-sm text-headline-sm text-primary" id="discountModalTitle">Poner oferta</h3>
            <button type="button" class="p-3 hover:bg-surface-container-low rounded-full" aria-label="Cerrar" title="Cerrar" onclick="closeDiscountModal()"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
        </div>
        <form method="POST" action="productor.php?accion=productos" class="space-y-stack-md" id="discountFormModal">
            <input type="hidden" name="actualizar_descuento" value="1">
            <input type="hidden" name="id_producto" id="discountIdProducto">
            <div>
                <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="discountInput">Porcentaje de descuento (%)</label>
                <input type="number" name="descuento" id="discountInput"  inputmode="decimal" autocomplete="off" required
                    class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-surface-lowest" placeholder="Ej. 15" oninput="updateDiscountPreview()" />
                <p class="font-label-sm text-label-sm text-primary mt-1 ml-1 hidden" id="discountPrecioFinal"></p>
            </div>
            <button type="submit" class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]">Guardar oferta</button>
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
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Precio</span><span class="font-label-bold text-label-bold text-primary">B/.' + Number(p.precio || 0).toFixed(2) + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Stock</span><span class="font-label-bold text-label-bold text-on-surface">' + (p.cantidad || 0) + ' ' + (p.unidad_vendida || '') + '</span></div>'
        + '<div class="flex items-center justify-between"><span class="text-label-sm text-on-surface-variant">Estado</span><span>' + ((Number(p.estado) === 1) ? '<span class="pd-tag pd-tag-verde">A la venta</span>' : '<span class="pd-tag pd-tag-gris">Escondido</span>') + '</span></div>'
        + (p.descripcion ? '<div class="pt-3 border-t border-outline-muted"><p class="text-label-sm text-on-surface-variant mb-1">Descripción</p><p class="text-body-sm text-on-surface">' + escHtml(p.descripcion) + '</p></div>' : '')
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
    document.getElementById('editLugarOrigen').value = p.lugar_origen || '';
    document.getElementById('editFechaCosecha').value = p.fecha_cosecha || '';
    document.getElementById('editLote').value = p.lote || '';
    document.getElementById('editMetodoCultivo').value = p.metodo_cultivo || '';
    document.getElementById('editPrecio').value = p.precio || 0;
    document.getElementById('editCosto').value = p.costo_unitario ?? '';
    document.getElementById('editCantidad').value = p.cantidad || 0;
    document.getElementById('editAviso').value = (p.aviso_cantidad ?? 10);
    document.getElementById('editUnidad').value = p.unidad_vendida || '';
    const tomate = actualizarUnidadesTomate(document.getElementById('editUnidad'), p.nombre || '', document.getElementById('editUnidadAviso'));
    if (tomate && !['Kg', 'lb'].includes(p.unidad_vendida || '')) {
        document.getElementById('editPrecio').value = '';
        document.getElementById('editCosto').value = '';
    }
    document.getElementById('editEstado').value = p.estado ?? 1;
    document.getElementById('editProductModal').classList.remove('hidden');
    document.getElementById('editProductModal').classList.add('flex');
}

function actualizarUnidadesTomate(select, nombre, aviso) {
    const esTomate = /tomat/i.test(nombre || '');
    Array.from(select.options).forEach(function (opcion) {
        const permitida = !esTomate || opcion.value === '' || ['Kg', 'lb'].includes(opcion.value);
        opcion.disabled = !permitida;
        opcion.hidden = !permitida;
    });
    if (esTomate && !['Kg', 'lb'].includes(select.value)) select.value = '';
    if (aviso) aviso.classList.toggle('hidden', !esTomate);
    return esTomate;
}

document.getElementById('editNombre')?.addEventListener('input', function () {
    const tomate = actualizarUnidadesTomate(document.getElementById('editUnidad'), this.value, document.getElementById('editUnidadAviso'));
    if (tomate && !['Kg', 'lb'].includes(document.getElementById('editUnidad').value)) {
        document.getElementById('editPrecio').value = '';
        document.getElementById('editCosto').value = '';
    }
});

async function mostrarSugerenciaPrecio(producto) {
    const caja = document.getElementById('precioSugerencia' + producto.id);
    if (!caja) return;
    caja.textContent = 'Buscando precios comparables de DACHI…';
    caja.classList.remove('hidden');
    const datos = new URLSearchParams({ accion: 'recomendar_precio', id_producto: producto.id });
    try {
        const respuesta = await fetch('productor.php?accion=productos', { method: 'POST', body: datos });
        const resultado = await respuesta.json();
        if (resultado.status !== 'success') {
            caja.textContent = resultado.message || 'No hay suficientes referencias para sugerir un precio.';
            return;
        }
        pintarSugerenciaPrecio(caja, resultado, function () {
            openEditModal(producto);
            document.getElementById('editPrecio').value = Number(resultado.precio_sugerido).toFixed(2);
        });
    } catch (error) {
        caja.textContent = 'No pudimos consultar los precios comparables ahora.';
    }
}

function pintarSugerenciaPrecio(caja, resultado, usarPrecio) {
    caja.replaceChildren();
    const detalle = document.createElement('p');
    detalle.className = 'font-semibold text-on-surface';
    if (resultado.tipo_referencia === 'mercado' && resultado.rango_referencia) {
        detalle.textContent = 'Referencia de mercado: B/. ' + Number(resultado.rango_referencia[0]).toFixed(2) + '–' + Number(resultado.rango_referencia[1]).toFixed(2) +
            ' por ' + resultado.unidad_referencia + '. ' + resultado.fuente_referencia;
    } else {
        detalle.textContent = 'Precio final mediano en DACHI: B/. ' + Number(resultado.mediana_referencia).toFixed(2) + ' por ' + resultado.unidad_referencia +
            ' · ' + resultado.productores_comparables + ' productores comparables';
    }
    const sugerencia = document.createElement('p');
    sugerencia.className = 'mt-1 text-on-surface-variant';
    sugerencia.textContent = 'Precio publicado sugerido: B/. ' + Number(resultado.precio_sugerido).toFixed(2) + ' antes del descuento (el consumidor vería B/. ' + Number(resultado.precio_final_sugerido).toFixed(2) + '). ' + resultado.alerta;
    caja.append(detalle, sugerencia);
    if (resultado.precio_actual !== null) {
        const actual = document.createElement('p');
        actual.className = 'mt-1 text-on-surface-variant';
        const diferencia = Number(resultado.diferencia_actual_porcentaje);
        actual.textContent = 'Tu precio final actual: B/. ' + Number(resultado.precio_actual).toFixed(2) +
            (diferencia > 0 ? ' (' + diferencia.toFixed(1) + ' % sobre la mediana).' : diferencia < 0 ? ' (' + Math.abs(diferencia).toFixed(1) + ' % bajo la mediana).' : ' (igual a la mediana).');
        caja.appendChild(actual);
    }
    const reparto = document.createElement('p');
    reparto.className = 'mt-1 text-on-surface-variant';
    reparto.textContent = 'De ese precio final, DACHI recibiría B/. ' + Number(resultado.comision_sugerida).toFixed(2) +
        ' y al productor le quedarían B/. ' + Number(resultado.neto_productor_sugerido).toFixed(2) + ' antes de sus costos.';
    caja.appendChild(reparto);
    if (!resultado.costo_registrado) {
        const aviso = document.createElement('p');
        aviso.className = 'mt-1 text-on-surface-variant';
        aviso.textContent = 'La sugerencia no puede confirmar tu ganancia hasta registrar tu costo.';
        caja.appendChild(aviso);
    } else if (resultado.precio_minimo !== null) {
        const margen = document.createElement('p');
        margen.className = 'mt-1 text-on-surface-variant';
        margen.textContent = 'Precio publicado mínimo antes del descuento para comisión y margen neto objetivo de 15 %: B/. ' + Number(resultado.precio_minimo).toFixed(2) + '.';
        caja.appendChild(margen);
        const ganancia = document.createElement('p');
        ganancia.className = 'mt-1 text-on-surface-variant';
        ganancia.textContent = 'Ganancia estimada del productor después de comisión y costo: B/. ' + Number(resultado.ganancia_estimada).toFixed(2) + ' por presentación.';
        caja.appendChild(ganancia);
    }
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'mt-3 rounded-lg bg-primary px-3 py-2 font-semibold text-white';
    boton.textContent = 'Usar este precio';
    boton.addEventListener('click', usarPrecio);
    caja.appendChild(boton);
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
    document.getElementById('discountModalTitle').textContent = 'Poner oferta';
    document.getElementById('discountIdProducto').value = p.id;
    discountPrecioBase = Number(p.precio || 0);
    document.getElementById('discountInput').value = '';
    updateDiscountPreview();
    document.getElementById('discountModal').classList.remove('hidden');
    document.getElementById('discountModal').classList.add('flex');
    setTimeout(function () { document.getElementById('discountInput').focus(); }, 60);
}

function openEditDiscountModal(p) {
    document.getElementById('discountModalTitle').textContent = 'Cambiar oferta';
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

function openQuitarOfertaConfirm(p) {
    openConfirmModal(
        'Quitar oferta',
        '¿Quitar la oferta de "' + (p.nombre || 'Producto') + '"? Volverá a venderse a su precio normal de B/. ' + Number(p.precio || 0).toFixed(2) + '.',
        'sell',
        'bg-amber-100 text-amber-700',
        'Sí, quitar oferta',
        'bg-primary',
        function () { removerDescuento(p.id); }
    );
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

/* ---- Validación de los formularios de esta pantalla ---- */
(function () {
    var V = window.DachiValidar;
    // Cambiar producto
    V.campo('editNombre', { tipo: 'letras', etiqueta: 'el nombre del producto', vacio: 'Escribe el nombre del producto, de 3 a 30 letras.', minLen: 3, maxLen: 30 });
    V.campo('editDescripcion', { etiqueta: 'la descripción', vacio: 'Escribe la descripción: qué es el producto, su origen y una característica importante.', palabras: [40, 120] });
    V.campo('editPrecio', { tipo: 'decimal', etiqueta: 'el precio', vacio: 'Escribe el precio del producto. Ejemplo: 2.50.', min: 0, minExclusivo: true, max: 9999.99, prefijo: 'B/. ' });
    V.campo('editUnidad', { vacio: 'Elige cómo lo vendes: kilo, libra, docena, unidad, litro o caja.' });
    V.campo('editCantidad', { tipo: 'entero', etiqueta: 'la cantidad', vacio: 'Escribe cuántas unidades tienes para vender (si no te queda nada, escribe 0).', min: 0, max: 99999 });
    V.formulario(document.querySelector('#editProductModal form'));
    // Poner oferta
    V.campo('discountInput', { tipo: 'decimal', etiqueta: 'el descuento', vacio: 'Escribe el porcentaje de descuento. Ejemplo: 15.', min: 1, max: 90, sufijo: ' %' });
    V.formulario('discountFormModal');
    // Los modales abren siempre sin errores viejos
    ['openEditModal', 'openDiscountModal'].forEach(function (n) {
        var f = window[n];
        window[n] = function () { V.limpiar(document.getElementById(n === 'openEditModal' ? 'editProductModal' : 'discountModal')); return f.apply(this, arguments); };
    });
})();

// Sugiere un lote: 3 letras del producto + fecha de cosecha (DDMMAA).
document.getElementById('editLoteSugerir')?.addEventListener('click', function () {
    const nombre = (document.getElementById('editNombre')?.value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 3);
    const fecha = document.getElementById('editFechaCosecha')?.value || new Date().toISOString().slice(0, 10);
    const [a, m, d] = fecha.split('-');
    document.getElementById('editLote').value = (nombre || 'LOT') + '-' + d + m + a.slice(2);
});
</script>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
