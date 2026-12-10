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

$total = (int) $reclamosData['totalCalificaciones'];
$malas = (int) $reclamosData['totalReclamos'];
$promedio = (float) $reclamosData['promedioGeneral'];
$satisfaccion = $total > 0 ? (int) round(($total - $malas) / $total * 100) : 0;

/** Estrellas con texto alternativo (no depende solo de la imagen). */
function pdEstrellas(int $n): string
{
    $html = '<span class="pd-estrellas" role="img" aria-label="' . $n . ' de 5 estrellas">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="material-symbols-outlined' . ($i <= $n ? '' : ' is-vacia') . '" aria-hidden="true">star</span>';
    }
    return $html . '</span>';
}

$pageTitle = 'Opiniones de clientes';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<header class="pd-head">
    <div>
        <p class="pd-head-kicker"><span class="material-symbols-outlined" aria-hidden="true">star</span>Lo que dicen de ti</p>
        <h1>Opiniones de clientes</h1>
        <p>Los clientes califican tus productos de 1 a 5 estrellas. Arriba están las quejas que conviene atender primero.</p>
    </div>
</header>

<div class="pd-grid-21">
    <section class="pd-card pd-nota-grande" aria-label="Calificación promedio">
        <b><?= number_format($promedio, 1) ?></b>
        <div>
            <?= pdEstrellas((int) round($promedio)) ?>
            <p style="margin-top:6px;font-size:1.02rem;color:var(--pd-texto);">Tu calificación promedio, de <?= $total ?> opinion<?= $total !== 1 ? 'es' : '' ?>.</p>
        </div>
    </section>
    <section class="pd-cifras" style="grid-template-columns:1fr 1fr;">
        <div class="pd-cifra" style="--c:#11663C;">
            <span class="pd-cifra-ico"><span class="material-symbols-outlined" aria-hidden="true">sentiment_satisfied</span></span>
            <div><b><?= $satisfaccion ?>%</b><small>Clientes contentos</small></div>
        </div>
        <div class="pd-cifra" style="--c:<?= $malas > 0 ? '#b42318' : '#11663C' ?>;">
            <span class="pd-cifra-ico"><span class="material-symbols-outlined" aria-hidden="true"><?= $malas > 0 ? 'sentiment_dissatisfied' : 'thumb_up' ?></span></span>
            <div><b><?= $malas ?></b><small>Quejas</small></div>
        </div>
    </section>
</div>

<div class="pd-grid-21" style="margin-top:22px;align-items:start;">
    <section class="pd-card">
        <div class="pd-card-head">
            <h2><span class="material-symbols-outlined" aria-hidden="true">report</span>Quejas para atender</h2>
            <?php if ($malas > 0): ?><span class="pd-tag pd-tag-rojo"><span class="material-symbols-outlined" aria-hidden="true">priority_high</span><?= $malas ?></span><?php endif; ?>
        </div>
        <?php if (empty($reclamosData['reclamos'])): ?>
            <div class="pd-vacio">
                <span class="material-symbols-outlined" aria-hidden="true">sentiment_very_satisfied</span>
                <strong>¡No tienes quejas!</strong>
                <p>Tus clientes están contentos. Sigue así.</p>
            </div>
        <?php else: ?>
            <?php foreach ($reclamosData['reclamos'] as $reclamo): ?>
                <?php $n = (int) $reclamo['calificacion']; ?>
                <article class="pd-opinion">
                    <div class="pd-opinion-top">
                        <b><?= pdEsc(trim($reclamo['consumidor_nombre'] . ' ' . $reclamo['consumidor_apellido'])) ?></b>
                        <span class="pd-tag <?= $n <= 1 ? 'pd-tag-rojo' : 'pd-tag-ambar' ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $n <= 1 ? 'priority_high' : 'info' ?></span><?= $n <= 1 ? 'Atender pronto' : 'Revisar' ?></span>
                    </div>
                    <p style="margin-top:4px;color:var(--pd-texto);">Sobre: <b style="color:var(--pd-tinta);"><?= pdEsc($reclamo['producto_nombre']) ?></b></p>
                    <div style="margin-top:6px;"><?= pdEstrellas($n) ?></div>
                    <?php if (!empty($reclamo['comentario'])): ?>
                        <blockquote>“<?= pdEsc($reclamo['comentario']) ?>”</blockquote>
                    <?php else: ?>
                        <p style="margin:8px 0 4px;color:var(--pd-texto);font-style:italic;">El cliente no dejó comentario.</p>
                    <?php endif; ?>
                    <small><?= pdFecha($reclamo['created_at']) ?></small>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <div style="display:grid;gap:18px;">
        <section class="pd-card">
            <div class="pd-card-head"><h2><span class="material-symbols-outlined" aria-hidden="true">favorite</span>Buenas opiniones</h2></div>
            <?php if (empty($reclamosData['buenasCalificaciones'])): ?>
                <div class="pd-vacio" style="padding:28px 20px;">
                    <span class="material-symbols-outlined" aria-hidden="true">reviews</span>
                    <p>Aún no hay opiniones buenas recientes.</p>
                </div>
            <?php else: ?>
                <?php foreach ($reclamosData['buenasCalificaciones'] as $resena): ?>
                    <article class="pd-opinion">
                        <div class="pd-opinion-top">
                            <b><?= pdEsc(trim($resena['consumidor_nombre'] . ' ' . $resena['consumidor_apellido'])) ?></b>
                            <?= pdEstrellas((int) $resena['calificacion']) ?>
                        </div>
                        <p style="margin-top:4px;color:var(--pd-texto);">Sobre: <?= pdEsc($resena['producto_nombre']) ?></p>
                        <?php if (!empty($resena['comentario'])): ?>
                            <blockquote>“<?= pdEsc(mb_strimwidth($resena['comentario'], 0, 140, '…', 'UTF-8')) ?>”</blockquote>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="pd-card">
            <div class="pd-card-head"><h2><span class="material-symbols-outlined" aria-hidden="true">lightbulb</span>Consejos</h2></div>
            <ul class="pd-lista">
                <li><span class="pd-lista-ico"><span class="material-symbols-outlined" aria-hidden="true">schedule</span></span><span class="pd-lista-txt"><b style="white-space:normal;">Entrega a tiempo</b><small>Es lo que más valoran los clientes.</small></span></li>
                <li><span class="pd-lista-ico"><span class="material-symbols-outlined" aria-hidden="true">photo_camera</span></span><span class="pd-lista-txt"><b style="white-space:normal;">Usa fotos reales</b><small>Que el cliente reciba lo que vio.</small></span></li>
                <li><span class="pd-lista-ico"><span class="material-symbols-outlined" aria-hidden="true">eco</span></span><span class="pd-lista-txt"><b style="white-space:normal;">Envía producto fresco</b><small>Revisa la calidad antes de empacar.</small></span></li>
            </ul>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
