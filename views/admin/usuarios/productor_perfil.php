<div class="mb-6">
    <a href="admin.php?accion=listar_productores" class="inline-flex items-center gap-1.5 text-sm font-semibold text-muted hover:text-primary transition-colors">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        Volver al listado
    </a>
</div>

<div class="bg-primary text-white rounded-xl p-8 mb-gutter relative overflow-hidden flex flex-col md:flex-row items-center md:items-start gap-6 botanical-shadow">
    <div class="absolute top-0 right-0 w-64 h-64 bg-primary-container opacity-50 rounded-full blur-3xl -translate-y-1/2 translate-x-1/4 pointer-events-none"></div>
    <div class="w-24 h-24 rounded-full border-2 border-primary-fixed flex items-center justify-center bg-transparent z-10 shrink-0">
        <span class="font-headline-md text-headline-md text-white"><?= mb_strtoupper(mb_substr($productor['nombre'] ?? '?', 0, 1)) . mb_strtoupper(mb_substr($productor['apellido'] ?? '', 0, 1)) ?></span>
    </div>
    <div class="flex-1 z-10 text-center md:text-left">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-2">
            <h1 class="font-headline-lg text-headline-lg text-white"><?= htmlspecialchars(($productor['nombre'] ?? '') . ' ' . ($productor['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>
            <span class="bg-success-badge-bg text-success-badge-text font-pill-text text-pill-text px-3 py-1 rounded-full uppercase tracking-widest self-center md:self-auto">
                <?= ($productor['estado'] ?? 'activo') === 'activo' ? 'ACTIVO' : 'INACTIVO' ?>
            </span>
        </div>
        <div class="flex flex-col md:flex-row gap-4 md:gap-8 text-primary-fixed font-body-sm text-body-sm mt-4">
            <div class="flex items-center justify-center md:justify-start gap-2">
                <span class="material-symbols-outlined text-sm">mail</span>
                <?= htmlspecialchars($productor['correo'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php if (!empty($productor['telefono'])): ?>
            <div class="flex items-center justify-center md:justify-start gap-2">
                <span class="material-symbols-outlined text-sm">phone</span>
                <?= htmlspecialchars($productor['telefono'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>
        </div>
        <div class="mt-4 text-primary-fixed-dim font-label-sm text-label-sm text-right">
            Miembro desde <?= !empty($productor['fecha_registro']) ? date('M Y', strtotime($productor['fecha_registro'])) : '—' ?>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter mb-stack-lg">
    <div class="lg:col-span-4 flex flex-col gap-gutter">
        <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-primary">
            <div class="flex items-center gap-2 mb-4 text-secondary">
                <span class="material-symbols-outlined text-[18px]">contact_page</span>
                <h3 class="font-label-bold text-label-bold uppercase tracking-wider">INFORMACIÓN PERSONAL</h3>
            </div>
            <div class="space-y-4">
                <div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1">Nombre Completo</p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars(($productor['nombre'] ?? '') . ' ' . ($productor['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <?php if (!empty($productor['cedula'])): ?>
                <div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1">Cédula</p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($productor['cedula'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <?php endif; ?>
                <div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1">Correo</p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($productor['correo'] ?? '—', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
<div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1">Teléfono</p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($productor['telefono'] ?? '—', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
    </div>
</div>

        <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-secondary">
            <div class="flex items-center gap-2 mb-4 text-secondary">
                <span class="material-symbols-outlined text-[18px]">storefront</span>
                <h3 class="font-label-bold text-label-bold uppercase tracking-wider">DATOS DEL NEGOCIO</h3>
            </div>
            <?php
            $datosNegocio = [];
            if (!empty($productor['nombre_negocio']))      $datosNegocio['Nombre del Negocio'] = $productor['nombre_negocio'];
            if (!empty($productor['tipo_productor']))      $datosNegocio['Tipo de Productor'] = $productor['tipo_productor'];
            if (!empty($productor['tipos_producto']))      $datosNegocio['Tipos de Producto'] = $productor['tipos_producto'];
            if (!empty($productor['descripcion_negocio'])) $datosNegocio['Descripción'] = $productor['descripcion_negocio'];
            ?>
            <?php if (count($datosNegocio) > 0): ?>
            <div class="space-y-4">
                <?php foreach ($datosNegocio as $etiqueta => $valor): ?>
                <div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1"><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= nl2br(htmlspecialchars($valor, ENT_QUOTES, 'UTF-8')) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p class="font-body-md text-body-md text-on-surface font-medium">No registrados</p>
            <?php endif; ?>
        </div>

<div class="fixed inset-0 bg-black/40 z-[300] hidden" id="profileDetailsOverlay" onclick="closeProductDetails()"></div>
<div class="fixed top-0 right-0 h-full w-full max-w-lg bg-white z-[310] shadow-2xl translate-x-full transition-transform duration-300 ease-out overflow-y-auto" id="profileDetailsPanel">
    <div class="sticky top-0 bg-white border-b border-outline-variant/50 z-10 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-xl bg-surface-container-low overflow-hidden flex items-center justify-center text-outline flex-none border border-outline-variant/30" id="pdImageBox">
                <span class="material-symbols-outlined text-[24px]">image</span>
                <img class="w-full h-full object-cover hidden" id="pdImage" />
            </div>
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary" id="pdName"></h3>
                <p class="text-body-sm text-secondary mt-0.5" id="pdCategory"></p>
            </div>
        </div>
        <button class="p-2 hover:bg-surface-container-low rounded-full flex-none" onclick="closeProductDetails()"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="p-6 space-y-5">
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Código</p>
                <p class="font-label-bold text-label-bold text-on-surface font-mono" id="pdCode"></p>
            </div>
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Estado</p>
                <p id="pdStatus"></p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-primary/5 rounded-2xl p-4 border border-primary/10">
                <p class="font-label-sm text-label-sm text-primary uppercase tracking-wider mb-1">Precio</p>
                <p class="font-headline-md text-headline-md font-bold text-primary" id="pdPrice"></p>
            </div>
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Stock</p>
                <p class="font-headline-md text-headline-md font-bold text-on-surface" id="pdStock"></p>
            </div>
        </div>
        <div class="bg-surface-container-low/60 rounded-2xl p-4">
            <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Producto del catálogo (estándar)</p>
            <p class="font-body-md text-on-surface font-medium" id="pdEstandar">—</p>
        </div>
        <div class="bg-surface-container-low/60 rounded-2xl p-4">
            <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Descripción</p>
            <p class="text-body-md text-on-surface leading-relaxed" id="pdDescription">Sin descripción</p>
        </div>
        <div class="bg-surface-container-low/60 rounded-2xl p-4">
            <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Galería de imágenes</p>
            <div class="flex flex-wrap gap-3" id="pdGallery"></div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Publicación</p>
                <p class="font-label-bold text-label-bold text-on-surface" id="pdDate"></p>
            </div>
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Actualización</p>
                <p class="font-label-bold text-label-bold text-on-surface" id="pdUpdated"></p>
            </div>
        </div>
        <div class="bg-error-container/20 rounded-2xl p-4 hidden border border-error/20" id="pdReasonBox">
            <p class="font-label-sm text-label-sm text-error uppercase tracking-wider mb-1">Motivo de rechazo</p>
            <p class="text-body-sm text-error" id="pdReason"></p>
        </div>
        <div class="border-t border-outline-variant/30 pt-4 flex gap-3">
            <button class="flex-1 px-4 py-3 rounded-xl bg-primary text-white font-semibold hover:bg-primary/90 transition-all" onclick="openEditProdProductorModal(selectedProd)" type="button">
                <span class="material-symbols-outlined text-[18px] align-text-bottom mr-1">edit</span>Editar producto
            </button>
            <button class="flex-1 px-4 py-3 rounded-xl border border-outline-variant text-on-surface font-semibold hover:bg-surface-container-low transition-all" onclick="closeProductDetails()" type="button">Cerrar</button>
        </div>
    </div>
</div>

<script>
function closeProductDetails() {
    document.getElementById('profileDetailsPanel').classList.add('translate-x-full');
    setTimeout(() => document.getElementById('profileDetailsOverlay').classList.add('hidden'), 300);
}
var selectedProd = null;
function openProductDetails(prod) {
    selectedProd = prod;
    document.getElementById('pdName').textContent = prod.nombre || '—';
    var estNom = prod.estandar_nombre ? prod.estandar_nombre + ' — ' : '';
    document.getElementById('pdCategory').textContent = estNom + (prod.categoria || 'Sin categoría');
    document.getElementById('pdCode').textContent = prod.codigo || ('#' + prod.id);
    document.getElementById('pdPrice').textContent = '$' + (parseFloat(prod.precio) || 0).toFixed(2);
    document.getElementById('pdStock').textContent = prod.stock ?? prod.cantidad ?? 0;
    document.getElementById('pdDescription').textContent = prod.descripcion || 'Sin descripción';
    document.getElementById('pdDate').textContent = prod.created_at ? new Date(prod.created_at.replace(' ', 'T')).toLocaleDateString('es-PA', { year: 'numeric', month: 'long', day: 'numeric' }) : '—';
    document.getElementById('pdUpdated').textContent = prod.updated_at ? new Date(prod.updated_at.replace(' ', 'T')).toLocaleDateString('es-PA', { year: 'numeric', month: 'long', day: 'numeric' }) : '—';
    document.getElementById('pdEstandar').textContent = prod.estandar_nombre || '—';

    const imgBox = document.getElementById('pdImageBox');
    const img = document.getElementById('pdImage');
    if (prod.imagen) {
        img.src = prod.imagen;
        img.classList.remove('hidden');
        imgBox.querySelector('span')?.classList.add('hidden');
    } else {
        img.classList.add('hidden');
        imgBox.querySelector('span')?.classList.remove('hidden');
    }

    const est = prod.estado_aprobacion || 'pendiente';
    const badge = document.getElementById('pdStatus');
    const classes = { aprobado: 'estado-aprobado', pendiente: 'estado-pendiente', rechazado: 'estado-rechazado', inactivo: 'estado-inactivo' };
    const labels = { aprobado: 'Aprobado', pendiente: 'Pendiente', rechazado: 'Rechazado', inactivo: 'Inactivo' };
    badge.className = 'estado-badge ' + (classes[est] || 'estado-pendiente');
    badge.textContent = labels[est] || 'Pendiente';

    const reasonBox = document.getElementById('pdReasonBox');
    const reasonText = document.getElementById('pdReason');
    if (est === 'rechazado' && prod.motivo_rechazo) {
        reasonBox.classList.remove('hidden');
        reasonText.textContent = prod.motivo_rechazo;
    } else {
        reasonBox.classList.add('hidden');
    }

    const all = [prod.imagen].concat((prod.galeria || []).map(function (g) { return g.ruta; })).filter(Boolean);
    const gallery = document.getElementById('pdGallery');
    gallery.innerHTML = '';
    if (all.length === 0) {
        gallery.innerHTML = '<span class="text-label-sm text-outline">Sin imágenes</span>';
    } else {
        all.forEach(function (src) {
            const el = document.createElement('img');
            el.src = src;
            el.alt = 'Imagen del producto';
            el.className = 'w-20 h-20 rounded-xl object-cover border border-outline-variant/30';
            gallery.appendChild(el);
        });
    }

    document.getElementById('profileDetailsOverlay').classList.remove('hidden');
    document.getElementById('profileDetailsPanel').classList.remove('translate-x-full');
}
</script>

        <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-secondary">
            <div class="flex items-center gap-2 mb-4 text-secondary">
                <span class="material-symbols-outlined text-[18px]">location_on</span>
                <h3 class="font-label-bold text-label-bold uppercase tracking-wider">UBICACIÓN DE LA FINCA Y DESPACHO</h3>
            </div>
            <?php
            $ubicacionFinca = [];
            if (!empty($productor['finca_provincia']))    $ubicacionFinca[] = $productor['finca_provincia'];
            if (!empty($productor['finca_distrito']))     $ubicacionFinca[] = $productor['finca_distrito'];
            if (!empty($productor['finca_corregimiento'])) $ubicacionFinca[] = $productor['finca_corregimiento'];
            $fincaCompleta = implode(', ', $ubicacionFinca);
            $fincaTieneDatos = $fincaCompleta !== '' || !empty($productor['finca_direccion']);
            ?>
            <?php if ($fincaTieneDatos || !empty($productor['despacho_direccion'])): ?>
            <div class="space-y-4">
                <?php if ($fincaTieneDatos): ?>
                <div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1">Finca</p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($fincaCompleta !== '' ? $fincaCompleta : $productor['ubicacion_finca'] ?? 'Finca registrada', ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (!empty($productor['finca_direccion'])): ?>
                    <p class="font-body-md text-body-md text-on-surface font-medium mt-1"><?= htmlspecialchars($productor['finca_direccion'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if (!empty($productor['finca_latitud']) && !empty($productor['finca_longitud'])): ?>
                    <p class="font-body-md text-body-md text-on-surface font-medium mt-1">
                        <?= htmlspecialchars($productor['finca_latitud'], ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($productor['finca_longitud'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($productor['despacho_direccion'])): ?>
                <div>
                    <p class="font-label-sm text-label-sm text-secondary mb-1">Dirección de Despacho</p>
                    <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($productor['despacho_direccion'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php if (!empty($productor['despacho_latitud']) && !empty($productor['despacho_longitud'])): ?>
                    <p class="font-body-md text-body-md text-on-surface font-medium mt-1">
                        <?= htmlspecialchars($productor['despacho_latitud'], ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars($productor['despacho_longitud'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php elseif (!empty($productor['ubicacion_finca'])): ?>
            <p class="font-body-md text-body-md text-on-surface font-medium"><?= nl2br(htmlspecialchars($productor['ubicacion_finca'], ENT_QUOTES, 'UTF-8')) ?></p>
            <?php else: ?>
            <p class="font-body-md text-body-md text-on-surface font-medium">No registrada</p>
            <?php endif; ?>
        </div>

        <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-secondary">
            <div class="flex items-center gap-2 mb-4 text-secondary">
                <span class="material-symbols-outlined text-[18px]">account_balance</span>
                <h3 class="font-label-bold text-label-bold uppercase tracking-wider">DATOS BANCARIOS</h3>
            </div>
            <p class="font-body-md text-body-md text-on-surface font-medium"><?= nl2br(htmlspecialchars($productor['datos_bancarios'] ?? 'No registrados', ENT_QUOTES, 'UTF-8')) ?></p>
        </div>

        <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-secondary">
            <div class="flex items-center gap-2 mb-4 text-secondary">
                <span class="material-symbols-outlined text-[18px]">eco</span>
                <h3 class="font-label-bold text-label-bold uppercase tracking-wider">PRÁCTICAS DE PRODUCCIÓN</h3>
            </div>
            <p class="font-body-md text-body-md text-on-surface font-medium"><?= nl2br(htmlspecialchars($productor['practicas_produccion'] ?? 'No especificadas', ENT_QUOTES, 'UTF-8')) ?></p>
        </div>
    </div>

    <div class="lg:col-span-8 flex flex-col gap-gutter min-h-0">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter">
            <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-primary flex flex-col justify-between">
                <h4 class="font-label-sm text-label-sm text-secondary uppercase tracking-wider mb-2">PRODUCTOS</h4>
                <div class="text-headline-lg font-headline-lg text-primary mb-2"><?= (int)($productor['total_productos'] ?? 0) ?></div>
                <span class="bg-success-badge-bg text-success-badge-text font-pill-text text-pill-text px-2 py-1 rounded-full w-fit">Registrados</span>
            </div>
            <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-outline-variant flex flex-col justify-between">
                <h4 class="font-label-sm text-label-sm text-secondary uppercase tracking-wider mb-2">VENTAS</h4>
                <div class="text-headline-lg font-headline-lg text-primary mb-2"><?= (int)($productor['total_ventas'] ?? 0) ?></div>
                <span class="bg-surface-container text-secondary font-pill-text text-pill-text px-2 py-1 rounded-full w-fit">Completadas</span>
            </div>
            <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow border-l-4 border-outline-variant flex flex-col justify-between">
                <h4 class="font-label-sm text-label-sm text-secondary uppercase tracking-wider mb-2">CALIFICACIÓN</h4>
                <div class="text-headline-lg font-headline-lg <?= ($productor['calificacion_promedio'] ?? 0) >= 4 ? 'text-primary' : 'text-muted' ?> mb-2">
                    <?= ($productor['calificacion_promedio'] ?? 0) > 0 ? number_format($productor['calificacion_promedio'], 1) : '—' ?>
                </div>
                <span class="bg-success-badge-bg text-success-badge-text font-pill-text text-pill-text px-2 py-1 rounded-full w-fit">Promedio</span>
            </div>
        </div>

        <div class="bg-surface-lowest rounded-xl p-6 botanical-shadow flex-1 border border-outline-muted flex flex-col min-h-0">
            <div class="flex items-center gap-2 mb-6 text-secondary">
                <span class="material-symbols-outlined text-[18px]">history</span>
                <h3 class="font-label-bold text-label-bold uppercase tracking-wider">HISTORIAL DE ACTIVIDAD</h3>
            </div>
            <div class="max-h-[400px] overflow-y-auto pr-2">
                <?php if (count($historial) === 0): ?>
                    <div class="relative pl-6 border-l border-outline-muted ml-3">
                        <div class="relative">
                            <div class="absolute -left-9 top-1 bg-surface-lowest w-6 h-6 rounded-full border border-outline-muted flex items-center justify-center text-primary">
                                <span class="material-symbols-outlined text-[14px]">login</span>
                            </div>
                            <p class="font-body-md text-body-md text-on-surface font-medium">Sin actividad registrada</p>
                            <p class="font-label-sm text-label-sm text-outline">—</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="relative pl-6 border-l border-outline-muted ml-3 space-y-6">
                        <?php foreach ($historial as $h): ?>
                            <div class="relative">
                                <div class="absolute -left-9 top-1 bg-surface-lowest w-6 h-6 rounded-full border border-outline-muted flex items-center justify-center text-primary">
                                    <span class="material-symbols-outlined text-[14px]"><?= $h['tipo'] === 'ultimo_acceso' ? 'login' : ($h['tipo'] === 'pedido' ? 'shopping_bag' : 'inventory_2') ?></span>
                                </div>
                                <p class="font-body-md text-body-md text-on-surface font-medium"><?= htmlspecialchars($h['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="font-label-sm text-label-sm text-outline"><?= $h['fecha'] ? date('d/m/Y H:i', strtotime($h['fecha'])) : '—' ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="mt-stack-lg">
    <div class="flex items-center gap-2 mb-4">
        <span class="material-symbols-outlined text-primary text-[24px]">inventory_2</span>
        <h2 class="font-headline-sm text-headline-sm text-primary font-bold">Productos Asociados <span class="text-body-sm font-normal text-secondary ml-2">(<?= count($productos) ?> productos)</span></h2>
    </div>
    <div class="bg-surface-lowest rounded-xl botanical-shadow overflow-hidden border border-outline-muted">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-outline-muted bg-surface-container-low">
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider">CÓDIGO</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider">PRODUCTO</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider">NOMBRE</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider">CATEGORÍA</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-right">PRECIO</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-center">STOCK</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-center">ESTADO</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider">PUBLICACIÓN</th>
                        <th class="py-4 px-6 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-center">ACCIONES</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($productos) === 0): ?>
                        <tr>
                            <td class="py-12 px-6 text-center" colspan="9">
                                <div class="flex flex-col items-center justify-center text-secondary">
                                    <span class="material-symbols-outlined text-[48px] mb-4 opacity-50">inventory_2</span>
                                    <p class="font-body-md text-body-md">Este productor no tiene productos registrados.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($productos as $prod): ?>
                            <?php $estado = $prod['estado_aprobacion'] ?? 'pendiente'; ?>
                            <tr onclick='openProductDetails(<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                class="border-b border-outline-muted hover:bg-surface-low/50 transition-colors cursor-pointer">
                                <td class="py-4 px-6">
                                    <span class="font-label-bold text-label-bold text-on-surface font-mono"><?= htmlspecialchars($prod['codigo'] ?? ('#' . (int)$prod['id']), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td class="py-4 px-6">
                                    <?php if (!empty($prod['estandar_nombre'])): ?>
                                        <span class="text-body-sm text-secondary font-medium"><?= htmlspecialchars($prod['estandar_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="text-body-sm text-outline">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <?php if (!empty($prod['imagen'])): ?>
                                            <img src="<?= htmlspecialchars($prod['imagen'], ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($prod['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                class="w-10 h-10 rounded-lg object-cover border border-outline-variant/30 flex-none" />
                                        <?php else: ?>
                                            <div class="w-10 h-10 rounded-lg bg-surface-container-low flex items-center justify-center text-muted flex-none">
                                                <span class="material-symbols-outlined text-[20px]">image</span>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-label-bold text-label-bold text-on-surface"><?= htmlspecialchars($prod['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php if (!empty($prod['descripcion'])): ?>
                                                <p class="text-body-sm text-secondary truncate max-w-[240px]"><?= htmlspecialchars(mb_substr($prod['descripcion'], 0, 60), ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-body-sm text-secondary"><?= htmlspecialchars($prod['categoria'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="py-4 px-6 text-right">
                                    <?php $descAdmin = (float) ($prod['descuento'] ?? 0); ?>
                                    <?php if ($descAdmin > 0): ?>
                                        <span class="block font-bold text-error">$<?= htmlspecialchars($prod['precio_final'] ?? $prod['precio'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="block text-xs text-secondary"><s>$<?= htmlspecialchars($prod['precio'] ?? '0.00', ENT_QUOTES, 'UTF-8') ?></s>
                                            <span class="ml-1 inline-flex items-center rounded-full bg-error px-1.5 py-0.5 text-[10px] font-bold text-white">-<?= rtrim(rtrim(number_format($descAdmin, 2, '.', ''), '0'), '.') ?>%</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="font-bold text-on-surface">$<?= htmlspecialchars($prod['precio'] ?? '0.00', ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <span class="font-bold text-sm <?= (int)($prod['stock'] ?? 0) <= 0 ? 'text-error' : ((int)($prod['stock'] ?? 0) <= 5 ? 'text-secondary' : 'text-on-surface') ?>">
                                        <?= (int)($prod['stock'] ?? 0) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <?php
                                    $estadoAprobLabel = $estado === 'aprobado' ? 'Aprobado' : ($estado === 'pendiente' ? 'Pendiente' : ($estado === 'rechazado' ? 'Rechazado' : 'Inactivo'));
                                    $estadoAprobClase = $estado === 'aprobado' ? 'estado-aprobado' : ($estado === 'rechazado' ? 'estado-rechazado' : ($estado === 'inactivo' ? 'estado-inactivo' : 'estado-pendiente'));
                                    ?>
                                    <span class="estado-badge <?= $estadoAprobClase ?>"><?= $estadoAprobLabel ?></span>
                                    <?php if ($estado === 'pendiente' && !empty($prod['created_at'])): ?>
                                        <?php $diasPlazo = (int) floor((strtotime($prod['created_at']) + (3 * 86400) - time()) / 86400); ?>
                                        <p class="text-label-sm mt-1 <?= $diasPlazo <= 1 ? 'text-error' : 'text-secondary' ?>">
                                            <?= $diasPlazo < 0 ? 'Se aprueba hoy (venció el plazo)' : ($diasPlazo === 0 ? 'Último día de revisión' : 'Plazo: ' . $diasPlazo . ' día' . ($diasPlazo !== 1 ? 's' : '')) ?>
                                        </p>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-body-sm text-secondary"><?= $prod['created_at'] ? date('d/m/Y', strtotime($prod['created_at'])) : '—' ?></td>
                                <td class="py-4 px-6 text-center">
                                    <div class="flex items-center justify-center gap-1">
                                        <button onclick="event.stopPropagation(); openEditProdProductorModal(<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)"
                                            class="p-2 rounded-lg hover:bg-primary/10 text-primary transition-colors" title="Editar">
                                            <span class="material-symbols-outlined text-[20px]">edit</span>
                                        </button>
                                        <button onclick="event.stopPropagation(); openProductDetails(<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)"
                                            class="p-2 rounded-lg hover:bg-primary/90 text-primary hover:text-white transition-all" title="Detalles">
                                            <span class="material-symbols-outlined text-[20px]">visibility</span>
                                        </button>
                                        <label class="relative inline-flex items-center cursor-pointer align-middle"
                                            title="<?= $estado !== 'inactivo' ? 'Deshabilitar producto' : 'Habilitar producto' ?>"
                                            onclick="event.stopPropagation();">
                                            <input type="checkbox" class="sr-only peer" <?= $estado !== 'inactivo' ? 'checked' : '' ?>
                                                onchange='event.stopPropagation(); this.checked = <?= $estado !== 'inactivo' ? 'true' : 'false' ?>; cambiarEstadoProducto(<?= (int)$prod['id'] ?>, "<?= $estado !== 'inactivo' ? 'inactivo' : 'aprobado' ?>");' />
                                            <div class="w-11 h-6 bg-surface-variant peer-focus:outline-none rounded-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:border-gray-300 after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:after:border-white peer-checked:bg-green-600"></div>
                                        </label>
                                        <?php if ($estado !== 'aprobado'): ?>
                                            <button onclick="event.stopPropagation(); cambiarEstadoProducto(<?= (int)$prod['id'] ?>, 'aprobado')"
                                                class="px-3 py-1.5 rounded-lg bg-surface-container text-primary font-label-bold text-label-sm hover:bg-green-700 hover:text-white transition-all inline-flex items-center gap-1">Aprobar</button>
                                        <?php endif; ?>
                                        <?php if ($estado !== 'rechazado'): ?>
                                            <button onclick="event.stopPropagation(); cambiarEstadoProducto(<?= (int)$prod['id'] ?>, 'rechazado')"
                                                class="px-3 py-1.5 rounded-lg bg-surface-container text-error font-label-bold text-label-sm hover:bg-red-600 hover:text-white transition-all inline-flex items-center gap-1">Desaprobar</button>
                                        <?php endif; ?>
                                        <?php if ($estado === 'inactivo' || $estado === 'rechazado'): ?>
                                            <button onclick="event.stopPropagation(); cambiarEstadoProducto(<?= (int)$prod['id'] ?>, 'pendiente')"
                                                class="p-2 rounded-lg hover:bg-secondary-fixed/40 text-secondary transition-colors" title="Poner en pendiente">
                                                <span class="material-symbols-outlined text-[20px]">pending</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$estandarizadosJson = json_encode($estandarizadosModal ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);
?>

<div class="fixed inset-0 bg-black/40 z-[400] hidden items-center justify-center p-4 modal-overlay" id="editProdProductorModal">
    <div class="bg-white rounded-[24px] w-full max-w-3xl max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary">Editar Producto del Productor</h3>
                <p class="text-body-sm text-secondary mt-1" id="eppCode"></p>
            </div>
            <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeEditProdProductorModal()"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form id="eppForm" class="space-y-5">
            <input type="hidden" name="id" id="eppId" />
            <input type="hidden" name="quitar_imagen" id="eppQuitar" value="0" />
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Nombre del producto</label>
                    <input type="text" name="nombre" id="eppNombre" required class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none" />
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Categoría</label>
                    <select name="id_categoria" id="eppCategoria" onchange="eppFillEstandares()" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none">
                        <option value="">Sin categoría</option>
                        <?php foreach (($categoriasModal ?? []) as $cat): ?>
                            <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-2 sm:col-span-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Producto del catálogo (estándar)</label>
                    <select name="id_producto_estandar" id="eppEstandar" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none">
                        <option value="">Ninguno</option>
                    </select>
                </div>
                <div class="space-y-2 sm:col-span-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Descripción</label>
                    <textarea name="descripcion" id="eppDescripcion" rows="3" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none"></textarea>
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Precio ($)</label>
                    <input type="number" name="precio" id="eppPrecio" min="0.01" step="0.01" required class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none" />
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider" for="eppDescuento">Descuento en tienda (%)</label>
                    <input type="number" name="descuento" id="eppDescuento" min="0" max="90" step="0.01" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none" placeholder="0 = sin oferta" />
                    <p class="text-xs text-secondary" id="eppPrecioFinal"></p>
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Cantidad</label>
                    <input type="number" name="cantidad" id="eppCantidad" min="0" step="1" required class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none" />
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Unidad de venta</label>
                    <select name="unidad_vendida" id="eppUnidad" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none" required>
                        <option value="">Selecciona</option>
                        <option>Kg</option>
                        <option>lb</option>
                        <option>Docena</option>
                        <option>Unidad</option>
                        <option>Litro</option>
                        <option>Caja</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Estado de aprobación</label>
                    <select name="estado_aprobacion" id="eppEstadoAprobacion" onchange="eppToggleMotivo()" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none">
                        <option value="pendiente">Pendiente</option>
                        <option value="aprobado">Aprobado</option>
                        <option value="rechazado">Rechazado</option>
                        <option value="inactivo">Inactivo</option>
                    </select>
                </div>
                <div class="space-y-2">
                    <label class="block text-label-bold text-label-bold text-secondary uppercase tracking-wider">Visible</label>
                    <select name="estado" id="eppVisible" class="w-full rounded-xl border border-outline-variant bg-surface-container-low px-4 py-3 text-body-md text-on-surface focus:border-primary focus:outline-none">
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
                <div class="space-y-2 sm:col-span-2 hidden" id="eppMotivoBox">
                    <label class="block text-label-bold text-label-bold text-error uppercase tracking-wider">Motivo de rechazo</label>
                    <textarea name="motivo_rechazo" id="eppMotivo" rows="2" class="w-full rounded-xl border border-error bg-error-container/10 px-4 py-3 text-body-md text-on-surface focus:border-error focus:outline-none"></textarea>
                </div>
            </div>

            <div class="border-t border-outline-variant/40 pt-5">
                <p class="font-label-bold text-label-bold text-secondary uppercase tracking-wider mb-3">Imagen principal</p>
                <div class="flex flex-wrap items-center gap-4">
                    <div class="w-24 h-24 rounded-xl overflow-hidden border border-outline-variant/30 bg-surface-container-low flex items-center justify-center text-outline flex-none">
                        <span class="material-symbols-outlined text-[32px]">image</span>
                        <img id="eppImgPreview" class="w-full h-full object-cover hidden" />
                    </div>
                    <div class="flex-1 min-w-[220px] space-y-2">
                        <input type="file" name="imagen_archivo" id="eppImgFile" accept="image/jpeg,image/png,image/webp,image/gif"
                            class="w-full text-body-sm text-secondary file:mr-3 file:rounded-xl file:border-0 file:bg-primary file:px-4 file:py-2 file:text-white file:font-semibold file:cursor-pointer" />
                        <div class="flex gap-2">
                            <input type="url" name="imagen_url" id="eppImgUrl" placeholder="https://...  o mantén la actual"
                                class="flex-1 rounded-xl border border-outline-variant bg-surface-container-low px-3 py-2 text-body-sm text-on-surface focus:border-primary focus:outline-none" />
                            <button type="button" onclick="eppQuitarImagen()" class="px-3 py-2 rounded-xl border border-error/40 text-error text-label-sm font-semibold hover:bg-error-container/20" id="eppQuitarBtn">Quitar</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="border-t border-outline-variant/40 pt-5">
                <p class="font-label-bold text-label-bold text-secondary uppercase tracking-wider mb-3">Galería adicional</p>
                <div class="flex flex-wrap gap-3" id="eppGaleria"></div>
                <input type="file" name="galeria_nuevas[]" id="eppGaleriaFile" accept="image/jpeg,image/png,image/webp" multiple
                    class="mt-3 w-full text-body-sm text-secondary file:mr-3 file:rounded-xl file:border-0 file:bg-primary file:px-4 file:py-2 file:text-white file:font-semibold file:cursor-pointer" />
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="button" onclick="closeEditProdProductorModal()" class="px-6 py-3 rounded-xl border border-outline-variant text-on-surface font-semibold hover:bg-surface-container-low transition-all">Cancelar</button>
                <button type="submit" class="px-6 py-3 rounded-xl bg-primary text-white font-semibold hover:bg-primary/90 transition-all">Guardar cambios</button>
            </div>
        </form>
    </div>
</div>

<script>
const ESTANDARIZADOS_MODAL = <?= $estandarizadosJson !== 'null' ? $estandarizadosJson : '{}' ?>;

function eppFillEstandares() {
    const cat = document.getElementById('eppCategoria').value;
    const sel = document.getElementById('eppEstandar');
    const cur = sel.dataset.cur || '';
    sel.innerHTML = '';
    const vacio = document.createElement('option');
    vacio.value = '';
    vacio.textContent = 'Ninguno';
    sel.appendChild(vacio);
    (ESTANDARIZADOS_MODAL[cat] || []).forEach(function (p) {
        const o = document.createElement('option');
        o.value = p.id;
        o.textContent = p.nombre;
        sel.appendChild(o);
    });
    if (cur) sel.value = cur;
}

function eppToggleMotivo() {
    const box = document.getElementById('eppMotivoBox');
    box.classList.toggle('hidden', document.getElementById('eppEstadoAprobacion').value !== 'rechazado');
}

function eppQuitarImagen() {
    document.getElementById('eppQuitar').value = '1';
    document.getElementById('eppImgPreview').classList.add('hidden');
    const box = document.getElementById('eppImgPreview').parentElement;
    box.querySelector('span').classList.remove('hidden');
    document.getElementById('eppImgFile').value = '';
    document.getElementById('eppImgUrl').value = '';
}

function closeEditProdProductorModal() {
    document.getElementById('editProdProductorModal').classList.add('hidden');
    document.getElementById('editProdProductorModal').classList.remove('flex');
}

function openEditProdProductorModal(prod) {
    document.getElementById('eppId').value = prod.id;
    document.getElementById('eppCode').textContent = prod.codigo || ('#' + prod.id);
    document.getElementById('eppNombre').value = prod.nombre || '';
    document.getElementById('eppCategoria').value = prod.id_categoria || '';
    document.getElementById('eppEstandar').dataset.cur = prod.id_producto_estandar || '';
    eppFillEstandares();
    document.getElementById('eppDescripcion').value = prod.descripcion || '';
    document.getElementById('eppPrecio').value = prod.precio || 0;
    document.getElementById('eppDescuento').value = Number(prod.descuento || 0);
    eppPreviewDescuento();
    document.getElementById('eppCantidad').value = prod.stock ?? prod.cantidad ?? 0;
    document.getElementById('eppUnidad').value = prod.unidad_vendida || '';
    document.getElementById('eppEstadoAprobacion').value = prod.estado_aprobacion || 'pendiente';
    eppToggleMotivo();
    document.getElementById('eppMotivo').value = prod.motivo_rechazo || '';
    document.getElementById('eppVisible').value = String(prod.estado ?? 1);

    document.getElementById('eppQuitar').value = '0';
    const preview = document.getElementById('eppImgPreview');
    const box = preview.parentElement;
    if (prod.imagen) {
        preview.src = prod.imagen;
        preview.classList.remove('hidden');
        box.querySelector('span').classList.add('hidden');
    } else {
        preview.classList.add('hidden');
        box.querySelector('span').classList.remove('hidden');
    }
    document.getElementById('eppImgFile').value = '';
    document.getElementById('eppImgUrl').value = '';

    const gal = document.getElementById('eppGaleria');
    gal.innerHTML = '';
    (prod.galeria || []).forEach(function (g) {
        const item = document.createElement('div');
        item.className = 'relative w-20 h-20 rounded-xl overflow-hidden border border-outline-variant/30 group';
        const img = document.createElement('img');
        img.src = g.ruta;
        img.className = 'w-full h-full object-cover';
        const lbl = document.createElement('label');
        lbl.className = 'absolute inset-0 bg-black/55 hidden group-hover:flex items-center justify-center gap-1 cursor-pointer';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.name = 'galeria_eliminar[]';
        cb.value = g.id;
        cb.className = 'accent-error w-4 h-4';
        const txt = document.createElement('span');
        txt.className = 'text-white text-label-sm';
        txt.textContent = 'Quitar';
        lbl.appendChild(cb);
        lbl.appendChild(txt);
        item.appendChild(img);
        item.appendChild(lbl);
        gal.appendChild(item);
    });
    if (!(prod.galeria || []).length) {
        gal.innerHTML = '<span class="text-label-sm text-outline">Sin imágenes adicionales</span>';
    }
    document.getElementById('eppGaleriaFile').value = '';

    document.getElementById('editProdProductorModal').classList.remove('hidden');
    document.getElementById('editProdProductorModal').classList.add('flex');
}

document.getElementById('eppForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const fd = new FormData(this);
    fd.append('accion', 'editar_producto_productor');
    fetch('admin.php', { method: 'POST', body: fd })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res.status === 'success') {
                location.reload();
            } else {
                alert(res.message || 'Error al guardar el producto');
            }
        })
        .catch(function () { alert('Error de conexión al guardar'); });
});
// Vista previa del precio que vera el consumidor con el descuento.
function eppPreviewDescuento() {
    const precio = parseFloat(document.getElementById('eppPrecio').value) || 0;
    const desc = Math.min(90, Math.max(0, parseFloat(document.getElementById('eppDescuento').value) || 0));
    const out = document.getElementById('eppPrecioFinal');
    out.textContent = desc > 0
        ? `Precio en tienda: $${(Math.round(precio * (1 - desc / 100) * 100) / 100).toFixed(2)} (oferta -${desc}%)`
        : 'Sin oferta: se vende a precio normal.';
}
document.getElementById('eppDescuento')?.addEventListener('input', eppPreviewDescuento);
document.getElementById('eppPrecio')?.addEventListener('input', eppPreviewDescuento);
</script>
