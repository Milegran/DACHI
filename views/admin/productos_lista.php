<style>
input[type=number]::-webkit-inner-spin-button,
input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
input[type=number] { -moz-appearance: textfield; }
</style>
<div class="flex items-end justify-between mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Catálogo</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Gestión de Productos</h2>
    </div>
    <button onclick="openCreateProductModal()" class="px-5 py-2.5 bg-primary text-white rounded-full font-semibold hover:bg-primary-dark transition-all flex items-center gap-2 shadow-sm active:scale-[0.97]">
        <span class="material-symbols-outlined text-[20px]">add</span>
        Agregar Producto
    </button>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #11663C;">
        <div class="w-10 h-10 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-4">
            <span class="material-symbols-outlined font-bold">inventory_2</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Total</p>
        <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= (int)($stats['total'] ?? 0) ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #2e7d32;">
        <div class="w-10 h-10 rounded-2xl bg-green-50 flex items-center justify-center text-green-700 mb-4">
            <span class="material-symbols-outlined font-bold">check_circle</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Activos</p>
        <h2 class="font-headline-md text-headline-md font-bold text-green-700 mt-1"><?= (int)($stats['activo'] ?? 0) ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #7a8893;">
        <div class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-muted mb-4">
            <span class="material-symbols-outlined font-bold">visibility_off</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Inactivos</p>
        <h2 class="font-headline-md text-headline-md font-bold text-muted mt-1"><?= (int)($stats['inactivo'] ?? 0) ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #6a5acd;">
        <div class="w-10 h-10 rounded-2xl bg-indigo-50 flex items-center justify-center text-indigo-600 mb-4">
            <span class="material-symbols-outlined font-bold">category</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Categorías</p>
        <h2 class="font-headline-md text-headline-md font-bold text-indigo-600 mt-1"><?= count($categorias) ?></h2>
    </div>
</div>

<form method="get" action="admin.php" class="mb-stack-md">
    <input type="hidden" name="accion" value="listar_productos" />
    <input type="hidden" name="orden" value="<?= htmlspecialchars($orden ?? 'id', ENT_QUOTES, 'UTF-8') ?>" />
    <input type="hidden" name="direccion" value="<?= htmlspecialchars($direccion ?? 'DESC', ENT_QUOTES, 'UTF-8') ?>" />
    <input type="hidden" name="pagina" value="1" />
    <div class="flex flex-wrap gap-3 items-end">
        <div class="relative flex-1 min-w-[200px]">
            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline">search</span>
            <input type="search" name="busqueda" value="<?= htmlspecialchars($busqueda ?? '', ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Buscar productos..."
                class="w-full pl-11 pr-4 py-2.5 rounded-full border border-outline-variant bg-surface-container text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-surface-lowest transition-all" />
        </div>
        <select name="estado"
            class="px-4 py-2.5 rounded-full border border-outline-variant bg-surface-container text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-surface-lowest transition-all min-w-[140px]">
            <option value="">Todos los estados</option>
            <option value="activo" <?= ($filtro_estado ?? '') === 'activo' ? 'selected' : '' ?>>Activo</option>
            <option value="inactivo" <?= ($filtro_estado ?? '') === 'inactivo' ? 'selected' : '' ?>>Inactivo</option>
        </select>
        <select name="categoria"
            class="px-4 py-2.5 rounded-full border border-outline-variant bg-surface-container text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary focus:bg-surface-lowest transition-all min-w-[160px]">
            <option value="">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= ($filtro_categoria ?? '') === (string)$cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-6 py-2.5 bg-black text-white rounded-full font-semibold hover:bg-neutral-800 transition-colors flex items-center gap-2">
            <span class="material-symbols-outlined">search</span>
            Filtrar
        </button>
        <?php if (!empty($busqueda) || !empty($filtro_estado) || !empty($filtro_categoria)): ?>
            <a href="admin.php?accion=listar_productos&pagina=1" class="px-4 py-2.5 rounded-full border border-outline-variant text-muted hover:bg-surface-container-low transition-colors flex items-center gap-1">
                <span class="material-symbols-outlined text-[18px]">close</span>
                Limpiar
            </a>
        <?php endif; ?>
    </div>
</form>

<?php if (count($productos) === 0): ?>
    <div class="bg-surface-lowest botanical-shadow rounded-2xl border border-outline-muted p-12 text-center">
        <span class="material-symbols-outlined text-[64px] text-outline/40">inventory_2</span>
        <h2 class="text-lg font-semibold text-muted mt-4">No hay productos estandarizados</h2>
        <p class="text-sm text-muted/60 mt-1">Los productos del catálogo estandarizado aparecerán aquí. Agrega uno con el botón "Agregar Producto".</p>
    </div>
<?php else: ?>
    <?php
    $sortUrl = function ($col) use ($orden, $direccion, $busqueda, $filtro_estado, $filtro_categoria, $pagina) {
        $dir = ($orden === $col && $direccion === 'ASC') ? 'DESC' : 'ASC';
        $qs = http_build_query([
            'accion' => 'listar_productos',
            'orden' => $col,
            'direccion' => $dir,
            'pagina' => $pagina ?? 1,
            'busqueda' => $busqueda,
            'estado' => $filtro_estado,
            'categoria' => $filtro_categoria
        ]);
        return "admin.php?$qs";
    };
    ?>
    <div class="bg-surface-lowest botanical-shadow rounded-2xl overflow-hidden border border-outline-muted">
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low/50">
                    <tr>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Imagen</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">
                            <a href="<?= $sortUrl('id') ?>" class="flex items-center gap-1 hover:text-primary transition-colors">
                                Código
                            </a>
                        </th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">
                            <a href="<?= $sortUrl('categoria') ?>" class="flex items-center gap-1 hover:text-primary transition-colors">
                                Categoría
                            </a>
                        </th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">
                            <a href="<?= $sortUrl('nombre') ?>" class="flex items-center gap-1 hover:text-primary transition-colors">
                                Producto
                            </a>
                        </th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-center">
                            <a href="<?= $sortUrl('estado') ?>" class="flex items-center gap-1 justify-center hover:text-primary transition-colors">
                                Estado
                            </a>
                        </th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">
                            <a href="<?= $sortUrl('created_at') ?>" class="flex items-center gap-1 hover:text-primary transition-colors">
                                Publicación
                            </a>
                        </th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php foreach ($productos as $prod): ?>
                        <?php $prod['imagen'] = urlImagen($prod['imagen'] ?? ''); ?>
                        <?php $estado = $prod['estado'] ?? 'activo'; ?>
                        <tr class="cursor-pointer group hover:bg-surface transition-colors" onclick='openDetailsModal(<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                            <td class="px-6 py-stack-md">
                                <?php if (!empty($prod['imagen'])): ?>
                                    <img src="<?= htmlspecialchars($prod['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($prod['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        class="w-12 h-12 rounded-xl object-cover border border-outline-variant/30 flex-none" />
                                <?php else: ?>
                                    <div class="w-12 h-12 rounded-xl bg-surface-container-low flex items-center justify-center text-muted flex-none">
                                        <span class="material-symbols-outlined text-[20px]">image</span>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-stack-md">
                                <span class="font-label-bold text-label-bold text-on-surface font-mono">PE-<?= str_pad((string)(int)$prod['id'], 4, '0', STR_PAD_LEFT) ?></span>
                            </td>
                            <td class="px-6 py-stack-md">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-secondary font-label-sm text-label-sm">
                                    <span class="material-symbols-outlined text-[14px]">category</span>
                                    <?= htmlspecialchars($prod['categoria'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td class="px-6 py-stack-md">
                                <p class="font-label-bold text-label-bold text-on-surface group-hover:text-primary transition-colors"><?= htmlspecialchars($prod['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <span class="estado-badge <?= $estado === 'activo' ? 'estado-aprobado' : 'estado-inactivo' ?>">
                                    <?= $estado === 'activo' ? 'Activo' : 'Inactivo' ?>
                                </span>
                            </td>
                            <td class="px-6 py-stack-md text-body-sm text-secondary">
                                <?= $prod['created_at'] ? date('d/m/Y', strtotime($prod['created_at'])) : '—' ?>
                            </td>
                            <td class="px-6 py-stack-md text-center">
                                <div class="flex items-center justify-center gap-1 opacity-70 group-hover:opacity-100 transition-opacity">
                                    <button onclick='event.stopPropagation();openDetailsModal(<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-3 py-1.5 rounded-lg bg-surface-container text-secondary font-label-bold text-label-sm hover:bg-primary hover:text-white transition-all inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">search</span>
                                        Detalles
                                    </button>
                                    <button onclick='event.stopPropagation();openEditProductModal(<?= json_encode($prod, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-3 py-1.5 rounded-lg bg-surface-container text-secondary font-label-bold text-label-sm hover:bg-primary hover:text-white transition-all inline-flex items-center gap-1">
                                        <span class="material-symbols-outlined text-[16px]">edit</span>
                                        Editar
                                    </button>
                                    <span class="w-px h-6 bg-outline-muted mx-1"></span>
                                    <?php if ($estado === 'activo'): ?>
                                        <button onclick="event.stopPropagation();cambiarEstadoEstandar(<?= (int)$prod['id'] ?>, 'inactivo')"
                                            class="p-2 rounded-lg hover:bg-surface-container-low text-muted transition-colors" title="Deshabilitar">
                                            <span class="material-symbols-outlined text-[20px]">visibility_off</span>
                                        </button>
                                    <?php else: ?>
                                        <button onclick="event.stopPropagation();cambiarEstadoEstandar(<?= (int)$prod['id'] ?>, 'activo')"
                                            class="p-2 rounded-lg hover:bg-primary/90 text-primary hover:text-white transition-all" title="Habilitar">
                                            <span class="material-symbols-outlined text-[20px]">visibility</span>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ((int)($prod['total_productos'] ?? 0) === 0): ?>
                                        <button onclick="event.stopPropagation();cambiarEstadoEstandar(<?= (int)$prod['id'] ?>, 'eliminar')"
                                            class="p-2 rounded-lg hover:bg-error-container/20 text-error transition-colors" title="Eliminar">
                                            <span class="material-symbols-outlined text-[20px]">delete</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-6 flex items-center justify-between border-t border-outline-muted bg-surface-container-low/30">
            <?php
            $from = ($pagina - 1) * $limite + 1;
            $to = min($pagina * $limite, $total);
            $pageUrl = function ($p) use ($orden, $direccion, $busqueda, $filtro_estado, $filtro_categoria) {
                return 'admin.php?' . http_build_query([
                    'accion' => 'listar_productos',
                    'orden' => $orden,
                    'direccion' => $direccion,
                    'pagina' => $p,
                    'busqueda' => $busqueda,
                    'estado' => $filtro_estado,
                    'categoria' => $filtro_categoria
                ]);
            };
            ?>
            <p class="text-label-sm text-outline font-medium">Mostrando <?= $from ?>–<?= $to ?> de <?= $total ?> productos</p>
            <div class="flex items-center gap-2">
                <a href="<?= $pageUrl(max(1, $pagina - 1)) ?>"
                    class="w-8 h-8 flex items-center justify-center rounded-lg border border-outline-muted text-secondary hover:bg-surface-container hover:text-primary transition-colors <?= $pagina <= 1 ? 'pointer-events-none opacity-30' : '' ?>">
                    <span class="material-symbols-outlined text-[18px]">chevron_left</span>
                </a>
                <?php
                $maxLinks = 7;
                $start = max(1, $pagina - floor($maxLinks / 2));
                $end = min($totalPaginas, $start + $maxLinks - 1);
                if ($end - $start + 1 < $maxLinks) {
                    $start = max(1, $end - $maxLinks + 1);
                }
                if ($start > 1): ?>
                    <a href="<?= $pageUrl(1) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-outline-muted text-secondary hover:bg-surface-container hover:text-primary transition-colors text-label-sm font-bold">1</a>
                    <?php if ($start > 2): ?><span class="text-outline px-1">···</span><?php endif; ?>
                <?php endif; ?>
                <?php for ($p = $start; $p <= $end; $p++): ?>
                    <a href="<?= $pageUrl($p) ?>"
                        class="w-8 h-8 flex items-center justify-center rounded-lg text-label-sm font-bold transition-colors <?= $p === $pagina ? 'bg-primary text-white shadow-sm' : 'border border-outline-muted text-secondary hover:bg-surface-container hover:text-primary' ?>"><?= $p ?></a>
                <?php endfor; ?>
                <?php if ($end < $totalPaginas): ?>
                    <?php if ($end < $totalPaginas - 1): ?><span class="text-outline px-1">···</span><?php endif; ?>
                    <a href="<?= $pageUrl($totalPaginas) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-outline-muted text-secondary hover:bg-surface-container hover:text-primary transition-colors text-label-sm font-bold"><?= $totalPaginas ?></a>
                <?php endif; ?>
                <a href="<?= $pageUrl(min($totalPaginas, $pagina + 1)) ?>"
                    class="w-8 h-8 flex items-center justify-center rounded-lg border border-outline-muted text-secondary hover:bg-surface-container hover:text-primary transition-colors <?= $pagina >= $totalPaginas ? 'pointer-events-none opacity-30' : '' ?>">
                    <span class="material-symbols-outlined text-[18px]">chevron_right</span>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="createProductModal">
    <div class="bg-white rounded-[24px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary">Nuevo Producto</h3>
                <p class="text-body-sm text-secondary mt-1">Registra un producto del catálogo estandarizado</p>
            </div>
            <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeCreateProductModal()"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form class="space-y-stack-md" id="createProductForm" enctype="multipart/form-data" onsubmit="return handleCreateProduct(event)">
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Categoría</label>
                <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="cpCategoria">
                    <option value="">Seleccionar categoría</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Nombre <span class="text-error">*</span></label>
                <input class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="cpNombre" required maxlength="150" type="text" placeholder="Ej: Café orgánico" />
                <p class="text-xs text-on-surface-variant mt-1 ml-1">Máximo 150 caracteres.</p>
            </div>
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Estado</label>
                <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="cpEstado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-2 ml-1">Imagen del producto <span class="text-on-surface-variant/70">(opcional)</span></label>

                <div id="cpImgDropzone"
                    class="group relative rounded-2xl border-2 border-dashed border-primary/30 bg-surface-container-low cursor-pointer overflow-hidden transition-all hover:border-primary/60 focus-within:border-primary/60"
                    onclick="cpOpenFile()">
                    <input type="file" id="cpImagenArchivo" class="hidden" accept="image/*" onchange="cpFileChanged(this)" />
                    <div class="flex items-center justify-center min-h-[170px] p-6 select-none">
                        <img id="cpImgPreview" class="hidden max-h-[200px] max-w-full object-contain rounded-xl" alt="Vista previa de la imagen" />
                        <div class="text-center text-outline transition-colors group-hover:text-primary" id="cpImgEmpty">
                            <span class="material-symbols-outlined text-[44px] block mb-2" id="cpImgEmptyIcon">add_photo_alternate</span>
                            <p class="font-label-bold text-label-bold uppercase tracking-wider">Sube o arrastra tu imagen</p>
                            <p class="text-body-sm text-secondary mt-1">O haz clic aquí para abrir el explorador de archivos</p>
                        </div>
                    </div>
                    <button type="button" id="cpImgClear" onclick="cpResetImg(event)"
                        class="hidden absolute top-3 right-3 w-8 h-8 rounded-full bg-white/90 shadow-sm text-error flex items-center justify-center hover:bg-error hover:text-white transition-colors" title="Quitar selección">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <button type="button" onclick="cpOpenFile()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-primary/10 text-primary font-label-bold text-label-bold hover:bg-primary hover:text-white transition-all">
                        <span class="material-symbols-outlined text-[18px]">upload_file</span>
                        Subir archivo
                    </button>
                </div>

                <div class="mt-3">
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">O desde internet (URL)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline text-[18px]">link</span>
                        <input id="cpImagenUrl" type="text" placeholder="https://ejemplo.com/imagen.jpg" autocomplete="off"
                            class="w-full pl-11 pr-24 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white text-sm" />
                        <button type="button" onclick="cpApplyUrl()"
                            class="absolute right-2 top-1/2 -translate-y-1/2 px-3 py-1.5 rounded-lg bg-surface-container text-primary font-bold text-xs hover:bg-primary hover:text-white transition-colors">Aplicar</button>
                    </div>
                </div>

                <p class="text-xs text-on-surface-variant mt-2 ml-1" id="cpImgMeta">Sin imagen. Si no agregas una, se generará automáticamente del catálogo.</p>
            </div>

            <div id="cpError" class="hidden flex items-center gap-2 p-3 rounded-xl bg-error-container/20 text-error text-sm">
                <span class="material-symbols-outlined text-[18px]">error</span>
                <span id="cpErrorText"></span>
            </div>
            <button class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]" type="submit">
                <span class="material-symbols-outlined text-[20px] inline-block mr-2">add_circle</span>
                CREAR PRODUCTO
            </button>
        </form>
    </div>
</div>

<div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="editProductModal">
    <div class="bg-white rounded-[24px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary">Editar Producto</h3>
                <p class="text-body-sm text-secondary mt-1">Actualiza los campos del producto estandarizado</p>
            </div>
            <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeEditProductModal()"><span class="material-symbols-outlined">close</span></button>
        </div>
        <form class="space-y-stack-md" id="editProductForm" enctype="multipart/form-data" onsubmit="return handleEditProduct(event)">
            <input id="epId" type="hidden" />
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Código</label>
                <div class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-low text-on-surface-variant font-mono font-bold text-sm" id="epCodigoDisplay">PE-0000</div>
            </div>
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Categoría</label>
                <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="epCategoria">
                    <option value="">Seleccionar categoría</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>"><?= htmlspecialchars($cat['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Nombre <span class="text-error">*</span></label>
                <input class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="epNombre" required maxlength="150" type="text" placeholder="Ej: Café orgánico" />
                <p class="text-xs text-on-surface-variant mt-1 ml-1">Máximo 150 caracteres.</p>
            </div>
            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Estado</label>
                <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="epEstado">
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
            </div>

            <div>
                <label class="block font-label-sm text-label-sm text-on-surface-variant mb-2 ml-1">Imagen del producto</label>

                <div id="epImgDropzone"
                    class="group relative rounded-2xl border-2 border-dashed border-primary/30 bg-surface-container-low cursor-pointer overflow-hidden transition-all hover:border-primary/60 focus-within:border-primary/60"
                    onclick="epOpenFile()">
                    <input type="file" id="epImagenArchivo" class="hidden" accept="image/*" onchange="epFileChanged(this)" />
                    <div class="flex items-center justify-center min-h-[170px] p-6 select-none">
                        <img id="epImgPreview" class="hidden max-h-[200px] max-w-full object-contain rounded-xl" alt="Vista previa de la imagen" />
                        <div class="text-center text-outline transition-colors group-hover:text-primary" id="epImgEmpty">
                            <span class="material-symbols-outlined text-[44px] block mb-2" id="epImgEmptyIcon">add_photo_alternate</span>
                            <p class="font-label-bold text-label-bold uppercase tracking-wider">Sube o arrastra tu imagen</p>
                            <p class="text-body-sm text-secondary mt-1">O haz clic aquí para abrir el explorador de archivos</p>
                        </div>
                    </div>
                    <button type="button" id="epImgClear" onclick="epResetImg(event)"
                        class="hidden absolute top-3 right-3 w-8 h-8 rounded-full bg-white/90 shadow-sm text-error flex items-center justify-center hover:bg-error hover:text-white transition-colors" title="Quitar selección">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <button type="button" onclick="epOpenFile()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-primary/10 text-primary font-label-bold text-label-bold hover:bg-primary hover:text-white transition-all">
                        <span class="material-symbols-outlined text-[18px]">upload_file</span>
                        Subir archivo
                    </button>
                    <button type="button" id="epImgResetAuto" onclick="epResetAuto()"
                        class="hidden inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-surface-container text-secondary font-label-bold text-label-bold hover:bg-surface-container-low transition-all">
                        <span class="material-symbols-outlined text-[18px]">auto_fix_high</span>
                        Restablecer automática
                    </button>
                </div>

                <div class="mt-3">
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">O desde internet (URL)</label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline text-[18px]">link</span>
                        <input id="epImagenUrl" type="text" placeholder="https://ejemplo.com/imagen.jpg" autocomplete="off"
                            class="w-full pl-11 pr-24 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white text-sm" />
                        <button type="button" onclick="epApplyUrl()"
                            class="absolute right-2 top-1/2 -translate-y-1/2 px-3 py-1.5 rounded-lg bg-surface-container text-primary font-bold text-xs hover:bg-primary hover:text-white transition-colors">Aplicar</button>
                    </div>
                </div>

                <p class="text-xs text-on-surface-variant mt-2 ml-1" id="epImgMeta">Imagen actual: automática del catálogo</p>
            </div>

            <div id="epError" class="hidden flex items-center gap-2 p-3 rounded-xl bg-error-container/20 text-error text-sm">
                <span class="material-symbols-outlined text-[18px]">error</span>
                <span id="epErrorText"></span>
            </div>
            <button class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]" type="submit">
                <span class="material-symbols-outlined text-[20px] inline-block mr-2">save</span>
                GUARDAR CAMBIOS
            </button>
        </form>
    </div>
</div>

<div class="fixed inset-0 bg-black/40 z-[300] hidden" id="detailsOverlay" onclick="closeDetailsModal()"></div>
<div class="fixed top-0 right-0 h-full w-full max-w-lg bg-white z-[310] shadow-2xl translate-x-full transition-transform duration-300 ease-out overflow-y-auto" id="detailsPanel">
    <div class="sticky top-0 bg-white border-b border-outline-variant/50 z-10 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-16 h-16 rounded-2xl overflow-hidden flex items-center justify-center text-outline flex-none border border-outline-variant/30 bg-surface-container-low" id="detailsImageBox">
                <span class="material-symbols-outlined text-[24px]">image</span>
                <img class="w-full h-full object-cover hidden" id="detailsImage" />
            </div>
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary" id="detailsName"></h3>
                <p class="text-body-sm text-secondary mt-0.5" id="detailsCategory"></p>
            </div>
        </div>
        <button class="p-2 hover:bg-surface-container-low rounded-full flex-none" onclick="closeDetailsModal()"><span class="material-symbols-outlined">close</span></button>
    </div>
    <div class="p-6 space-y-5">
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Código</p>
                <p class="font-label-bold text-label-bold text-on-surface font-mono" id="detailsCode"></p>
            </div>
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Estado</p>
                <p id="detailsStatus"></p>
            </div>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Publicación</p>
                <p class="font-label-bold text-label-bold text-on-surface" id="detailsDate"></p>
            </div>
            <div class="bg-surface-container-low/60 rounded-2xl p-4">
                <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Última actualización</p>
                <p class="font-label-bold text-label-bold text-on-surface" id="detailsUpdated"></p>
            </div>
        </div>
        <div class="bg-surface-container-low/60 rounded-2xl p-4">
            <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Imagen</p>
            <img class="w-full max-w-[240px] mx-auto rounded-2xl border border-outline-variant/30" id="detailsImageLarge" src="" alt="" />
        </div>
        <div class="border-t border-outline-variant/30 pt-4 flex gap-3" id="detailsActions">
            <button class="flex-1 px-4 py-3 rounded-xl border border-outline-variant text-on-surface font-semibold hover:bg-surface-container-low transition-all" onclick="closeDetailsModal()" type="button">Cerrar</button>
            <button class="flex-1 px-4 py-3 rounded-xl bg-primary text-white font-semibold hover:bg-primary-dark transition-all" id="detailsActionBtn" type="button"></button>
        </div>
    </div>
</div>

<script>
function openCreateProductModal() {
    document.getElementById('createProductForm').reset();
    if (cpImg.file && cpImg.file._url) URL.revokeObjectURL(cpImg.file._url);
    cpImg = { file: null, url: '' };
    document.getElementById('cpImagenUrl').value = '';
    document.getElementById('cpImagenArchivo').value = '';
    cpRender();
    document.getElementById('createProductModal').classList.remove('hidden');
    document.getElementById('createProductModal').classList.add('flex');
    document.getElementById('cpError').classList.add('hidden');
}
function closeCreateProductModal() {
    document.getElementById('createProductModal').classList.add('hidden');
    document.getElementById('createProductModal').classList.remove('flex');
}

let cpImg = { file: null, url: '' };

function cpRender() {
    const preview = document.getElementById('cpImgPreview');
    const empty = document.getElementById('cpImgEmpty');
    const meta = document.getElementById('cpImgMeta');
    const clear = document.getElementById('cpImgClear');

    let showImg = false;
    let src = '';
    if (cpImg.file) {
        showImg = true;
        src = cpImg.file._url;
        empty.classList.add('hidden');
    } else if (cpImg.url) {
        showImg = true;
        src = cpImg.url;
        empty.classList.add('hidden');
    } else {
        showImg = false;
        empty.classList.remove('hidden');
    }

    preview.classList.toggle('hidden', !showImg);
    if (showImg) preview.src = src;

    const hasPending = !!(cpImg.file || cpImg.url);
    clear.classList.toggle('hidden', !hasPending);

    meta.textContent = cpImg.file
        ? 'Nueva imagen: ' + cpImg.file.name
        : cpImg.url
            ? 'Imagen desde URL: ' + cpImg.url
            : 'Sin imagen. Si no agregas una, se generará automáticamente del catálogo.';
    meta.className = 'text-xs mt-2 ml-1 ' + (cpImg.file || cpImg.url ? 'text-primary' : 'text-on-surface-variant');
}

function cpOpenFile() {
    document.getElementById('cpImagenArchivo').click();
}

function cpFileChanged(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) {
        showCpError('El archivo seleccionado no es una imagen');
        input.value = '';
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        showCpError('La imagen no puede superar los 5 MB');
        input.value = '';
        return;
    }
    if (cpImg.file && cpImg.file._url) URL.revokeObjectURL(cpImg.file._url);
    file._url = URL.createObjectURL(file);
    cpImg.file = file;
    cpImg.url = '';
    document.getElementById('cpImagenUrl').value = '';
    cpRender();
}

function cpApplyUrl() {
    const v = document.getElementById('cpImagenUrl').value.trim();
    if (!v) return;
    if (!/^https?:\/\/.+/i.test(v)) {
        showCpError('El enlace debe comenzar con http(s)://');
        return;
    }
    if (cpImg.file && cpImg.file._url) URL.revokeObjectURL(cpImg.file._url);
    cpImg.file = null;
    cpImg.url = v;
    cpRender();
}

function cpResetImg(ev) {
    if (ev) ev.stopPropagation();
    if (cpImg.file && cpImg.file._url) URL.revokeObjectURL(cpImg.file._url);
    cpImg.file = null;
    cpImg.url = '';
    document.getElementById('cpImagenUrl').value = '';
    document.getElementById('cpImagenArchivo').value = '';
    cpRender();
}

function cpBindDropzone() {
    const dz = document.getElementById('cpImgDropzone');
    if (!dz) return;
    dz.addEventListener('dragover', function (e) {
        e.preventDefault();
        dz.classList.add('border-primary', 'ring-2', 'ring-primary/40');
    });
    dz.addEventListener('dragleave', function () {
        dz.classList.remove('border-primary', 'ring-2', 'ring-primary/40');
    });
    dz.addEventListener('drop', function (e) {
        e.preventDefault();
        dz.classList.remove('border-primary', 'ring-2', 'ring-primary/40');
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            showCpError('El archivo arrastrado no es una imagen');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            showCpError('La imagen no puede superar los 5 MB');
            return;
        }
        if (cpImg.file && cpImg.file._url) URL.revokeObjectURL(cpImg.file._url);
        file._url = URL.createObjectURL(file);
        cpImg.file = file;
        cpImg.url = '';
        document.getElementById('cpImagenUrl').value = '';
        cpRender();
    });
}
document.addEventListener('DOMContentLoaded', cpBindDropzone);

async function handleCreateProduct(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const errBox = document.getElementById('cpError');
    const errText = document.getElementById('cpErrorText');
    errBox.classList.add('hidden');

    const nombre = document.getElementById('cpNombre').value.trim();
    const idCategoria = document.getElementById('cpCategoria').value;
    const estado = document.getElementById('cpEstado').value;

    if (!nombre) { showCpError('El nombre del producto es obligatorio'); return; }
    if (nombre.length > 150) { showCpError('El nombre no puede exceder 150 caracteres'); return; }
    if (cpImg.file) {
        if (!cpImg.file.type.startsWith('image/')) { showCpError('El archivo de imagen no es válido'); return; }
        if (cpImg.file.size > 5 * 1024 * 1024) { showCpError('La imagen no puede superar los 5 MB'); return; }
    }
    if (cpImg.url && !/^https?:\/\/.+/i.test(cpImg.url)) { showCpError('El enlace debe comenzar con http(s)://'); return; }

    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-[20px] inline-block mr-2 animate-spin">refresh</span> GUARDANDO...';

    const body = new FormData();
    body.append('accion', 'crear_producto');
    body.append('nombre', nombre);
    body.append('id_categoria', idCategoria);
    body.append('estado', estado);
    if (cpImg.file) {
        body.append('imagen_archivo', cpImg.file);
    } else if (cpImg.url) {
        body.append('imagen_url', cpImg.url);
    }

    try {
        const res = await fetch('admin.php', { method: 'POST', body });
        const data = await res.json();
        if (data.status === 'success') {
            storeNotification('Producto estandarizado creado correctamente', 'success');
            location.reload();
        } else {
            showCpError(data.message || 'Error al crear el producto');
            btn.disabled = false;
            btn.innerHTML = 'CREAR PRODUCTO';
        }
    } catch {
        showCpError('Error de conexión');
        btn.disabled = false;
        btn.innerHTML = 'CREAR PRODUCTO';
    }
}
function showCpError(msg) {
    document.getElementById('cpErrorText').textContent = msg;
    document.getElementById('cpError').classList.remove('hidden');
}
let epImg = { current: '', file: null, url: '', remove: false };

function epIsAuto(img) {
    return /^img\/estandarizados\/est_\d+\.svg$/.test(img || '');
}

function epCurrentLabel() {
    if (epImg.remove) return 'Se usará la imagen automática del catálogo';
    if (epImg.file) return 'Nueva imagen: ' + epImg.file.name;
    if (epImg.url) return 'Imagen desde URL: ' + epImg.url;
    if (epImg.current) {
        return epIsAuto(epImg.current)
            ? 'Imagen actual: automática del catálogo'
            : 'Imagen actual: ' + (epImg.current.startsWith('http') ? epImg.current : epImg.current.split('/').pop());
    }
    return 'Sin imagen. Se generará la automática del catálogo.';
}

function epRender() {
    const preview = document.getElementById('epImgPreview');
    const empty = document.getElementById('epImgEmpty');
    const icon = document.getElementById('epImgEmptyIcon');
    const meta = document.getElementById('epImgMeta');
    const clear = document.getElementById('epImgClear');
    const resetAuto = document.getElementById('epImgResetAuto');

    let showImg = false;
    let src = '';
    if (epImg.remove) {
        showImg = false;
        empty.classList.remove('hidden');
        icon.textContent = 'auto_fix_high';
        empty.querySelector('p').textContent = 'Se usará la imagen automática';
        empty.querySelectorAll('p')[1].textContent = 'El catálogo la genera según el nombre y la categoría';
    } else if (epImg.file) {
        showImg = true;
        src = epImg.file._url;
        empty.classList.add('hidden');
    } else if (epImg.url) {
        showImg = true;
        src = epImg.url;
        empty.classList.add('hidden');
    } else if (epImg.current) {
        showImg = true;
        src = epImg.current;
        empty.classList.add('hidden');
    } else {
        showImg = false;
        empty.classList.remove('hidden');
        icon.textContent = 'add_photo_alternate';
        empty.querySelector('p').textContent = 'Sube o arrastra tu imagen';
        empty.querySelectorAll('p')[1].textContent = 'O haz clic aquí para abrir el explorador de archivos';
    }

    preview.classList.toggle('hidden', !showImg);
    if (showImg) preview.src = src;

    const hasPending = !!(epImg.file || epImg.url || epImg.remove);
    clear.classList.toggle('hidden', !hasPending);
    resetAuto.classList.toggle('hidden', !(epIsAuto(epImg.current) === false && !hasPending));

    meta.textContent = epCurrentLabel();
    meta.className = 'text-xs mt-2 ml-1 ' + (epImg.file || epImg.url ? 'text-primary' : 'text-on-surface-variant');
}

function epOpenFile() {
    document.getElementById('epImagenArchivo').click();
}

function epFileChanged(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) {
        showEpError('El archivo seleccionado no es una imagen');
        input.value = '';
        return;
    }
    if (file.size > 5 * 1024 * 1024) {
        showEpError('La imagen no puede superar los 5 MB');
        input.value = '';
        return;
    }
    if (epImg.file && epImg.file._url) URL.revokeObjectURL(epImg.file._url);
    if (file._url) URL.revokeObjectURL(file._url);
    file._url = URL.createObjectURL(file);
    epImg.file = file;
    epImg.url = '';
    epImg.remove = false;
    document.getElementById('epImagenUrl').value = '';
    epRender();
}

function epApplyUrl() {
    const v = document.getElementById('epImagenUrl').value.trim();
    if (!v) return;
    if (!/^https?:\/\/.+/i.test(v)) {
        showEpError('El enlace debe comenzar con http(s)://');
        return;
    }
    if (epImg.file && epImg.file._url) URL.revokeObjectURL(epImg.file._url);
    epImg.file = null;
    epImg.url = v;
    epImg.remove = false;
    epRender();
}

function epResetImg(ev) {
    if (ev) ev.stopPropagation();
    if (epImg.file && epImg.file._url) URL.revokeObjectURL(epImg.file._url);
    epImg.file = null;
    epImg.url = '';
    epImg.remove = false;
    document.getElementById('epImagenUrl').value = '';
    document.getElementById('epImagenArchivo').value = '';
    epRender();
}

function epResetAuto() {
    if (epImg.file && epImg.file._url) URL.revokeObjectURL(epImg.file._url);
    epImg.file = null;
    epImg.url = '';
    epImg.remove = true;
    document.getElementById('epImagenUrl').value = '';
    epRender();
}

function epBindDropzone() {
    const dz = document.getElementById('epImgDropzone');
    if (!dz) return;
    dz.addEventListener('dragover', function (e) {
        e.preventDefault();
        dz.classList.add('border-primary', 'ring-2', 'ring-primary/40');
    });
    dz.addEventListener('dragleave', function () {
        dz.classList.remove('border-primary', 'ring-2', 'ring-primary/40');
    });
    dz.addEventListener('drop', function (e) {
        e.preventDefault();
        dz.classList.remove('border-primary', 'ring-2', 'ring-primary/40');
        const file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            showEpError('El archivo arrastrado no es una imagen');
            return;
        }
        if (file.size > 5 * 1024 * 1024) {
            showEpError('La imagen no puede superar los 5 MB');
            return;
        }
        if (epImg.file && epImg.file._url) URL.revokeObjectURL(epImg.file._url);
        file._url = URL.createObjectURL(file);
        epImg.file = file;
        epImg.url = '';
        epImg.remove = false;
        document.getElementById('epImagenUrl').value = '';
        epRender();
    });
}
document.addEventListener('DOMContentLoaded', epBindDropzone);

function openEditProductModal(prod) {
    document.getElementById('editProductForm').reset();
    document.getElementById('epId').value = prod.id;
    document.getElementById('epCodigoDisplay').textContent = 'PE-' + String(prod.id).padStart(4, '0');
    document.getElementById('epNombre').value = prod.nombre || '';
    document.getElementById('epCategoria').value = prod.id_categoria || '';
    const est = prod.estado || 'activo';
    if (['activo','inactivo'].includes(est)) {
        document.getElementById('epEstado').value = est;
    }
    if (epImg.file && epImg.file._url) URL.revokeObjectURL(epImg.file._url);
    epImg = { current: prod.imagen || '', file: null, url: '', remove: false };
    document.getElementById('epImagenUrl').value = '';
    document.getElementById('epImagenArchivo').value = '';
    epRender();
    document.getElementById('epError').classList.add('hidden');
    document.getElementById('editProductModal').classList.remove('hidden');
    document.getElementById('editProductModal').classList.add('flex');
}
function closeEditProductModal() {
    document.getElementById('editProductModal').classList.add('hidden');
    document.getElementById('editProductModal').classList.remove('flex');
}
async function handleEditProduct(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    const errText = document.getElementById('epErrorText');
    document.getElementById('epError').classList.add('hidden');

    const id = document.getElementById('epId').value;
    const nombre = document.getElementById('epNombre').value.trim();
    const idCategoria = document.getElementById('epCategoria').value;
    const estado = document.getElementById('epEstado').value;

    if (!nombre) { showEpError('El nombre del producto es obligatorio'); return; }
    if (nombre.length > 150) { showEpError('El nombre no puede exceder 150 caracteres'); return; }
    if (epImg.file) {
        if (!epImg.file.type.startsWith('image/')) { showEpError('El archivo de imagen no es válido'); return; }
        if (epImg.file.size > 5 * 1024 * 1024) { showEpError('La imagen no puede superar los 5 MB'); return; }
    }
    if (epImg.url && !/^https?:\/\/.+/i.test(epImg.url)) { showEpError('El enlace debe comenzar con http(s)://'); return; }

    btn.disabled = true;
    btn.innerHTML = '<span class="material-symbols-outlined text-[20px] inline-block mr-2 animate-spin">refresh</span> GUARDANDO...';

    const body = new FormData();
    body.append('accion', 'editar_producto');
    body.append('id', id);
    body.append('nombre', nombre);
    body.append('id_categoria', idCategoria);
    body.append('estado', estado);
    if (epImg.file) {
        body.append('imagen_archivo', epImg.file);
    } else if (epImg.url) {
        body.append('imagen_url', epImg.url);
    }
    body.append('quitar_imagen', epImg.remove ? '1' : '0');

    try {
        const res = await fetch('admin.php', { method: 'POST', body });
        const data = await res.json();
        if (data.status === 'success') {
            if (data.imagen) { epImg.current = data.imagen; epImg.file = null; epImg.url = ''; epImg.remove = false; }
            storeNotification('Producto estandarizado actualizado correctamente', 'success');
            location.reload();
        } else {
            showEpError(data.message || 'Error al editar el producto');
            btn.disabled = false;
            btn.innerHTML = '<span class="material-symbols-outlined text-[20px] inline-block mr-2">save</span> GUARDAR CAMBIOS';
        }
    } catch {
        showEpError('Error de conexión');
        btn.disabled = false;
        btn.innerHTML = '<span class="material-symbols-outlined text-[20px] inline-block mr-2">save</span> GUARDAR CAMBIOS';
    }
}
function showEpError(msg) {
    document.getElementById('epErrorText').textContent = msg;
    document.getElementById('epError').classList.remove('hidden');
}

function cambiarEstadoEstandar(id, estado) {
    if (estado === 'eliminar') {
        openConfirmModal(
            'Eliminar producto',
            'Esta acci\u00f3n no se puede deshacer.',
            'delete',
            'w-12 h-12 rounded-2xl flex items-center justify-center flex-none bg-red-50 text-red-600',
            'ELIMINAR',
            'flex-1 px-4 py-3 rounded-xl bg-red-600 text-white font-semibold transition-all hover:bg-red-700',
            function () {
                closeConfirmModal();
                const body = new URLSearchParams();
                body.append('accion', 'eliminar_estandarizado');
                body.append('id', id);
                fetch('admin.php', { method: 'POST', body })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            storeNotification(data.message, 'success');
                            location.reload();
                        } else {
                            openConfirmModal('Error', data.message || 'No se pudo eliminar el producto', 'error', 'w-12 h-12 rounded-2xl flex items-center justify-center flex-none bg-red-50 text-red-600', 'CERRAR', 'flex-1 px-4 py-3 rounded-xl bg-primary text-white font-semibold transition-all hover:bg-primary-dark', closeConfirmModal);
                            document.getElementById('confirmBtn').onclick = closeConfirmModal;
                        }
                    })
                    .catch(() => {
                        openConfirmModal('Error de conexión', 'Verifique su conexión e intente nuevamente.', 'error', 'w-12 h-12 rounded-2xl flex items-center justify-center flex-none bg-red-50 text-red-600', 'CERRAR', 'flex-1 px-4 py-3 rounded-xl bg-primary text-white font-semibold transition-all hover:bg-primary-dark', closeConfirmModal);
                        document.getElementById('confirmBtn').onclick = closeConfirmModal;
                    });
            }
        );
        return;
    }
    const esDeshabilitar = estado === 'inactivo';
    openConfirmModal(
        esDeshabilitar ? 'Deshabilitar producto' : 'Habilitar producto',
        esDeshabilitar ? 'El producto dejará de estar disponible en el catálogo estandarizado.' : 'El producto volverá a estar disponible en el catálogo estandarizado.',
        esDeshabilitar ? 'visibility_off' : 'visibility',
        esDeshabilitar ? 'bg-surface-container text-muted' : 'bg-success-badge-bg text-primary',
        esDeshabilitar ? 'DESHABILITAR' : 'HABILITAR',
        esDeshabilitar ? 'bg-neutral-600 hover:bg-neutral-700' : 'bg-primary hover:bg-primary-dark',
        function () {
            const body = new URLSearchParams();
            body.append('accion', 'cambiar_estado_estandar');
            body.append('id', id);
            body.append('estado', estado);
            fetch('admin.php', { method: 'POST', body })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        storeNotification(esDeshabilitar ? 'Producto deshabilitado correctamente' : 'Producto habilitado correctamente', 'success');
                        location.reload();
                    } else {
                        openConfirmModal('Error', data.message || 'No se pudo completar la acción', 'error', 'w-12 h-12 rounded-2xl flex items-center justify-center flex-none bg-red-50 text-red-600', 'CERRAR', 'flex-1 px-4 py-3 rounded-xl bg-primary text-white font-semibold transition-all hover:bg-primary-dark', closeConfirmModal);
                        document.getElementById('confirmBtn').onclick = closeConfirmModal;
                    }
                })
                .catch(() => {
                    openConfirmModal('Error de conexión', 'Verifique su conexión e intente nuevamente.', 'error', 'w-12 h-12 rounded-2xl flex items-center justify-center flex-none bg-red-50 text-red-600', 'CERRAR', 'flex-1 px-4 py-3 rounded-xl bg-primary text-white font-semibold transition-all hover:bg-primary-dark', closeConfirmModal);
                    document.getElementById('confirmBtn').onclick = closeConfirmModal;
                });
        }
    );
}

function closeDetailsModal() {
    document.getElementById('detailsPanel').classList.add('translate-x-full');
    setTimeout(() => document.getElementById('detailsOverlay').classList.add('hidden'), 300);
}
function openDetailsModal(prod) {
    document.getElementById('detailsName').textContent = prod.nombre || '—';
    document.getElementById('detailsCategory').textContent = prod.categoria || 'Sin categoría';
    document.getElementById('detailsCode').textContent = 'PE-' + String(prod.id).padStart(4, '0');
    document.getElementById('detailsDate').textContent = prod.created_at ? new Date(prod.created_at.replace(' ', 'T')).toLocaleDateString('es-PA', { year: 'numeric', month: 'long', day: 'numeric' }) : '—';
    document.getElementById('detailsUpdated').textContent = prod.updated_at ? new Date(prod.updated_at.replace(' ', 'T')).toLocaleDateString('es-PA', { year: 'numeric', month: 'long', day: 'numeric' }) : '—';
    const imgBox = document.getElementById('detailsImageBox');
    const img = document.getElementById('detailsImage');
    const imgLarge = document.getElementById('detailsImageLarge');
    if (prod.imagen) {
        img.src = prod.imagen;
        img.classList.remove('hidden');
        imgBox.querySelector('span')?.classList.add('hidden');
        imgLarge.src = prod.imagen;
    } else {
        img.classList.add('hidden');
        imgBox.querySelector('span')?.classList.remove('hidden');
        imgLarge.removeAttribute('src');
    }
    const est = prod.estado || 'activo';
    const badge = document.getElementById('detailsStatus');
    badge.className = 'estado-badge ' + (est === 'activo' ? 'estado-aprobado' : 'estado-inactivo');
    badge.textContent = est === 'activo' ? 'Activo' : 'Inactivo';
    const actionBtn = document.getElementById('detailsActionBtn');
    if (est === 'activo') {
        actionBtn.textContent = 'Deshabilitar producto';
        actionBtn.onclick = () => { closeDetailsModal(); cambiarEstadoEstandar(prod.id, 'inactivo'); };
        actionBtn.classList.remove('hidden');
    } else {
        actionBtn.textContent = 'Habilitar producto';
        actionBtn.onclick = () => { closeDetailsModal(); cambiarEstadoEstandar(prod.id, 'activo'); };
        actionBtn.classList.remove('hidden');
    }
    document.getElementById('detailsOverlay').classList.remove('hidden');
    document.getElementById('detailsPanel').classList.remove('translate-x-full');
}
</script>