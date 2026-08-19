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

$contexto = obtenerContextoProductor($conn, $usuarioActual);

// BLOQUE POST PERFIL - guarda nombre/apellido/telefono y ubicacion de la finca.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'guardar_perfil') {
    header('Content-Type: application/json');
    $idProd = (int) ($usuarioActual['id'] ?? 0);
    $pedidoMinimo = filter_var(trim($_POST['pedido_minimo'] ?? ''), FILTER_VALIDATE_FLOAT);
    if ($pedidoMinimo === false || $pedidoMinimo < 0) {
        $pedidoMinimo = 0.00;
    }
    $stmt = $conn->prepare(
        "UPDATE usuarios
         SET nombre = ?, apellido = ?, telefono = ?, finca_provincia = ?, finca_distrito = ?, finca_corregimiento = ?, pedido_minimo = ?
         WHERE id = ?"
    );
    $stmt->bind_param(
        'ssssssdi',
        trim($_POST['nombre'] ?? ''),
        trim($_POST['apellido'] ?? ''),
        trim($_POST['telefono'] ?? ''),
        mb_substr(trim($_POST['finca_provincia'] ?? ''), 0, 50),
        mb_substr(trim($_POST['finca_distrito'] ?? ''), 0, 50),
        mb_substr(trim($_POST['finca_corregimiento'] ?? ''), 0, 50),
        $pedidoMinimo,
        $idProd
    );
    $stmt->execute();
    $stmt->close();
    $_SESSION['usuario']['nombre'] = trim($_POST['nombre'] ?? '');
    $_SESSION['usuario']['apellido'] = trim($_POST['apellido'] ?? '');
    $_SESSION['usuario']['telefono'] = trim($_POST['telefono'] ?? '');
    $_SESSION['usuario']['pedido_minimo'] = (float) $pedidoMinimo;
    $conn->close();
    echo json_encode(['status' => 'success', 'message' => 'Perfil actualizado']);
    exit;
}

$conn->close();

$pageTitle = 'Dashboard';
$nombreProductor = ($contexto['usuario']['nombre'] ?? 'Productor') . ' ' . ($contexto['usuario']['apellido'] ?? '');
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<div class="mb-stack-lg">
    <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Le damos la bienvenida <?= htmlspecialchars(ucfirst($contexto['usuario']['nombre'] ?? 'Productor'), ENT_QUOTES, 'UTF-8') ?></p>
    <h2 class="font-headline-lg text-headline-lg text-primary"><?= htmlspecialchars($nombreProductor, ENT_QUOTES, 'UTF-8') ?></h2>
</div>

<?php if (empty($contexto['finca_completa'])): ?>
<div class="mb-6 flex flex-col sm:flex-row sm:items-center gap-4 rounded-2xl border border-outline-muted bg-surface-container p-5">
    <span class="material-symbols-outlined text-3xl text-tertiary">agriculture</span>
    <div class="flex-1">
        <p class="font-semibold text-on-surface">Completa la ubicación de tu finca</p>
        <p class="text-body-sm text-secondary">Indica la provincia, distrito y corregimiento donde produces para coordinar la logística de tus pedidos.</p>
    </div>
    <a class="inline-flex items-center gap-2 rounded-full bg-primary px-5 py-2.5 text-body-sm font-semibold text-white hover:bg-primary-dark transition-all" href="#" onclick="openProfileModal(); return false;">
        Completar ubicación
        <span class="material-symbols-outlined text-lg">arrow_forward</span>
    </a>
</div>
<?php endif; ?>

<?php if ((int) $contexto['totalProductos'] === 0): ?>
<div class="mb-6 flex flex-col sm:flex-row sm:items-center gap-4 rounded-2xl border border-outline-muted bg-surface-container p-5">
    <span class="material-symbols-outlined text-3xl text-tertiary">inventory_2</span>
    <div class="flex-1">
        <p class="font-semibold text-on-surface">Agrega tu primer producto para completar tu registro</p>
        <p class="text-body-sm text-secondary">Para empezar a vender en DACHI necesitas publicar al menos un producto. Puedes hacerlo cuando quieras desde la sección Mis Productos.</p>
    </div>
    <a class="inline-flex items-center gap-2 rounded-full bg-primary px-5 py-2.5 text-body-sm font-semibold text-white hover:bg-primary-dark transition-all" href="productor_prod_nuevo.php">
        Agregar producto
        <span class="material-symbols-outlined text-lg">arrow_forward</span>
    </a>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-gutter mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #11663C;">
        <div class="w-10 h-10 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-4">
            <span class="material-symbols-outlined font-bold">inventory_2</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Productos</p>
        <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= (int) $contexto['totalProductos'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #b45309;">
        <div class="w-10 h-10 rounded-2xl bg-amber-50 flex items-center justify-center text-amber-700 mb-4">
            <span class="material-symbols-outlined font-bold">priority_high</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Stock bajo</p>
        <h2 class="font-headline-md text-headline-md font-bold text-amber-700 mt-1"><?= (int) $contexto['stockBajo'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #5f2f00;">
        <div class="w-10 h-10 rounded-2xl bg-orange-50 flex items-center justify-center text-orange-700 mb-4">
            <span class="material-symbols-outlined font-bold">pending_actions</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Pedidos pendientes</p>
        <h2 class="font-headline-md text-headline-md font-bold text-tertiary mt-1"><?= (int) $contexto['pedidosPendientes'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #7a8893;">
        <div class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-muted mb-4">
            <span class="material-symbols-outlined font-bold">payments</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Valor inventario</p>
        <h2 class="font-headline-md text-headline-md font-bold text-muted mt-1">$<?= number_format($contexto['valorInventario'], 2, ',', '.') ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #2f5c2f;">
        <div class="w-10 h-10 rounded-2xl bg-green-50 flex items-center justify-center text-green-700 mb-4">
            <span class="material-symbols-outlined font-bold">schedule</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Entregas próximas</p>
        <h2 class="font-headline-md text-headline-md font-bold text-on-surface mt-1"><?= (int) $contexto['entregasProximas'] ?></h2>
    </div>
</div>

<?php if (!empty($contexto['entregasProximasDetalle'])): ?>
<div class="mb-stack-lg">
    <div class="bg-amber-50 border border-amber-300 rounded-[24px] p-5 flex items-start gap-4">
        <div class="w-10 h-10 rounded-2xl bg-amber-100 flex items-center justify-center text-amber-800 shrink-0">
            <span class="material-symbols-outlined font-bold">local_shipping</span>
        </div>
        <div class="min-w-0">
            <p class="font-label-bold text-label-bold text-amber-900">Entregas que vencen en los próximos 5 días</p>
            <div class="mt-stack-md space-y-stack-md">
                <?php foreach ($contexto['entregasProximasDetalle'] as $entrega): ?>
                    <?php
                    $dias = (int) $entrega['dias_restantes'];
                    $textoDias = $dias === 0
                        ? 'Vence hoy'
                        : ($dias === 1 ? 'Vence mañana' : 'Vence en ' . $dias . ' días');
                    ?>
                    <div class="flex items-center justify-between gap-3 flex-wrap">
                        <span class="font-label-md text-label-md text-amber-900">Pedido #<?= (int) $entrega['id_pedido'] ?> — <?= htmlspecialchars(implode(', ', $entrega['productos']), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="font-label-bold text-label-bold <?= $dias <= 1 ? 'text-amber-900' : 'text-amber-700' ?>"><?= $textoDias ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php $pendientesAprobar = $contexto['productosPorAprobar'] ?? []; ?>
<?php $notifsTablero = $contexto['notificaciones'] ?? []; ?>
<?php if (!empty($pendientesAprobar) || !empty($notifsTablero)): ?>
<div class="grid gap-stack-lg xl:grid-cols-2 mb-stack-lg">
    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="p-6 flex items-center justify-between border-b border-outline-muted">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Productos por aprobar</h3>
            <span class="estado-badge estado-pendiente"><?= count($pendientesAprobar) ?> pendiente<?= count($pendientesAprobar) !== 1 ? 's' : '' ?></span>
        </div>
        <?php if (empty($pendientesAprobar)): ?>
            <p class="text-body-sm text-secondary p-6 flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">task_alt</span> No tienes productos pendientes de aprobación.</p>
        <?php else: ?>
            <ul class="divide-y divide-outline-muted">
                <?php foreach ($pendientesAprobar as $pAprobar): ?>
                    <?php
                    $diasRest = (int) $pAprobar['dias_restantes'];
                    $textoRest = $diasRest < 0
                        ? 'Se aprobará hoy'
                        : ($diasRest === 0
                            ? 'Último día de revisión'
                            : 'El admin tiene ' . $diasRest . ' día' . ($diasRest !== 1 ? 's' : '') . ' para aprobarlo');
                    $claseRest = $diasRest <= 1 ? 'estado-rechazado' : 'estado-pendiente';
                    ?>
                    <li class="px-6 py-stack-md flex items-center justify-between gap-3 flex-wrap">
                        <div class="min-w-0">
                            <p class="font-label-bold text-label-bold text-on-surface truncate"><?= htmlspecialchars($pAprobar['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-label-sm text-secondary mt-0.5">B/. <?= number_format($pAprobar['precio'], 2, ',', '.') ?> · Sin publicar hasta aprobar</p>
                        </div>
                        <div class="flex items-center gap-3 flex-none">
                            <span class="estado-badge <?= $claseRest ?>"><?= $textoRest ?></span>
                            <a href="productor_prod.php" class="p-2 rounded-full hover:bg-surface-container-low text-primary transition-all" title="Ver mis productos"><span class="material-symbols-outlined text-[18px]">chevron_right</span></a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>

    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="p-6 flex items-center justify-between border-b border-outline-muted">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Notificaciones</h3>
            <a href="#" class="text-label-sm text-primary font-semibold hover:text-primary-dark" onclick="document.getElementById('notificationMenu')?.classList.add('open'); cargarNotificaciones(); return false;">Ver todas</a>
        </div>
        <?php if (empty($notifsTablero)): ?>
            <p class="text-body-sm text-secondary p-6 flex items-center gap-2"><span class="material-symbols-outlined text-[18px]">notifications_off</span> Sin notificaciones.</p>
        <?php else: ?>
            <ul class="divide-y divide-outline-muted">
                <?php foreach (array_slice($notifsTablero, 0, 5) as $notif): ?>
                    <?php
                    $iconoNotif = $notif['tipo'] === 'producto_aprobado' ? 'check_circle' : ($notif['tipo'] === 'producto_rechazado' ? 'cancel' : ($notif['tipo'] === 'producto_autoaprobado' ? 'auto_awesome' : 'schedule'));
                    $claseIcono = $notif['tipo'] === 'producto_aprobado' ? 'text-green-700 bg-green-50' : ($notif['tipo'] === 'producto_rechazado' ? 'text-error bg-error-container' : 'text-amber-700 bg-amber-50');
                    $destinoNotif = htmlspecialchars($notif['destino'] ?? '', ENT_QUOTES, 'UTF-8');
                    ?>
                    <li class="px-6 py-stack-md <?= (int) $notif['leida'] ? '' : 'notif-unread' ?>">
                        <button type="button" class="w-full text-left flex items-start gap-3" onclick="leerNotificacion(<?= (int) $notif['id'] ?>, '<?= $destinoNotif ?>')">
                            <span class="w-9 h-9 rounded-full flex items-center justify-center flex-none <?= $claseIcono ?>"><span class="material-symbols-outlined text-[18px]"><?= $iconoNotif ?></span></span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-label-bold text-label-bold text-on-surface"><?= htmlspecialchars($notif['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="block text-body-sm text-secondary mt-0.5"><?= htmlspecialchars($notif['mensaje'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                            </span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div class="grid gap-stack-lg xl:grid-cols-[2fr_1fr]">
    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted overflow-hidden">
        <div class="p-6 flex items-center justify-between border-b border-outline-muted">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Productos recientes</h3>
            <a href="productor_prod.php" class="text-label-sm text-primary font-semibold hover:text-primary-dark">Ver todos</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-surface-container-low/50">
                    <tr>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Producto</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Precio</th>
                        <th class="px-6 py-4 font-label-bold text-label-bold text-outline tracking-wider uppercase">Stock</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-muted">
                    <?php if (empty($contexto['productos'])): ?>
                        <tr><td colspan="3" class="px-6 py-8 text-center text-secondary">No hay productos registrados para esta cuenta.</td></tr>
                    <?php else: ?>
                        <?php foreach (array_slice($contexto['productos'], 0, 5) as $producto): ?>
                            <tr class="hover:bg-surface transition-colors">
                                <td class="px-6 py-stack-md">
                                    <div class="flex items-center gap-3">
                                        <?php if (!empty($producto['imagen'])): ?>
                                            <img src="<?= htmlspecialchars($producto['imagen'], ENT_QUOTES, 'UTF-8') ?>" class="w-10 h-10 rounded-xl object-cover border border-outline-variant/30 flex-none" alt="" />
                                        <?php else: ?>
                                            <div class="w-10 h-10 rounded-xl bg-surface-container-low flex items-center justify-center text-muted flex-none">
                                                <span class="material-symbols-outlined text-[18px]">image</span>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-label-bold text-label-bold text-on-surface"><?= htmlspecialchars($producto['nombre'] ?? 'Producto', ENT_QUOTES, 'UTF-8') ?></p>
                                            <p class="text-label-sm text-secondary"><?= htmlspecialchars($producto['nom_productor'] ?? $contexto['usuario']['nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-stack-md font-label-bold text-label-bold text-on-surface">$<?= number_format((float) ($producto['precio'] ?? 0), 2, ',', '.') ?></td>
                                <td class="px-6 py-stack-md text-secondary"><?= (int) ($producto['cantidad'] ?? 0) ?> <?= htmlspecialchars($producto['unidad_vendida'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-stack-lg">
        <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted p-6">
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-4">Actividad</h3>
            <ul class="space-y-3">
                <li class="flex items-center gap-3 rounded-xl bg-surface-container px-4 py-3">
                    <span class="material-symbols-outlined text-primary">payments</span>
                    <span class="text-body-sm text-secondary">Ventas registradas: <span class="font-semibold text-on-surface">$<?= number_format($contexto['ventasTotales'], 2, ',', '.') ?></span></span>
                </li>
                <li class="flex items-center gap-3 rounded-xl bg-surface-container px-4 py-3">
                    <span class="material-symbols-outlined text-primary">star</span>
                    <span class="text-body-sm text-secondary">Reseñas promedio: <span class="font-semibold text-on-surface"><?= number_format($contexto['promedioResenas'], 1, ',', '.') ?> / 5</span></span>
                </li>
                <li class="flex items-center gap-3 rounded-xl bg-surface-container px-4 py-3">
                    <span class="material-symbols-outlined text-primary">reviews</span>
                    <span class="text-body-sm text-secondary">Total reseñas: <span class="font-semibold text-on-surface"><?= (int) $contexto['totalResenas'] ?></span></span>
                </li>
            </ul>
        </div>

        <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted p-6">
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-4">Pedidos recientes</h3>
            <?php if (empty($contexto['pedidosRecientes'])): ?>
                <p class="text-body-sm text-secondary">No hay pedidos recientes para esta cuenta.</p>
            <?php else: ?>
                <ul class="space-y-3">
                    <?php foreach ($contexto['pedidosRecientes'] as $pedido): ?>
                        <li class="rounded-xl border border-outline-muted p-3">
                            <p class="font-label-bold text-label-bold text-on-surface">#<?= (int) $pedido['id'] ?> · <?= htmlspecialchars($pedido['producto_nombre'] ?? 'Producto', ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-body-sm text-secondary">Cliente: <?= htmlspecialchars(($pedido['comprador_nombre'] ?? '') . ' ' . ($pedido['comprador_apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>