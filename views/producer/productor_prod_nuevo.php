<?php
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Services/Producto/CodigoProductoUtil.php';
require_once __DIR__ . '/productor_panel_data.php';
require_once __DIR__ . '/../../app/Services/Producer/RecomendadorUnidad.php';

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

$errorMessage = (string) ($_GET['error'] ?? '');
$categories = [];

$categoryResult = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
if ($categoryResult) {
    while ($category = $categoryResult->fetch_assoc()) {
        $categories[] = $category;
    }
}

$estandarizadosPorCat = [];
$estCatResult = $conn->query(
    "SELECT id, id_categoria, nombre FROM productos_estandarizados WHERE estado = 'activo' ORDER BY nombre ASC"
);
if ($estCatResult) {
    while ($f3 = $estCatResult->fetch_assoc()) {
        $estandarizadosPorCat[(int)$f3['id_categoria']][] = ['id' => (int)$f3['id'], 'nombre' => $f3['nombre']];
    }
}
$estandarizadosJson = json_encode($estandarizadosPorCat, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);


$contexto = obtenerContextoProductor($conn, $usuarioActual);
$conn->close();

$pageTitle = 'Agregar un producto';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<div class="max-w-[82rem] mx-auto">
    <header class="pd-head">
        <div>
            <p class="pd-head-kicker"><span class="material-symbols-outlined" aria-hidden="true">add_circle</span>Vender algo nuevo</p>
            <h1>Agregar un producto</h1>
            <p>Llena los 3 pasos: qué vendes, el precio y la cantidad, y las fotos. Al terminar toca "Guardar producto". DACHI lo revisa antes de mostrarlo en la tienda.</p>
        </div>
        <a href="productor.php?accion=productos" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Volver a mis productos</a>
    </header>

    <?php if ($errorMessage): ?>
        <div class="pd-aviso pd-aviso-rojo" role="alert"><span class="material-symbols-outlined" aria-hidden="true">error</span><div class="pd-aviso-txt"><strong>No pudimos guardar el producto</strong><p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p></div></div>
    <?php endif; ?>

    <form method="POST" action="productor.php?accion=nuevo_producto" enctype="multipart/form-data" onsubmit="return validarFormulario()" class="pd-form">
        <input type="hidden" name="id_producto_estandar" id="idProductoEstandar" value="" />
        <input type="file" name="imagenes_fotos[]" id="imagenesFotos" accept="image/jpeg,image/png,image/webp" multiple
            class="sr-only" onchange="previewFotos()" />
        <input type="hidden" name="imagen_principal" id="imagenPrincipalHidden" value="0" />

        <div class="stepper mb-stack-lg">
            <div class="step" id="step1">
                <div class="circle active bg-primary text-primary-fixed" id="step1Circle">1</div>
                <div class="label">
                    <div class="title text-on-surface" id="step1Label">1. ¿Qué vendes?</div>
                    <div class="status text-muted" id="step1Status">Paso actual</div>
                </div>
            </div>

            <div class="connector"><div class="fill bg-primary" id="connector1Fill"></div></div>

            <div class="step" id="step2">
                <div class="circle upcoming" id="step2Circle">2</div>
                <div class="label">
                    <div class="title text-muted" id="step2Label">2. Precio y cantidad</div>
                    <div class="status text-muted" id="step2Status">Pendiente</div>
                </div>
            </div>

            <div class="connector"><div class="fill bg-primary" id="connector2Fill"></div></div>

            <div class="step" id="step3">
                <div class="circle done bg-primary text-primary-fixed" id="step3Circle">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12l5 5L20 6"/></svg>
                </div>
                <div class="label">
                    <div class="title text-primary" id="step3Label">3. Fotos</div>
                    <div class="status text-muted" id="step3Status">Completado</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter">
            <div class="lg:col-span-8 flex flex-col gap-gutter">
                <div data-paso="1" class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">1. ¿Qué vendes?</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter mb-stack-md">
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Tipo de producto</label>
                            <select name="id_categoria" id="prodCategoria" required onchange="populateProductSelect()" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                <option value="">Selecciona un tipo de producto</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Producto del catálogo</label>
                            <select name="producto_estandar_seleccion" id="prodEstandar" required onchange="fillProductName()" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                <option value="">Selecciona una categoría primero</option>
                            </select>
                            <p class="text-label-sm text-secondary hidden" id="prodEstandarAviso"><span class="font-semibold text-on-surface">Producto estándar:</span> <span id="prodEstandarNombre"></span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter mb-stack-md">
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Nombre del producto <span class="font-normal text-outline font-label-sm text-label-sm">(de 3 a 30 letras, es el nombre que verá el cliente)</span></label>
                            <input type="text" name="nombre" id="prodNombre" maxlength="30" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="Ej. Mango verde (3 a 30 letras)" />
                            <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1" id="prodNombreHelp"></p>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Finca <span class="font-normal text-outline font-label-sm text-label-sm">(nombre del negocio o finca)</span></label>
                            <input type="text" id="prodProductor" value="<?= htmlspecialchars(trim((string)($contexto['usuario']['nombre_negocio'] ?? '')) !== '' ? trim($contexto['usuario']['nombre_negocio']) : trim(($usuarioActual['nombre'] ?? '') . ' ' . ($usuarioActual['apellido'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" disabled class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white text-secondary font-label-bold" />
                        </div>
                    </div>
                    <div class="space-y-stack-md">
                        <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Descripción</label>
                        <textarea name="descripcion" id="prodDescripcion" rows="4" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="Cuenta qué es el producto, su origen y una característica importante. Mínimo 40 palabras, máximo 120."></textarea>
                        <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1" id="prodDescripcionHelp"></p>
                    </div>
                <div class="rounded-xl border border-outline-variant p-4 space-y-3" style="margin-top:12px;">
                    <p class="font-label-md text-label-md text-on-surface-variant"><strong>De dónde viene</strong> <span class="font-normal">(opcional, ayuda al cliente a confiar)</span></p>
                    <div>
                        <label class="block text-sm mb-1" for="prodLugarOrigen">Lugar de origen</label>
                        <input type="text" name="lugar_origen" id="prodLugarOrigen" maxlength="120" placeholder="Ej. Boquete, Chiriquí" class="w-full px-4 py-3 rounded-xl border border-outline-variant" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm mb-1" for="prodFechaCosecha">Fecha de cosecha</label>
                            <input type="date" name="fecha_cosecha" id="prodFechaCosecha" max="<?= date('Y-m-d') ?>" class="w-full px-4 py-3 rounded-xl border border-outline-variant" />
                        </div>
                        <div>
                            <label class="block text-sm mb-1" for="prodLote">Lote <span class="font-normal text-outline">(opcional)</span></label>
                            <div class="flex gap-2">
                            <input type="text" name="lote" id="prodLote" maxlength="40" placeholder="Ej. MAN-101226" class="w-full px-4 py-3 rounded-xl border border-outline-variant" />
                            <button type="button" id="prodLoteSugerir" class="px-4 py-3 rounded-xl border border-primary text-primary font-label-bold whitespace-nowrap">Sugerir</button></div>
                            <p class="font-label-sm text-label-sm text-on-surface-variant mt-1 ml-1">Un lote es el grupo de producto que cosechaste el mismo día. Escribe las 3 primeras letras del producto y la fecha de cosecha. Ejemplo: MAN-101226. Si no sabes, toca "Sugerir".</p>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm mb-1" for="prodMetodoCultivo">Cómo se cultiva</label>
                        <select name="metodo_cultivo" id="prodMetodoCultivo" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white">
                            <option value="">No especificar</option><option>Tradicional</option><option>Orgánico</option><option>Agroecológico</option><option>Hidropónico</option>
                        </select>
                    </div>
                </div>
                </div>

                <div data-paso="2" class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">2. Precio y cantidad</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter items-start mb-stack-md">
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">¿Cómo lo vendes?</label>
                            <div class="flex gap-2"><select name="unidad_vendida" id="prodUnidad" onchange="actualizarPrecioPorUnidad()" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required>
                                <option value="">Selecciona</option>
                                <option value="Kg">Kg</option>
                                <option value="lb">lb</option>
                                <option value="Docena">Docena</option>
                                <option value="Unidad">Unidad</option>
                                <option value="Litro">Litro</option>
                                <option value="Caja">Caja</option>
                            </select>
                            <button type="button" onclick="recomendarUnidadNueva(true)" class="px-4 py-3 rounded-xl border border-primary text-primary font-label-bold whitespace-nowrap">Recomendar</button></div>
                            <p id="prodUnidadAviso" class="hidden mt-1 text-sm text-amber-800">Este producto se vende por peso: elige lb o Kg y escribe el precio por ese peso.</p>
                            <p id="prodUnidadSugerida" class="hidden mt-1 text-sm text-primary font-label-bold" aria-live="polite"></p>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">¿Cuánto tienes para vender?</label>
                            <input type="text" name="cantidad" id="prodCantidad" inputmode="decimal" autocomplete="off" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="0" />
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="prodPrecio">Precio por <span id="precioPor">unidad</span> (B/.) <span class="font-normal text-outline font-label-sm text-label-sm">(si ya sabes cuánto, escríbelo aquí)</span></label>
                            <input type="text" name="precio" id="prodPrecio" inputmode="decimal" autocomplete="off" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="0.00" />
                            <p class="font-label-sm text-label-sm text-on-surface-variant mt-1 ml-1" id="precioEjemplo">Precio por unidad: B/. 1.50 por kg</p>
                        </div>
                        <div class="space-y-stack-md">
                            <p class="font-label-md text-label-md text-on-surface-variant mb-1 ml-1">¿No sabes qué precio ponerle?</p>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" id="btnAyudaPrecioSi" onclick="abrirAyudaPrecio(true)" class="rounded-xl border border-outline-variant bg-white px-4 py-3 font-label-bold text-on-surface-variant transition-all">Sí, ayúdame</button>
                                <button type="button" id="btnAyudaPrecioNo" onclick="abrirAyudaPrecio(false)" class="rounded-xl border border-primary bg-primary px-4 py-3 font-label-bold text-white transition-all">No, ya lo sé</button>
                            </div>
                        </div>
                        <div id="ayudaPrecioPanel" class="hidden md:col-span-2 rounded-xl border border-primary/30 bg-primary/5 p-4 space-y-stack-md">
                            <p class="font-label-bold text-on-surface">Calculemos tu precio juntos. Responde estas preguntas:</p>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter items-start">
                                <div class="space-y-stack-md">
                                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="prodCosto">¿Cuánto te cuesta producir y empacar cada uno? (B/.)</label>
                                    <input type="number" name="costo_unitario" id="prodCosto" min="0" max="9999.99" step="0.01" inputmode="decimal" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" placeholder="Ej. semillas, empaque, transporte" />
                                </div>
                                <div class="space-y-stack-md">
                                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="prodHoras">¿Cuántas horas de trabajo le dedicaste en total?</label>
                                    <input type="number" id="prodHoras" min="0" max="9999" step="0.5" inputmode="decimal" placeholder="Ej. 5 (sembrar, cuidar, cosechar y empacar)" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" />
                                </div>
                                <div class="space-y-stack-md">
                                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="prodEsfuerzo">¿Qué tan duro fue el trabajo?</label>
                                    <select id="prodEsfuerzo" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                        <option value="poco">Fue liviano</option>
                                        <option value="normal" selected>Normal</option>
                                        <option value="mucho">Fue muy pesado</option>
                                    </select>
                                </div>
                                <div class="flex items-end md:pt-8">
                                    <button type="button" id="btnRecomendarPrecio" onclick="recomendarPrecioPorCosto()" class="w-full rounded-xl bg-primary px-4 py-3 font-label-bold text-white transition-all active:scale-[0.98]">Calcular precio</button>
                                </div>
                            </div>
                            <div id="precioCostoDetalle" class="hidden rounded-xl border border-primary/20 bg-white p-4 text-sm" aria-live="polite"></div>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1" for="prodAviso">Avísame cuando me queden pocos <span class="font-normal text-outline font-label-sm text-label-sm">(opcional)</span></label>
                            <input type="number" name="aviso_cantidad" id="prodAviso" min="0" max="99999" step="1" inputmode="numeric" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" placeholder="10" />
                            <p class="font-label-sm text-label-sm text-on-surface-variant mt-1 ml-1">Escribe con cuántas unidades quieres que DACHI te avise que se te está acabando. Ejemplo: si escribes 10, te avisamos cuando te queden 10 o menos. Si lo dejas vacío, te avisamos con 10.</p>
                        </div>
                    </div>
                    <div id="precioSugerenciaNuevo" class="hidden rounded-xl border border-primary/20 bg-primary/5 p-4 text-sm" aria-live="polite"></div>

                    <div id="promoDescuentoBlock" class="hidden border-t border-outline-variant mt-stack-md pt-stack-md space-y-stack-md">
                        <label class="block font-label-md text-label-md text-on-surface-variant">Promoción <span class="font-normal text-outline font-label-sm text-label-sm">(opcional)</span></label>
                        <p class="font-body-sm text-body-sm text-on-surface">¿Quieres ofrecer este producto a un precio promocional con descuento?</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" id="btnDescuentoSi" onclick="aplicarOpcionDescuento(true)" class="rounded-xl border border-outline-variant bg-white px-4 py-3 font-label-sm text-label-sm text-on-surface-variant transition-all active:scale-[0.98]">Sí, aplicar descuento</button>
                            <button type="button" id="btnDescuentoNo" onclick="aplicarOpcionDescuento(false)" class="rounded-xl border border-primary bg-primary px-4 py-3 font-label-sm text-label-sm text-white shadow-sm transition-all active:scale-[0.98]">No, conservar el precio</button>
                        </div>
                        <div id="descuentoPanel" class="hidden space-y-stack-md">
                            <div>
                                <label for="prodDescuento" class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Porcentaje de descuento</label>
                                <div class="relative">
                                    <input type="text" name="descuento" id="prodDescuento" inputmode="decimal" autocomplete="off" class="w-full max-w-xs px-4 py-3 pr-12 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" placeholder="Ej. 15" oninput="updatePreview()" />
                                    <span class="absolute inset-y-0 right-4 flex items-center font-label-bold text-label-bold text-on-surface-variant">%</span>
                                </div>
                            </div>
                            <p class="font-label-sm text-label-sm text-primary mt-1 ml-1 hidden" id="precioFinalBox">Descuento de <span class="font-bold" id="descuentoMonto">B/ 0.00</span> · Precio final: <span class="font-bold" id="precioFinal">B/ 0.00</span></p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between py-stack-sm border-t border-outline-variant mt-stack-md">
                        <div>
                            <span class="block font-label-md text-label-md text-on-surface font-bold">¿Mostrarlo en la tienda?</span>
                            <span class="font-body-sm text-body-sm text-on-surface-variant">Si lo apagas, se guarda pero los clientes no lo ven.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="estado" value="0" />
                            <input type="checkbox" name="estado" value="1" checked id="prodEstado" class="sr-only peer" onchange="document.getElementById('estadoLabel').textContent = this.checked ? 'Activo' : 'Inactivo'" />
                            <div class="w-11 h-6 bg-surface-variant peer-focus:outline-none rounded-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:border-gray-300 after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:after:border-white peer-checked:bg-primary"></div>
                            <span class="ml-3 font-label-sm text-label-sm text-on-surface uppercase" id="estadoLabel">Activo</span>
                        </label>
                    </div>
                </div>

                <div data-paso="3" class="bg-surface-lowest border border-outline-variant rounded-xl p-6 lg:hidden">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">3. Fotos del producto</h3>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Fotos del producto</label>
                    <label for="imagenesFotos" class="fotos-drop-label w-full border-2 border-dashed border-outline-muted rounded-xl p-stack-lg flex flex-col items-center justify-center text-center cursor-pointer hover:bg-primary-container/5 transition-colors group">
                        <span class="material-symbols-outlined text-primary text-4xl mb-2 group-hover:scale-110 transition-transform">cloud_upload</span>
                        <span class="font-label-sm text-label-sm text-on-surface mb-1">Toca aquí para elegir tus fotos</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant">Entre 2 y 5 imágenes · JPG, PNG o WEBP · máx. 2 MB c/u</span>
                    </label>
                    <div class="relative mt-4 fotos-carousel">
    <button type="button" class="fotos-nav fotos-nav-prev" aria-label="Ver fotos anteriores" title="Ver fotos anteriores"><span class="material-symbols-outlined">chevron_left</span></button>
    <div class="flex gap-3 overflow-x-auto scroll-smooth fotos-preview-box px-1 py-1"></div>
    <button type="button" class="fotos-nav fotos-nav-next" aria-label="Ver más fotos" title="Ver más fotos"><span class="material-symbols-outlined">chevron_right</span></button>
</div>
                    <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1 fotos-help"></p>
                </div>

                <div data-paso="3" class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                    <label class="flex items-start gap-3 text-body-sm text-on-surface cursor-pointer">
                        <input type="checkbox" name="compromiso" value="1" id="compromiso" class="mt-1 h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary" required />
                        <span>Declaro que el producto que publico es de mi propia producción y cumple con las normas sanitarias.</span>
                    </label>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-end gap-3">
                    <a href="productor.php?accion=productos" class="w-full sm:w-auto px-6 py-3 rounded-xl border border-outline-variant text-on-surface font-semibold text-center hover:bg-surface-container-low transition-all">Cancelar</a>
                    <button type="button" id="btnAtras" onclick="irAPaso(pasoActual - 1)" class="hidden w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl border border-outline-variant px-6 py-3 text-sm font-semibold text-on-surface hover:bg-surface-container-low transition-all"><span class="material-symbols-outlined text-[20px]">arrow_back</span>Atrás</button>
                    <button type="button" id="btnSiguiente" onclick="siguientePaso()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition-all hover:bg-primary-dark active:scale-[0.98]">Siguiente<span class="material-symbols-outlined text-[20px]">arrow_forward</span></button>
                    <button type="submit" id="btnGuardar" name="crear_producto" class="hidden w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition-all hover:bg-primary-dark active:scale-[0.98]">
                        <span class="material-symbols-outlined text-[20px]">add</span>
                        Guardar producto
                    </button>
                </div>
            </div>

            <div class="lg:col-span-4 hidden lg:block">
                <div class="sticky top-24 flex flex-col gap-gutter">
                    <div data-paso="3" class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">3. Fotos del producto</h3>
                        <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Fotos del producto</label>
                        <label for="imagenesFotos" class="fotos-drop-label w-full border-2 border-dashed border-outline-muted rounded-xl p-stack-lg flex flex-col items-center justify-center text-center cursor-pointer hover:bg-primary-container/5 transition-colors group">
                            <span class="material-symbols-outlined text-primary text-4xl mb-2 group-hover:scale-110 transition-transform">cloud_upload</span>
                            <span class="font-label-sm text-label-sm text-on-surface mb-1">Toca aquí para elegir tus fotos</span>
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Entre 2 y 5 imágenes · JPG, PNG o WEBP · máx. 2 MB c/u</span>
                        </label>
                        <div class="relative mt-4 fotos-carousel">
    <button type="button" class="fotos-nav fotos-nav-prev" aria-label="Ver fotos anteriores" title="Ver fotos anteriores"><span class="material-symbols-outlined">chevron_left</span></button>
    <div class="flex gap-3 overflow-x-auto scroll-smooth fotos-preview-box px-1 py-1"></div>
    <button type="button" class="fotos-nav fotos-nav-next" aria-label="Ver más fotos" title="Ver más fotos"><span class="material-symbols-outlined">chevron_right</span></button>
</div>
                    <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1 fotos-help"></p>
                    </div>

                    <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">Así lo verán los clientes</h3>
                        <div class="border border-outline-variant rounded-xl overflow-hidden">
                            <div class="w-full aspect-video bg-surface-container relative overflow-hidden">
                                <img src="" alt="" id="previewImg" class="w-full h-full object-cover hidden" />
                                <div class="absolute inset-0 flex items-center justify-center text-on-surface-variant" id="previewImgPlaceholder">
                                    <span class="material-symbols-outlined text-4xl">image</span>
                                </div>
                                <div class="absolute top-3 left-3 bg-primary text-white px-3 py-1 rounded-full flex items-center gap-1 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">verified</span>
                                    <span class="font-label-sm text-label-sm">100% Orgánico</span>
                                </div>
                            </div>
                            <div class="p-stack-md">
                                <div class="flex justify-between items-start gap-2 mb-2">
                                    <h4 class="font-headline-sm text-headline-sm text-on-surface leading-tight" id="previewName">Nombre del producto</h4>
                                    <div class="bg-primary-fixed text-primary px-2 py-1 rounded text-sm font-bold whitespace-nowrap">
                                        <span id="previewPriceOld" class="hidden line-through text-on-surface-variant font-normal mr-1"></span><span id="previewPrice">B/ 0.00</span><span id="previewUnit">/kg</span>
                                    </div>
                                </div>
                                <p class="font-label-sm text-label-sm text-primary uppercase tracking-wider mb-1" id="previewCategory">Categoría</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant" id="previewProducer"></p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1 line-clamp-3" id="previewDescription">Describe tu producto: características, métodos de cultivo y más.</p>
                                <button type="button" class="w-full mt-4 bg-primary text-white py-3 rounded-lg flex items-center justify-center gap-2 font-semibold text-sm hover:bg-primary-dark transition-colors shadow-sm">
                                    <span class="material-symbols-outlined">shopping_cart</span>
                                    Agregar al Carrito
                                </button>
                            </div>
                        </div>
                        <p class="text-center font-label-sm text-label-sm text-on-surface-variant mt-4">La vista previa se actualiza mientras escribes.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const ESTANDARIZADOS = <?= $estandarizadosJson ?: '{}' ?>;

function populateProductSelect() {
    const cat = document.getElementById('prodCategoria').value;
    const sel = document.getElementById('prodEstandar');
    if (!cat) {
        sel.innerHTML = '<option value="">Selecciona una categoría primero</option>';
        document.getElementById('idProductoEstandar').value = '';
        return;
    }
    const items = ESTANDARIZADOS[cat] || [];
    sel.innerHTML = '';
    if (!items.length) {
        sel.innerHTML = '<option value="">Sin productos en esta categoría</option>';
        return;
    }
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Selecciona un producto';
    sel.appendChild(placeholder);
    items.forEach(function (p) {
        const o = document.createElement('option');
        o.value = p.id;
        o.textContent = p.nombre;
        sel.appendChild(o);
    });
}

function fillProductName() {
    const sel = document.getElementById('prodEstandar');
    const hidden = document.getElementById('idProductoEstandar');
    const aviso = document.getElementById('prodEstandarAviso');
    const avisoNombre = document.getElementById('prodEstandarNombre');
    if (sel.value) {
        hidden.value = sel.value;
        avisoNombre.textContent = sel.options[sel.selectedIndex].textContent;
        aviso.classList.remove('hidden');
    } else {
        hidden.value = '';
        aviso.classList.add('hidden');
    }
    actualizarUnidadesTomate(document.getElementById('prodUnidad'), nombreProductoNuevo() + ' ' + nombreEstandarElegido(), document.getElementById('prodUnidadAviso'));
    cargarSugerenciaPrecioNuevo();
}

function nombreEstandarElegido() {
    const sel = document.getElementById('prodEstandar');
    return sel && sel.value ? sel.options[sel.selectedIndex].textContent : '';
}

function nombreProductoNuevo() {
    return (document.getElementById('prodNombre')?.value || '').trim();
}

function actualizarUnidadesTomate(select, nombre, aviso) {
    if (!select) return false;
    const n = normalizarTextoUnidad(nombre);
    const esTomate = (REGLAS_UNIDAD.solo_peso || []).some(function (p) { return n.split(' ').some(function (w) { return w.indexOf(p) === 0; }); });
    Array.from(select.options).forEach(function (opcion) {
        const permitida = !esTomate || opcion.value === '' || ['Kg', 'lb'].includes(opcion.value);
        opcion.disabled = !permitida;
        opcion.hidden = !permitida;
    });
    if (esTomate && !['Kg', 'lb'].includes(select.value)) select.value = '';
    if (aviso) aviso.classList.toggle('hidden', !esTomate);
    return esTomate;
}

let unidadElegidaPorProductor = false;
let temporizadorUnidad = null;
let solicitudUnidad = 0;

// Sugiere como vender el producto (litro, docena, libra...) segun su nombre y categoria.
const REGLAS_UNIDAD = <?= json_encode(RecomendadorUnidad::reglas(), JSON_UNESCAPED_UNICODE) ?>;

function normalizarTextoUnidad(t) {
    return (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9 ]/g, '');
}

function calcularUnidadRecomendada(nombre, categoria) {
    const n = normalizarTextoUnidad(nombre);
    const c = normalizarTextoUnidad(categoria);
    for (const r of REGLAS_UNIDAD.producto) { if (n && n.includes(r[0])) return { unidad: r[1], motivo: r[3] }; }
    for (const r of REGLAS_UNIDAD.categoria) { if (c && c.includes(r[0])) return { unidad: r[1], motivo: r[3] }; }
    return null;
}

function recomendarUnidadNueva(forzar) {
    const select = document.getElementById('prodUnidad');
    const nota = document.getElementById('prodUnidadSugerida');
    if (!select || !nota) return;
    const cat = document.getElementById('prodCategoria');
    const catNombre = cat && cat.value ? cat.options[cat.selectedIndex].textContent : '';
    Array.from(select.options).forEach(function (o) { o.textContent = o.value || 'Selecciona'; });
    const est = document.getElementById('prodEstandar');
    const estNombre = est && est.value ? est.options[est.selectedIndex].textContent : '';
    const r = calcularUnidadRecomendada(estNombre, catNombre);
    const opcion = r ? Array.from(select.options).find(function (o) { return o.value === r.unidad && !o.disabled; }) : null;
    if (!opcion) {
        nota.textContent = forzar ? 'Elige el tipo de producto y el producto del catálogo para poder recomendarte cómo venderlo.' : '';
        nota.classList.toggle('hidden', !forzar);
        return;
    }
    opcion.textContent = opcion.value + ' (recomendado)';
    if (forzar || !unidadElegidaPorProductor || select.value === '') {
        select.value = r.unidad;
        unidadElegidaPorProductor = false;
        actualizarPrecioPorUnidad();
    }
    nota.textContent = r.motivo + ' Ya la dejamos elegida; si la vendes distinto, cámbiala aquí mismo.';
    nota.classList.remove('hidden');
}
function programarRecomendacionUnidad() {
    clearTimeout(temporizadorUnidad);
    temporizadorUnidad = setTimeout(function () { recomendarUnidadNueva(false); }, 150);
}

document.getElementById('prodUnidad')?.addEventListener('change', function () { unidadElegidaPorProductor = this.value !== ''; });
document.getElementById('prodCategoria')?.addEventListener('change', programarRecomendacionUnidad);
document.getElementById('prodEstandar')?.addEventListener('change', programarRecomendacionUnidad);
// Recomienda el precio segun el costo, la cantidad, las horas y el esfuerzo del productor.
async function recomendarPrecioPorCosto() {
    const caja = document.getElementById('precioCostoDetalle');
    const unidad = document.getElementById('prodUnidad')?.value || '';
    const est = document.getElementById('prodEstandar');
    const nombre = (est && est.value ? est.options[est.selectedIndex].textContent : '') || nombreProductoNuevo();
    caja.classList.remove('hidden');
    caja.textContent = 'Calculando…';
    const datos = new URLSearchParams({
        accion: 'recomendar_precio_costo',
        nombre: nombre,
        unidad_vendida: unidad,
        id_producto_estandar: document.getElementById('idProductoEstandar')?.value || '',
        costo_unitario: document.getElementById('prodCosto')?.value || '',
        cantidad: document.getElementById('prodCantidad')?.value || '',
        horas: document.getElementById('prodHoras')?.value || '',
        esfuerzo: document.getElementById('prodEsfuerzo')?.value || 'normal'
    });
    try {
        const r = await fetch('productor.php?accion=nuevo_producto', { method: 'POST', body: datos });
        const d = await r.json();
        if (d.status !== 'success') { caja.textContent = d.message || 'No se pudo calcular el precio.'; return; }
        document.getElementById('prodPrecio').value = Number(d.precio_recomendado).toFixed(2);
        document.getElementById('prodPrecio').dispatchEvent(new Event('input', { bubbles: true }));
        let t = '<b>Te recomendamos cobrar B/. ' + Number(d.precio_recomendado).toFixed(2) + (unidad ? ' por ' + unidad.toLowerCase() : '') + '.</b><br>' +
            'Producir cada uno te cuesta B/. ' + Number(d.costo_real_unidad).toFixed(2) + ' (incluye tu trabajo: B/. ' + Number(d.mano_de_obra).toFixed(2) + ' en total, a B/. ' + Number(d.tarifa_hora).toFixed(2) + ' la hora).<br>' +
            'Por debajo de B/. ' + Number(d.precio_minimo).toFixed(2) + ' perderías dinero. Si lo vendes todo, te quedan unos B/. ' + Number(d.ganancia_total).toFixed(2) + ' de ganancia, después de la comisión de DACHI (' + d.comision_porcentaje + ' %).';
        if (d.mercado) {
            const m = Number(d.mercado);
            t += '<br>En el mercado se paga cerca de B/. ' + m.toFixed(2) + '. ' +
                (Number(d.precio_recomendado) > m * 1.15 ? 'Tu precio queda por encima: podrían preferir otros productos, revisa tus costos.' :
                (Number(d.precio_recomendado) < m * 0.9 ? 'Tu precio está por debajo: podrías cobrar un poco más.' : 'Tu precio está en un buen rango.'));
        }
        caja.innerHTML = t;
    } catch (e) {
        caja.textContent = 'No se pudo calcular el precio. Intenta de nuevo.';
    }
}
// Pregunta "¿No sabes qué precio ponerle?": si dice que sí, se abren las preguntas para calcularlo.
function abrirAyudaPrecio(si) {
    const panel = document.getElementById('ayudaPrecioPanel');
    const btnSi = document.getElementById('btnAyudaPrecioSi');
    const btnNo = document.getElementById('btnAyudaPrecioNo');
    panel.classList.toggle('hidden', !si);
    const activo = ['border-primary', 'bg-primary', 'text-white'];
    const inactivo = ['border-outline-variant', 'bg-white', 'text-on-surface-variant'];
    (si ? btnSi : btnNo).classList.remove(...inactivo); (si ? btnSi : btnNo).classList.add(...activo);
    (si ? btnNo : btnSi).classList.remove(...activo); (si ? btnNo : btnSi).classList.add(...inactivo);
    if (si) { document.getElementById('prodCosto')?.focus(); }
}
function setStepState(i, state) {
    const circle = document.getElementById('step' + (i + 1) + 'Circle');
    const label = document.getElementById('step' + (i + 1) + 'Label');
    const status = document.getElementById('step' + (i + 1) + 'Status');
    if (!circle || !label || !status) return;

    if (state === 'done') {
        circle.className = 'circle done bg-primary text-primary-fixed';
        circle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12l5 5L20 6"/></svg>';
        label.className = 'title text-primary';
        status.textContent = 'Completado';
    } else if (state === 'active') {
        circle.className = 'circle active bg-primary text-primary-fixed';
        circle.innerHTML = (i + 1);
        label.className = 'title text-on-surface';
        status.textContent = 'Paso actual';
    } else {
        circle.className = 'circle upcoming';
        circle.innerHTML = (i + 1);
        label.className = 'title text-muted';
        status.textContent = 'Pendiente';
    }
}

function updateStepper() {
    for (let i = 0; i < 3; i++) {
        setStepState(i, i < pasoActual - 1 ? 'done' : (i === pasoActual - 1 ? 'active' : 'upcoming'));
    }
    const f1 = document.getElementById('connector1Fill'), f2 = document.getElementById('connector2Fill');
    if (f1) f1.style.width = pasoActual > 1 ? '100%' : '0%';
    if (f2) f2.style.width = pasoActual > 2 ? '100%' : '0%';
    return;
}
function updateStepperAnterior() {
    const nombre = (document.getElementById('prodNombre').value || '').trim();
    const descripcion = (document.getElementById('prodDescripcion').value || '').trim();
    const precio = parseFloat(document.getElementById('prodPrecio').value || '0');
    const unidad = (document.getElementById('prodUnidad').value || '').trim();
    const compromiso = document.getElementById('compromiso');

    const done1 = nombre !== '' && descripcion !== '';
    const done2 = !isNaN(precio) && precio > 0 && unidad !== '';
    const done3 = !!compromiso && compromiso.checked;
    const done = [done1, done2, done3];
    const firstIncomplete = done.indexOf(false);

    for (let i = 0; i < 3; i++) {
        if (done[i]) {
            setStepState(i, 'done');
        } else if (i === firstIncomplete) {
            setStepState(i, 'active');
        } else {
            setStepState(i, 'upcoming');
        }
    }

    const fill1 = document.getElementById('connector1Fill');
    const fill2 = document.getElementById('connector2Fill');
    if (fill1) fill1.style.width = done[0] ? '100%' : '0%';
    if (fill2) fill2.style.width = done[0] && done[1] ? '100%' : '0%';
}

function pintarBtnDescuento(btn, activo) {
    if (!btn) return;
    'border-primary bg-primary text-white shadow-sm border-outline-variant bg-surface-low text-on-surface bg-white text-on-surface-variant'.split(' ').forEach(function (c) {
        btn.classList.remove(c);
    });
    if (activo) {
        btn.classList.add('border-primary', 'bg-primary', 'text-white', 'shadow-sm');
    } else {
        btn.classList.add('border-outline-variant', 'bg-white', 'text-on-surface-variant');
    }
}

function actualizarPrecioPorUnidad() {
    var unidad = (document.getElementById('prodUnidad').value || '').trim();
    var esq = unidad ? unidad.charAt(0).toLowerCase() + unidad.slice(1) : 'unidad';
    document.getElementById('precioPor').textContent = esq;
    document.getElementById('precioEjemplo').textContent = 'Precio por unidad: B/. 1.50 por ' + esq;
    cargarSugerenciaPrecioNuevo();
}

let solicitudSugerenciaPrecio = 0;
let temporizadorSugerenciaPrecio;
async function cargarSugerenciaPrecioNuevo() {
    const caja = document.getElementById('precioSugerenciaNuevo');
    const nombre = (document.getElementById('prodNombre')?.value || '').trim();
    const unidad = document.getElementById('prodUnidad')?.value || '';
    if (!caja) return;
    if (!nombre || !unidad) {
        caja.classList.add('hidden');
        return;
    }
    const solicitud = ++solicitudSugerenciaPrecio;
    caja.textContent = 'Buscando precios comparables de DACHI…';
    caja.classList.remove('hidden');
    const datos = new URLSearchParams({
        accion: 'recomendar_precio',
        nombre,
        unidad_vendida: unidad,
        id_producto_estandar: document.getElementById('idProductoEstandar')?.value || '',
        costo_unitario: document.getElementById('prodCosto')?.value || '',
        descuento: document.getElementById('prodDescuento')?.value || ''
    });
    try {
        const respuesta = await fetch('productor.php?accion=nuevo_producto', { method: 'POST', body: datos });
        const resultado = await respuesta.json();
        if (solicitud !== solicitudSugerenciaPrecio) return;
        if (resultado.status !== 'success') {
            caja.textContent = resultado.message || 'No hay suficientes referencias para sugerir un precio.';
            return;
        }
        pintarSugerenciaPrecio(caja, resultado, function () {
            document.getElementById('prodPrecio').value = Number(resultado.precio_sugerido).toFixed(2);
            updatePreview();
            updateStepper();
        });
    } catch (error) {
        if (solicitud === solicitudSugerenciaPrecio) caja.textContent = 'No pudimos consultar los precios comparables ahora.';
    }
}

function programarSugerenciaPrecioNuevo() {
    clearTimeout(temporizadorSugerenciaPrecio);
    temporizadorSugerenciaPrecio = setTimeout(cargarSugerenciaPrecioNuevo, 350);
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

document.getElementById('prodCosto')?.addEventListener('input', programarSugerenciaPrecioNuevo);
document.getElementById('prodNombre')?.addEventListener('input', function () {
    actualizarUnidadesTomate(document.getElementById('prodUnidad'), nombreProductoNuevo() + ' ' + nombreEstandarElegido(), document.getElementById('prodUnidadAviso'));
    programarSugerenciaPrecioNuevo();
});
document.getElementById('prodDescuento')?.addEventListener('input', programarSugerenciaPrecioNuevo);

function aplicarOpcionDescuento(con) {
    const btnSi = document.getElementById('btnDescuentoSi');
    const btnNo = document.getElementById('btnDescuentoNo');
    const panel = document.getElementById('descuentoPanel');
    const input = document.getElementById('prodDescuento');
    if (!btnSi || !btnNo || !panel || !input) return;
    if (con) {
        pintarBtnDescuento(btnSi, true);
        pintarBtnDescuento(btnNo, false);
        panel.classList.remove('hidden');
        setTimeout(function () { input.focus(); }, 60);
    } else {
        pintarBtnDescuento(btnNo, true);
        pintarBtnDescuento(btnSi, false);
        panel.classList.add('hidden');
        if (input.value) input.value = '';
        updatePreview();
    }
}

function updatePreview() {
    const nombre = document.getElementById('prodNombre');
    const categoria = document.getElementById('prodCategoria');
    const productor = document.getElementById('prodProductor');
    const precio = document.getElementById('prodPrecio');
    const descuento = document.getElementById('prodDescuento');
    const unidad = document.getElementById('prodUnidad');
    const descripcion = document.getElementById('prodDescripcion');

    const elNombre = document.getElementById('previewName');
    const elCat = document.getElementById('previewCategory');
    const elProductor = document.getElementById('previewProducer');
    const elPrecio = document.getElementById('previewPrice');
    const elPrecioOld = document.getElementById('previewPriceOld');
    const elUnidad = document.getElementById('previewUnit');
    const elDesc = document.getElementById('previewDescription');

    if (nombre && elNombre) elNombre.textContent = nombre.value.trim() || 'Nombre del producto';
    if (categoria && elCat) elCat.textContent = categoria.value ? categoria.options[categoria.selectedIndex].textContent.trim() : 'Sin categoría';
    if (productor && elProductor) elProductor.textContent = productor.value || '';

    const pValor = precio && precio.value ? parseFloat(precio.value) : 0;
    const dValor = descuento && descuento.value ? parseFloat(descuento.value) : 0;
    const promoBlock = document.getElementById('promoDescuentoBlock');
    if (promoBlock) {
        if (pValor > 0) {
            promoBlock.classList.remove('hidden');
        } else {
            promoBlock.classList.add('hidden');
        }
    }
    const conDescuento = dValor > 0 && pValor > 0;
    const dMonto = conDescuento ? pValor * Math.min(dValor, 100) / 100 : 0;
    const precioFinal = conDescuento ? pValor - dMonto : pValor;

    if (precio && elPrecio) elPrecio.textContent = precioFinal > 0 ? 'B/ ' + precioFinal.toFixed(2) : 'B/ 0.00';
    if (elPrecioOld) {
        if (conDescuento) {
            elPrecioOld.textContent = 'B/ ' + pValor.toFixed(2);
            elPrecioOld.classList.remove('hidden');
        } else {
            elPrecioOld.classList.add('hidden');
        }
    }

    const precioFinalBox = document.getElementById('precioFinalBox');
    const precioFinalSpan = document.getElementById('precioFinal');
    const descuentoMonto = document.getElementById('descuentoMonto');
    if (precioFinalBox) {
        if (conDescuento) {
            precioFinalBox.classList.remove('hidden');
            if (precioFinalSpan) precioFinalSpan.textContent = 'B/ ' + precioFinal.toFixed(2);
            if (descuentoMonto) descuentoMonto.textContent = 'B/ ' + dMonto.toFixed(2);
        } else {
            precioFinalBox.classList.add('hidden');
        }
    }

    if (unidad && elUnidad) {
        const u = unidad.value ? unidad.options[unidad.selectedIndex].textContent.trim().toLowerCase() : '';
        elUnidad.textContent = u ? '/' + u : '/kg';
    }
    if (descripcion && elDesc) elDesc.textContent = descripcion.value.trim() || 'Describe tu producto: características, métodos de cultivo y más.';
    updateStepper();
}

function contarFotos() {
    return fotosArchivos.length;
}

function actualizarAyudaFotos() {
    const n = contarFotos();
    document.querySelectorAll('.fotos-help').forEach(function (el) {
        el.classList.remove('text-error', 'text-primary');
        if (n === 0) {
            el.textContent = '';
        } else if (n < 2) {
            el.classList.add('text-error');
            el.textContent = 'Necesitas al menos 2 imágenes (llevas ' + n + '). La primera imagen es la del catálogo.';
        } else if (n > 5) {
            el.classList.add('text-error');
            el.textContent = 'Máximo 5 imágenes (escogiste ' + n + ').';
        } else {
            el.classList.add('text-primary');
            el.textContent = '¡Perfecto! ' + n + ' imágenes de 5 - mínimo 2.';
        }
    });
}

let fotosArchivos = [];
let indicePrincipal = 0;

function guardarIndicePrincipal() {
    const hidden = document.getElementById('imagenPrincipalHidden');
    if (hidden) hidden.value = String(indicePrincipal);
}

function crearMiniatura(file, nombre, indice) {
    const contenedor = document.createElement('div');
    contenedor.className = 'relative shrink-0 fotos-miniatura';
    contenedor.style.width = '96px';
    contenedor.style.height = '96px';

    const img = document.createElement('img');
    img.className = 'w-full h-full rounded-xl object-cover border border-outline-variant';
    img.style.width = '100%';
    img.style.height = '100%';
    img.style.objectFit = 'cover';
    img.style.display = 'block';
    img.alt = nombre || '';
    img.src = URL.createObjectURL(file);
    img.onerror = function () {
        const fallback = document.createElement('div');
        fallback.className = 'w-full h-full rounded-xl border border-outline-variant flex flex-col items-center justify-center gap-0.5 bg-surface-container text-center px-1';
        fallback.style.width = '96px';
        fallback.style.height = '96px';
        fallback.innerHTML = '<span class="material-symbols-outlined text-lg text-outline">broken_image</span><span class="text-[10px] leading-tight text-on-surface-variant">No se pudo previsualizar</span>';
        img.replaceWith(fallback);
    };

    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'fotos-principal-btn absolute top-1 right-1 w-7 h-7 rounded-full flex items-center justify-center shadow-sm transition-colors';
    boton.title = 'Usar esta foto como imagen principal del catálogo';
    boton.style.background = 'rgba(255,255,255,0.92)';
    boton.innerHTML = '<span class="material-symbols-outlined text-[18px]">star_border</span>';
    boton.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        fijarPrincipal(indice);
    });

    const botonQuitar = document.createElement('button');
    botonQuitar.type = 'button';
    botonQuitar.className = 'fotos-quitar-btn absolute top-1 left-1 w-7 h-7 rounded-full flex items-center justify-center shadow-sm transition-colors';
    botonQuitar.title = 'Quitar esta foto';
    botonQuitar.style.background = 'rgba(255,255,255,0.92)';
    botonQuitar.innerHTML = '<span class="material-symbols-outlined text-[18px]">close</span>';
    botonQuitar.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        eliminarFoto(indice);
    });

    contenedor.appendChild(img);
    contenedor.appendChild(boton);
    contenedor.appendChild(botonQuitar);
    return contenedor;
}

function actualizarBadgesPrincipal() {
    document.querySelectorAll('.fotos-carousel').forEach(function (carousel) {
        const items = carousel.querySelectorAll('.fotos-miniatura');
        items.forEach(function (item, i) {
            const btn = item.querySelector('.fotos-principal-btn');
            if (!btn) return;
            const esPrincipal = i === indicePrincipal;
            btn.classList.toggle('fotos-principal-active', esPrincipal);
            btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">' + (esPrincipal ? 'star' : 'star_border') + '</span>';
            btn.querySelector('span').style.color = esPrincipal ? '#F59E0B' : '#6B7280';
            item.classList.toggle('fotos-miniatura-principal', esPrincipal);
        });
    });
}

function actualizarCarruseles() {
    const hayVarias = fotosArchivos.length > 1;
    document.querySelectorAll('.fotos-carousel').forEach(function (carousel) {
        const box = carousel.querySelector('.fotos-preview-box');
        const prev = carousel.querySelector('.fotos-nav-prev');
        const next = carousel.querySelector('.fotos-nav-next');
        if (!box || !prev || !next) return;
        prev.style.display = hayVarias ? 'flex' : 'none';
        next.style.display = hayVarias ? 'flex' : 'none';
    });
}

function renderMiniaturas() {
    if (indicePrincipal >= fotosArchivos.length) indicePrincipal = 0;
    document.querySelectorAll('.fotos-preview-box').forEach(function (box) {
        box.innerHTML = '';
        for (let i = 0; i < fotosArchivos.length; i++) {
            box.appendChild(crearMiniatura(fotosArchivos[i], fotosArchivos[i].name, i));
        }
    });
    actualizarBadgesPrincipal();
    actualizarCarruseles();
}

function fijarPrincipal(indice) {
    if (indice < 0 || indice >= fotosArchivos.length) return;
    indicePrincipal = indice;
    guardarIndicePrincipal();
    actualizarBadgesPrincipal();
    refrescarPreviewPrincipal();
}

function eliminarFoto(indice) {
    if (indice < 0 || indice >= fotosArchivos.length) return;
    fotosArchivos.splice(indice, 1);
    if (indicePrincipal === indice) {
        indicePrincipal = fotosArchivos.length > 0 ? 0 : 0;
    } else if (indicePrincipal > indice) {
        indicePrincipal = indicePrincipal - 1;
    }
    guardarIndicePrincipal();
    actualizarInputFotos();
    renderMiniaturas();
    refrescarPreviewPrincipal();
    actualizarAyudaFotos();
}

function actualizarInputFotos() {
    const input = document.getElementById('imagenesFotos');
    if (!input) return;
    const dt = new DataTransfer();
    fotosArchivos.forEach(function (f) { dt.items.add(f); });
    input.files = dt.files;
}

function refrescarPreviewPrincipal() {
    const previewImg = document.getElementById('previewImg');
    const placeholder = document.getElementById('previewImgPlaceholder');
    if (!previewImg) return;
    if (fotosArchivos.length === 0) {
        previewImg.src = '';
        previewImg.classList.add('hidden');
        if (placeholder) placeholder.classList.remove('hidden');
        return;
    }
    previewImg.onerror = function () {
        previewImg.classList.add('hidden');
        if (placeholder) placeholder.classList.remove('hidden');
    };
    previewImg.src = URL.createObjectURL(fotosArchivos[indicePrincipal]);
    previewImg.classList.remove('hidden');
    if (placeholder) placeholder.classList.add('hidden');
}

function agregarFotos(nuevos) {
    const listaNueva = Array.from(nuevos || []);
    if (listaNueva.length === 0) return;
    const combinados = fotosArchivos.concat(listaNueva);
    if (combinados.length > 5) {
        alert('Máximo 5 imágenes por producto.');
        actualizarInputFotos();
        renderMiniaturas();
        actualizarAyudaFotos();
        return;
    }
    fotosArchivos = combinados;
    actualizarInputFotos();
    guardarIndicePrincipal();
    renderMiniaturas();
    refrescarPreviewPrincipal();
    actualizarAyudaFotos();
}

function previewFotos() {
    const input = document.getElementById('imagenesFotos');
    agregarFotos(input ? input.files : null);
}

function validarFotos() {
    const n = contarFotos();
    actualizarAyudaFotos();
    if (n >= 2 && typeof mostrarErrorFotos === 'function') { mostrarErrorFotos(''); }
    return n >= 2;
}

function soloNumerosDecimales(input, maxDecimales) {
    if (!input) return;
    input.addEventListener('input', function () {
        var limpio = input.value.replace(/[^\d.]/g, '');
        var idx = limpio.indexOf('.');
        if (idx !== -1) {
            var entero = limpio.slice(0, idx).replace(/\./g, '');
            var dec = limpio.slice(idx + 1).replace(/\./g, '');
            if (dec.length > maxDecimales) dec = dec.slice(0, maxDecimales);
            limpio = entero + (dec !== '' ? '.' + dec : '.');
        }
        if (limpio !== input.value) input.value = limpio;
    });
    input.addEventListener('keydown', function (e) {
        if (e.key.length === 1 && !/[0-9.]/.test(e.key)) {
            e.preventDefault();
        }
    });
}

function validarNombre() {
    const nombre = document.getElementById('prodNombre');
    const help = document.getElementById('prodNombreHelp');
    if (!nombre || !help) return true;
    const valor = nombre.value;

    help.classList.remove('text-error', 'text-primary');
    if (valor.trim() === '') {
        help.textContent = '';
        return true;
    }
    if (!/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/.test(valor)) {
        help.textContent = '';
        return false;
    }
    if (valor.length === 30) {
        help.classList.add('text-primary');
        help.textContent = 'Llegaste al máximo permitido: 30 caracteres.';
    } else {
        help.classList.add('text-primary');
        help.textContent = 'Te quedan ' + (30 - valor.length) + ' caracteres de 30.';
    }
    return true;
}

function validarDescripcion() {
    const desc = document.getElementById('prodDescripcion');
    const help = document.getElementById('prodDescripcionHelp');
    if (!desc || !help) return true;
    const palabras = desc.value.trim().split(/\s+/).filter(Boolean).length;
    const MIN = 40;
    const MAX = 120;

    help.classList.remove('text-error', 'text-primary');
    if (desc.value.trim() === '') {
        help.textContent = 'Palabras: 0 de ' + MIN + ' como mínimo.';
        return false;
    }
    if (palabras < MIN || palabras > MAX) {
        help.textContent = 'Palabras: ' + palabras + ' (debe tener entre ' + MIN + ' y ' + MAX + ').';
        return false;
    }
    if (palabras <= 59) {
        help.classList.add('text-primary');
        help.textContent = '¡Bien! Ya superaste el mínimo (' + palabras + '). Si puedes, apunta a ' + MIN + '–100 palabras para un mejor resultado.';
    } else {
        help.classList.add('text-primary');
        help.textContent = '¡Perfecto! Tu descripción tiene ' + palabras + ' palabras, dentro del rango ideal (' + MIN + '–100).';
    }
    return true;
}

let pasoActual = 1;
function irAPaso(n) {
    pasoActual = Math.max(1, Math.min(3, n));
    document.querySelectorAll('[data-paso]').forEach(function (el) {
        el.style.display = Number(el.dataset.paso) === pasoActual ? '' : 'none';
    });
    document.getElementById('btnAtras').classList.toggle('hidden', pasoActual === 1);
    document.getElementById('btnSiguiente').classList.toggle('hidden', pasoActual === 3);
    document.getElementById('btnGuardar').classList.toggle('hidden', pasoActual !== 3);
    updateStepper();
    // Al cambiar de paso se muestra la parte de arriba (título y barra de pasos).
    setTimeout(function () {
        const titulo = document.querySelector('h1') || document.querySelector('.stepper');
        if (titulo) { titulo.style.scrollMarginTop = '110px'; titulo.scrollIntoView({ block: 'start', behavior: 'smooth' }); }
        else { window.scrollTo({ top: 0, behavior: 'smooth' }); }
    }, 30);
}
function siguientePaso() {
    if (pasoActual === 1) { validarNombre(); validarDescripcion(); }
    let ok = true;
    document.querySelectorAll('[data-paso="' + pasoActual + '"]').forEach(function (c) {
        if (c.getClientRects().length && !DachiValidar.revisarTodo(c)) { ok = false; }
    });
    if (ok) { irAPaso(pasoActual + 1); }
}
function validarFormulario() {
    if (pasoActual < 3) { siguientePaso(); return false; }
    validarNombre();
    validarDescripcion();
    const okCampos = DachiValidar.revisarTodo(document.querySelector('form.pd-form'));
    const okFotos = validarFotos();
    if (!okCampos) { return false; }
    if (!okFotos) {
        mostrarErrorFotos('Faltan fotos: agrega al menos 2 imágenes del producto (máximo 5).');
        return false;
    }
    return true;
}
function mostrarErrorFotos(msg) {
    document.querySelectorAll('.fotos-drop-label').forEach(function (l) {
        if (msg) { DachiValidar.error(l, msg); } else { DachiValidar.ok(l); }
    });
    const l = Array.from(document.querySelectorAll('.fotos-drop-label')).find(function (x) { return x.getClientRects().length; });
    if (l && msg) { l.scrollIntoView({ block: 'center' }); }
}
document.addEventListener('DOMContentLoaded', function () {
    const V = DachiValidar;
    irAPaso(1);
    V.campo('prodCategoria', { vacio: 'Elige el tipo de producto. Ejemplo: Frutas.' });
    V.campo('prodEstandar', { vacio: 'Elige el producto de la lista. Si no sabes, primero elige el tipo de producto.' });
    V.campo('prodNombre', { tipo: 'letras', etiqueta: 'el nombre del producto', vacio: 'Escribe el nombre del producto, de 3 a 30 letras. Ejemplo: Mango verde.', minLen: 3, maxLen: 30 });
    V.campo('prodDescripcion', { etiqueta: 'la descripción', vacio: 'Escribe la descripción: qué es el producto, su origen y una característica importante (mínimo 40 palabras).', palabras: [40, 120] });
    V.campo('prodUnidad', { vacio: 'Elige cómo lo vendes: kilo, libra, docena, unidad, litro o caja.' });
    V.campo('prodPrecio', { tipo: 'decimal', etiqueta: 'el precio', vacio: 'Escribe el precio del producto. Ejemplo: 2.50.', min: 0, minExclusivo: true, max: 9999.99, prefijo: 'B/. ' });
    V.campo('prodCantidad', { tipo: 'entero', etiqueta: 'la cantidad', vacio: 'Escribe cuántas unidades tienes para vender. Ejemplo: 50.', min: 1, max: 99999 });
    V.campo('prodDescuento', {
        tipo: 'decimal', etiqueta: 'el descuento', min: 1, max: 90, sufijo: ' %',
        vacio: 'Escribe el porcentaje de descuento (entre 1 y 90). Ejemplo: 15, o elige "No, conservar el precio".',
        requerido: function () { const p = document.getElementById('descuentoPanel'); return !!p && !p.classList.contains('hidden'); }
    });
    V.campo('compromiso', { vacio: 'Marca la casilla para confirmar que el producto es de tu propia producción.', ancla: function (el) { return el.closest('label'); } });
    const fotosInput = document.getElementById('imagenesFotos');
    if (fotosInput) { fotosInput.addEventListener('change', function () { setTimeout(function () { if (validarFotos()) { mostrarErrorFotos(''); } }, 50); }); }

    const ids = ['prodNombre', 'prodDescripcion', 'prodPrecio', 'prodDescuento', 'prodCategoria', 'prodProductor'];
    ids.forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        }
    });
    const nombre = document.getElementById('prodNombre');
    if (nombre) {
        nombre.addEventListener('input', validarNombre);
        nombre.addEventListener('blur', validarNombre);
    }
    const descripcion = document.getElementById('prodDescripcion');
    if (descripcion) {
        descripcion.addEventListener('input', validarDescripcion);
        descripcion.addEventListener('blur', validarDescripcion);
    }
    const unidad = document.getElementById('prodUnidad');
    if (unidad) unidad.addEventListener('change', updatePreview);
    const compromiso = document.getElementById('compromiso');
    if (compromiso) compromiso.addEventListener('change', updateStepper);

    document.querySelectorAll('.fotos-drop-label').forEach(function (label) {
        label.addEventListener('dragover', function (e) {
            e.preventDefault();
            label.classList.add('drop-active');
        });
        label.addEventListener('dragleave', function () {
            label.classList.remove('drop-active');
        });
        label.addEventListener('drop', function (e) {
            e.preventDefault();
            label.classList.remove('drop-active');
            const files = e.dataTransfer && e.dataTransfer.files;
            if (!files || files.length === 0) return;
            agregarFotos(files);
        });
    });

    document.querySelectorAll('.fotos-carousel').forEach(function (carousel) {
        const box = carousel.querySelector('.fotos-preview-box');
        const prev = carousel.querySelector('.fotos-nav-prev');
        const next = carousel.querySelector('.fotos-nav-next');
        if (prev && box) {
            prev.addEventListener('click', function () {
                box.scrollBy({ left: -240, behavior: 'smooth' });
            });
        }
        if (next && box) {
            next.addEventListener('click', function () {
                box.scrollBy({ left: 240, behavior: 'smooth' });
            });
        }
    });
    window.addEventListener('resize', actualizarCarruseles);

    updatePreview();
    actualizarAyudaFotos();
});

// Sugiere un lote: 3 letras del producto + fecha de cosecha (DDMMAA).
document.getElementById('prodLoteSugerir')?.addEventListener('click', function () {
    const nombre = (document.getElementById('prodNombre')?.value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z]/g, '').toUpperCase().slice(0, 3);
    const fecha = document.getElementById('prodFechaCosecha')?.value || new Date().toISOString().slice(0, 10);
    const [a, m, d] = fecha.split('-');
    document.getElementById('prodLote').value = (nombre || 'LOT') + '-' + d + m + a.slice(2);
});
</script>

<style>
    .stepper {
        --step-ring-soft: #e4f3ea;
        --step-ring-green: #11663c;
        --step-ring-glow: rgba(17, 102, 60, 0.15);
        display: flex;
        align-items: flex-start;
    }

    html.dark .stepper {
        --step-ring-soft: #1a4d38;
        --step-ring-green: #83db9f;
        --step-ring-glow: rgba(131, 219, 159, 0.18);
    }

    .stepper .step {
        display: flex;
        flex-direction: column;
        align-items: center;
        flex: 0 0 auto;
        opacity: 0;
        transform: translateY(6px);
        animation: dachiStepIn 0.5s ease forwards;
    }

    .stepper .step:nth-child(1) { animation-delay: 0.05s; }
    .stepper .step:nth-child(3) { animation-delay: 0.35s; }
    .stepper .step:nth-child(5) { animation-delay: 0.65s; }

    @keyframes dachiStepIn {
        to { opacity: 1; transform: translateY(0); }
    }

    .stepper .circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 600;
        position: relative;
        transition: box-shadow 0.3s ease;
    }

    .stepper .circle.done svg {
        width: 16px;
        height: 16px;
    }

    .stepper .circle.done svg path {
        stroke-dasharray: 20;
        stroke-dashoffset: 20;
        animation: dachiDrawCheck 0.4s ease forwards 0.5s;
    }

    @keyframes dachiDrawCheck {
        to { stroke-dashoffset: 0; }
    }

    .stepper .circle.active {
        width: 40px;
        height: 40px;
        font-size: 15px;
        animation: dachiPulse 2.2s ease-in-out infinite;
    }

    @keyframes dachiPulse {
        0%, 100% { box-shadow: 0 0 0 4px var(--step-ring-soft), 0 0 0 5px var(--step-ring-green); }
        50% { box-shadow: 0 0 0 4px var(--step-ring-soft), 0 0 0 5px var(--step-ring-green), 0 0 0 9px var(--step-ring-glow); }
    }

    .stepper .circle.upcoming {
        background: #fff;
        border: 1.5px solid #c1c8c4;
        color: #717976;
        font-size: 13px;
        font-weight: 500;
    }

    html.dark .stepper .circle.upcoming {
        background: #18211c;
        border-color: #34443b;
        color: #9fab9a;
    }

    .stepper .label {
        margin-top: 10px;
        text-align: center;
    }

    .stepper .label .title {
        font-size: 13px;
        font-weight: 600;
    }

    .stepper .label .status {
        font-size: 12px;
        margin-top: 2px;
    }

    .stepper .connector {
        flex: 1 1 auto;
        height: 2px;
        background: #c1c8c4;
        margin-top: 18px;
        position: relative;
        overflow: hidden;
        border-radius: 2px;
    }

    html.dark .stepper .connector {
        background: #34443b;
    }

    .stepper .connector .fill {
        position: absolute;
        top: 0;
        left: 0;
        height: 100%;
        width: 0%;
        transition: width 0.5s ease;
    }

    .fotos-drop-label.drop-active {
        border-color: #11663c !important;
        background: rgba(17, 102, 60, 0.06) !important;
    }

    html.dark .fotos-drop-label.drop-active {
        border-color: #83db9f !important;
        background: rgba(131, 219, 159, 0.08) !important;
    }

    .fotos-preview-box {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .fotos-preview-box::-webkit-scrollbar {
        display: none;
    }

    .fotos-carousel {
        padding: 2px 0;
    }

    .fotos-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 10;
        width: 30px;
        height: 30px;
        border-radius: 9999px;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border: 1px solid #c1c8c4;
        color: #11663c;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        cursor: pointer;
        transition: background 0.2s ease, color 0.2s ease;
        display: none;
    }
    .fotos-nav:hover {
        background: #11663c;
        color: #ffffff;
    }
    .fotos-nav .material-symbols-outlined {
        font-size: 20px;
    }

    html.dark .fotos-nav {
        background: #18211c;
        border-color: #34443b;
        color: #83db9f;
    }
    html.dark .fotos-nav:hover {
        background: #83db9f;
        color: #18211c;
    }

    .fotos-nav-prev { left: 2px; }
    .fotos-nav-next { right: 2px; }

    .fotos-miniatura-principal img {
        box-shadow: 0 0 0 2px #11663c;
    }
    html.dark .fotos-miniatura-principal img {
        box-shadow: 0 0 0 2px #83db9f;
    }

    .fotos-principal-active .material-symbols-outlined {
        font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 20;
    }

    .fotos-quitar-btn .material-symbols-outlined {
        font-size: 16px;
        color: #57615b;
    }
    .fotos-quitar-btn:hover {
        background: #ffdad6 !important;
    }
    .fotos-quitar-btn:hover .material-symbols-outlined {
        color: #ba1a1a;
    }
    html.dark .fotos-quitar-btn {
        background: #28342d !important;
    }
    html.dark .fotos-quitar-btn .material-symbols-outlined {
        color: #aebbb3;
    }
    html.dark .fotos-quitar-btn:hover {
        background: rgba(147, 0, 10, 0.4) !important;
    }
    html.dark .fotos-quitar-btn:hover .material-symbols-outlined {
        color: #ffb4ab;
    }
</style>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
