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
$reclamosData = obtenerReclamosProductor($conn, $usuarioActual);
$conn->close();

$satisfaccion = $reclamosData['totalCalificaciones'] > 0
    ? round(($reclamosData['totalCalificaciones'] - $reclamosData['totalReclamos']) / $reclamosData['totalCalificaciones'] * 100)
    : 0;

$pageTitle = 'Calificaciones y Reclamos';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<div class="flex items-end justify-between mb-stack-lg">
    <div>
        <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Centro de Reclamaciones</p>
        <h2 class="font-headline-lg text-headline-lg text-primary">Reclamaciones de <?= htmlspecialchars(($contexto['usuario']['nombre'] ?? 'Productor') . ' ' . ($contexto['usuario']['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
    </div>
</div>

<section class="mb-stack-lg grid gap-gutter md:grid-cols-4">
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #11663C;">
        <div class="w-10 h-10 rounded-2xl bg-success-badge-bg flex items-center justify-center text-primary mb-4">
            <span class="material-symbols-outlined font-bold">star</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Promedio General</p>
        <h2 class="font-headline-md text-headline-md font-bold text-primary mt-1"><?= number_format($reclamosData['promedioGeneral'], 1, ',', '.') ?> <span class="text-headline-sm text-secondary">/ 5</span></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #506856;">
        <div class="w-10 h-10 rounded-2xl bg-surface-container flex items-center justify-center text-muted mb-4">
            <span class="material-symbols-outlined font-bold">reviews</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Total Reseñas</p>
        <h2 class="font-headline-md text-headline-md font-bold text-muted mt-1"><?= (int) $reclamosData['totalCalificaciones'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #ba1a1a;">
        <div class="w-10 h-10 rounded-2xl bg-error-container flex items-center justify-center text-error mb-4">
            <span class="material-symbols-outlined font-bold">warning</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Reclamos</p>
        <h2 class="font-headline-md text-headline-md font-bold text-error mt-1"><?= (int) $reclamosData['totalReclamos'] ?></h2>
    </div>
    <div class="bg-surface-lowest rounded-[24px] p-6 botanical-shadow" style="border-left:4px solid #2e7d32;">
        <div class="w-10 h-10 rounded-2xl bg-green-50 flex items-center justify-center text-green-700 mb-4">
            <span class="material-symbols-outlined font-bold">thumb_up</span>
        </div>
        <p class="font-label-sm text-label-sm uppercase tracking-widest text-secondary font-bold">Satisfacción</p>
        <h2 class="font-headline-md text-headline-md font-bold text-green-700 mt-1"><?= $satisfaccion ?>%</h2>
    </div>
</section>

<section class="grid gap-stack-lg xl:grid-cols-[2fr_1fr]">
    <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted p-6">
        <div class="mb-4 flex items-center justify-between">
            <h3 class="font-headline-sm text-headline-sm text-on-surface">Reclamaciones y Quejas</h3>
            <span class="estado-badge estado-rechazado"><?= (int) $reclamosData['totalReclamos'] ?> críticas</span>
        </div>
        <?php if (empty($reclamosData['reclamos'])): ?>
            <div class="text-center py-12">
                <span class="material-symbols-outlined text-[64px] text-outline/40">check_circle</span>
                <p class="mt-4 text-on-surface font-semibold">No hay reclamaciones registradas.</p>
                <p class="text-body-sm text-secondary mt-1">¡Tus clientes están satisfechos!</p>
            </div>
        <?php else: ?>
            <div class="space-y-stack-md">
                <?php foreach ($reclamosData['reclamos'] as $reclamo): ?>
                    <?php
                    $estrellas = (int) $reclamo['calificacion'];
                    $esAlta = $estrellas <= 1;
                    $urgencia = $esAlta
                        ? 'bg-error-container text-on-error-container border-l-4 border-error'
                        : 'bg-surface-container text-tertiary border-l-4 border-tertiary';
                    $urgenciaLabel = $esAlta ? 'URGENCIA ALTA' : 'URGENCIA MEDIA';
                    $urgenciaBadge = $esAlta ? 'bg-error text-white' : 'bg-tertiary text-white';
                    ?>
                    <div class="rounded-xl p-4 <?= $urgencia ?>">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <p class="font-semibold text-on-surface"><?= htmlspecialchars($reclamo['consumidor_nombre'] . ' ' . $reclamo['consumidor_apellido'], ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="text-body-sm text-secondary">Producto: <?= htmlspecialchars($reclamo['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full <?= $urgenciaBadge ?>"><?= $urgenciaLabel ?></span>
                        </div>
                        <div class="flex items-center gap-1 mb-2">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <span class="material-symbols-outlined text-sm <?= $i <= $estrellas ? 'text-tertiary' : 'text-outline-variant' ?>" <?= $i <= $estrellas ? 'style="font-variation-settings: \'FILL\' 1;"' : '' ?>>star</span>
                            <?php endfor; ?>
                            <span class="text-xs text-secondary ml-1"><?= $estrellas ?>/5</span>
                        </div>
                        <?php if (!empty($reclamo['comentario'])): ?>
                            <p class="text-body-sm text-on-surface bg-surface-lowest/60 p-3 rounded-lg italic">"<?= htmlspecialchars($reclamo['comentario'], ENT_QUOTES, 'UTF-8') ?>"</p>
                        <?php else: ?>
                            <p class="text-body-sm text-secondary italic">Sin comentario adicional.</p>
                        <?php endif; ?>
                        <p class="text-label-sm text-secondary mt-2"><?= date('d M Y, H:i', strtotime($reclamo['created_at'])) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="space-y-stack-lg">
        <div class="bg-surface-lowest rounded-[24px] botanical-shadow border border-outline-muted p-6">
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-4">Reseñas Positivas</h3>
            <?php if (empty($reclamosData['buenasCalificaciones'])): ?>
                <p class="text-body-sm text-secondary">No hay reseñas positivas recientes.</p>
            <?php else: ?>
                <ul class="space-y-3">
                    <?php foreach ($reclamosData['buenasCalificaciones'] as $resena): ?>
                        <li class="rounded-xl bg-surface-container p-3">
                            <div class="flex items-center gap-1 mb-1">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="material-symbols-outlined text-xs <?= $i <= (int) $resena['calificacion'] ? 'text-primary' : 'text-outline-variant' ?>" <?= $i <= (int) $resena['calificacion'] ? 'style="font-variation-settings: \'FILL\' 1;"' : '' ?>>star</span>
                                <?php endfor; ?>
                            </div>
                            <p class="font-semibold text-on-surface text-body-sm"><?= htmlspecialchars($resena['consumidor_nombre'] . ' ' . $resena['consumidor_apellido'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p class="text-label-sm text-secondary">sobre <?= htmlspecialchars($resena['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></p>
                            <?php if (!empty($resena['comentario'])): ?>
                                <p class="text-body-sm text-secondary mt-1">"<?= htmlspecialchars(mb_substr($resena['comentario'], 0, 100, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?><?= mb_strlen($resena['comentario'], 'UTF-8') > 100 ? '...' : '' ?>"</p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="bg-surface-container rounded-[24px] p-6">
            <h3 class="font-headline-sm text-headline-sm text-on-surface mb-4">Consejos</h3>
            <ul class="space-y-3 text-body-sm text-secondary">
                <li class="flex items-start gap-2">
                    <span class="material-symbols-outlined text-primary text-sm mt-0.5">check_circle</span>
                    Responde a las reclamaciones dentro de 24 horas.
                </li>
                <li class="flex items-start gap-2">
                    <span class="material-symbols-outlined text-primary text-sm mt-0.5">check_circle</span>
                    Ofrece soluciones claras y justas.
                </li>
                <li class="flex items-start gap-2">
                    <span class="material-symbols-outlined text-primary text-sm mt-0.5">check_circle</span>
                    Mantén la calma y sé profesional.
                </li>
                <li class="flex items-start gap-2">
                    <span class="material-symbols-outlined text-primary text-sm mt-0.5">check_circle</span>
                    Usa las reseñas positivas como testimonios.
                </li>
            </ul>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>