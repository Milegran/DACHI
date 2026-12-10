<div class="space-y-stack-lg">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter">
        <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border-l-4 border-primary">
            <div class="w-12 h-12 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-6">
                <span class="material-symbols-outlined font-bold">inventory_2</span>
            </div>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Productos</p>
            <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= (int)($stats['total_productos'] ?? 0) ?></h2>
        </div>
        <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border-l-4 border-outline-variant">
            <div class="w-12 h-12 rounded-2xl bg-surface-container flex items-center justify-center text-secondary mb-6">
                <span class="material-symbols-outlined font-bold">group</span>
            </div>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Usuarios</p>
            <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= (int)($stats['total_usuarios'] ?? 0) ?></h2>
        </div>
        <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border-l-4 border-outline-variant">
            <div class="w-12 h-12 rounded-2xl bg-outline-muted flex items-center justify-center text-muted mb-6">
                <span class="material-symbols-outlined font-bold">local_shipping</span>
            </div>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pedidos Totales</p>
            <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= (int)($stats['total_pedidos'] ?? 0) ?></h2>
        </div>
        <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow border-l-4 border-primary">
            <div class="w-12 h-12 rounded-2xl border border-primary/20 flex items-center justify-center text-primary mb-6">
                <span class="material-symbols-outlined font-bold">payments</span>
            </div>
            <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Ingresos</p>
            <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1">$<?= number_format($stats['total_ingresos'] ?? 0, 2) ?></h2>
        </div>
    </div>

    <!-- Ofertas activas: las mismas que ve el consumidor en "Ofertas para ti" -->
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-error/10 text-error flex items-center justify-center">
                    <span class="material-symbols-outlined">sell</span>
                </div>
                <div>
                    <h3 class="font-headline-sm text-headline-sm font-bold text-primary">Ofertas activas en la tienda</h3>
                    <p class="text-body-sm text-secondary">Descuentos que los productores publicaron y que ven los consumidores.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="estado-badge estado-pendiente"><?= (int) ($stats['total_ofertas'] ?? 0) ?> oferta<?= (int) ($stats['total_ofertas'] ?? 0) === 1 ? '' : 's' ?></span>
                <span class="estado-badge"><?= htmlspecialchars((string) ($stats['descuento_promedio'] ?? 0), ENT_QUOTES, 'UTF-8') ?>% promedio</span>
            </div>
        </div>
        <?php if (empty($stats['ofertas_activas'])): ?>
            <p class="text-body-sm text-secondary">No hay productos en oferta en este momento.</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead>
                        <tr class="text-xs uppercase tracking-wider text-secondary">
                            <th class="py-2 pr-4">Producto</th>
                            <th class="py-2 pr-4">Productor</th>
                            <th class="py-2 pr-4 text-center">Descuento</th>
                            <th class="py-2 pr-4 text-right">Precio normal</th>
                            <th class="py-2 pr-4 text-right">Precio en tienda</th>
                            <th class="py-2 text-center">Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($stats['ofertas_activas'], 0, 8) as $oferta): ?>
                            <tr class="border-t border-outline-variant/40 text-body-sm">
                                <td class="py-3 pr-4 font-semibold text-on-surface"><?= htmlspecialchars($oferta['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="py-3 pr-4">
                                    <a class="text-primary hover:underline" href="admin.php?accion=ver_productor&id=<?= (int) $oferta['id_usuario'] ?>"><?= htmlspecialchars($oferta['nom_productor'], ENT_QUOTES, 'UTF-8') ?></a>
                                </td>
                                <td class="py-3 pr-4 text-center"><span class="inline-flex rounded-full bg-error px-2 py-0.5 text-xs font-bold text-white">-<?= rtrim(rtrim(number_format((float) $oferta['descuento'], 2, '.', ''), '0'), '.') ?>%</span></td>
                                <td class="py-3 pr-4 text-right text-secondary"><s>$<?= number_format((float) $oferta['precio'], 2) ?></s></td>
                                <td class="py-3 pr-4 text-right font-bold text-error">$<?= number_format((float) $oferta['precio_final'], 2) ?></td>
                                <td class="py-3 text-center <?= (int) $oferta['cantidad'] <= 0 ? 'text-error font-bold' : '' ?>"><?= (int) $oferta['cantidad'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($stats['ofertas_activas']) > 8): ?>
                <p class="mt-3 text-xs text-secondary">Mostrando 8 de <?= count($stats['ofertas_activas']) ?> ofertas. Cada productor puede cambiar o quitar su descuento desde su panel; el administrador, desde el perfil del productor.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ((int)($stats['total_pendientes_aprobacion'] ?? 0) > 0): ?>
    <div class="bg-surface-lowest rounded-[24px] botanical-shadow overflow-hidden border border-outline-muted">
        <div class="px-gutter py-6 flex items-center justify-between border-b border-outline-muted">
            <div>
                <h3 class="font-headline-sm text-headline-sm text-primary">Productos por aprobar</h3>
                <p class="text-label-sm text-secondary mt-1">El SLA de revisión es de 3 días; vencido, el producto se aprueba automáticamente.</p>
            </div>
            <span class="estado-badge estado-pendiente"><?= (int)($stats['total_pendientes_aprobacion'] ?? 0) ?> pendiente<?= (int)($stats['total_pendientes_aprobacion'] ?? 0) !== 1 ? 's' : '' ?></span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low/50">
                    <tr>
                        <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Producto</th>
                        <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Productor</th>
                        <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Precio</th>
                        <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Plazo</th>
                        <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-right">Revisar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php foreach ($stats['pendientes_aprobacion'] as $pend): ?>
                        <?php
                        $diasRestPend = (int)($pend['dias_restantes'] ?? 0);
                        $textoPend = $diasRestPend < 0
                            ? 'Se aprueba hoy'
                            : ($diasRestPend === 0
                                ? 'Último día'
                                : 'Quedan ' . $diasRestPend . ' día' . ($diasRestPend !== 1 ? 's' : ''));
                        $clasePend = $diasRestPend <= 1 ? 'estado-rechazado' : 'estado-pendiente';
                        $productorNombre = trim((($pend['prod_nombre'] ?? '') . ' ' . ($pend['prod_apellido'] ?? '')));
                        if (($pend['prod_negocio'] ?? '') !== '') {
                            $productorNombre = $productorNombre !== '' ? $productorNombre . ' · ' . $pend['prod_negocio'] : $pend['prod_negocio'];
                        }
                        ?>
                        <tr class="hover:bg-surface-low/50 transition-colors">
                            <td class="px-gutter py-4 font-label-bold text-label-bold text-on-surface"><?= htmlspecialchars($pend['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-gutter py-4 font-body-md text-body-md text-on-surface"><?= htmlspecialchars($productorNombre, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="px-gutter py-4 font-semibold text-on-surface">B/. <?= number_format((float)($pend['precio'] ?? 0), 2) ?></td>
                            <td class="px-gutter py-4"><span class="estado-badge <?= $clasePend ?>"><?= $textoPend ?></span></td>
                            <td class="px-gutter py-4 text-right">
                                <a href="admin.php?accion=ver_productor&id=<?= (int)($pend['id_usuario'] ?? 0) ?>" class="inline-flex items-center gap-1.5 text-label-bold text-label-bold text-primary hover:text-primary-dark font-semibold">
                                    Aprobar <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter">
        <div class="lg:col-span-2 bg-surface-lowest rounded-[24px] botanical-shadow overflow-hidden flex flex-col border border-outline-muted">
            <div class="px-gutter py-6 flex justify-between items-center">
                <h3 class="font-headline-sm text-headline-sm text-primary">Pedidos Recientes</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-surface-container-low/50">
                        <tr>
                            <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Pedido</th>
                            <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Cliente</th>
                            <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider">Estado</th>
                            <th class="px-gutter py-4 font-label-bold text-label-bold text-secondary uppercase tracking-wider text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-muted">
                        <?php if (count($stats['pedidos_recientes']) === 0): ?>
                            <tr>
                                <td colspan="4" class="px-gutter py-12 text-center text-secondary font-body-md">
                                    <span class="material-symbols-outlined text-[48px] opacity-30 block mb-2">receipt_long</span>
                                    No hay pedidos registrados
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $ESTADOS = [0 => 'pendiente', 1 => 'en_camino', 2 => 'entregado']; ?>
                            <?php $ESTADOS_LABEL = [0 => 'Pendiente', 1 => 'En camino', 2 => 'Entregado']; ?>
                            <?php foreach ($stats['pedidos_recientes'] as $ped): ?>
                                <tr class="hover:bg-surface-low/50 transition-colors">
                                    <td class="px-gutter py-4 font-label-bold text-label-bold text-on-surface">#<?= (int)$ped['id'] ?></td>
                                    <td class="px-gutter py-4">
                                        <p class="font-body-md text-body-md text-on-surface"><?= htmlspecialchars(($ped['nombre'] ?? '') . ' ' . ($ped['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="font-label-sm text-label-sm text-secondary"><?= htmlspecialchars($ped['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                    </td>
                                    <td class="px-gutter py-4">
                                        <?php $estadoN = (int)($ped['estado'] ?? 0); ?>
                                        <span class="estado-badge <?= $estadoN === 2 ? 'estado-aprobado' : ($estadoN === 1 ? 'estado-pendiente' : 'estado-pendiente') ?>">
                                            <?= $ESTADOS_LABEL[$estadoN] ?>
                                        </span>
                                    </td>
                                    <td class="px-gutter py-4 text-right font-bold text-on-surface">$<?= number_format((float)($ped['total_compra'] ?? 0), 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-primary text-white rounded-[24px] p-gutter flex flex-col botanical-shadow border border-primary relative overflow-hidden">
            <div class="absolute top-0 right-0 p-8 opacity-10 pointer-events-none">
                <span class="material-symbols-outlined text-[120px]">monitoring</span>
            </div>
            <div class="relative z-10">
                <h3 class="font-headline-sm text-headline-sm text-white mb-1">Calidad y Reputación</h3>
                <p class="font-body-sm text-body-sm text-primary-fixed-dim/80">Basado en calificaciones de consumidores</p>
            </div>
            <div class="mt-8 space-y-6 relative z-10">
                <div>
                    <div class="flex justify-between items-center mb-2">
                        <span class="font-label-bold text-label-bold text-white">Calificación promedio</span>
                        <span class="font-bold text-primary-fixed" id="avgRatingValue"><?= number_format($stats['calificacion_promedio'] ?? 0, 1) ?></span>
                    </div>
                    <div class="w-full h-2.5 bg-black/30 rounded-full overflow-hidden">
                        <div class="h-full bg-primary-fixed transition-all duration-700" style="width:<?= min(100, ($stats['calificacion_promedio'] ?? 0) * 20) ?>%"></div>
                    </div>
                </div>
                <div class="flex items-center gap-3 bg-white/10 p-4 rounded-2xl border border-white/20">
                    <div class="w-10 h-10 rounded-full bg-surface-container flex items-center justify-center text-primary">
                        <span class="material-symbols-outlined">forum</span>
                    </div>
                    <div class="text-[13px]">
                        <p class="font-bold text-white"><?= (int)($stats['total_comentarios'] ?? 0) ?> comentarios</p>
                        <p class="text-primary-fixed-dim/70">Registrados en el catálogo</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
