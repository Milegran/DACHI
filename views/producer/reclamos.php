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

$contexto = obtenerContextoProductor($conn, $usuarioActual);
$reclamosData = obtenerReclamosProductor($conn, $usuarioActual);
$stmtCert = $conn->prepare("SELECT COUNT(DISTINCT ped.id) AS n FROM pedidos ped JOIN info_pedidos ip ON ip.id_pedidos = ped.id JOIN productos pr ON pr.id = ip.id_productos WHERE pr.id_usuario = ? AND ped.estado_detallado = 'entregado'");
$idProdCert = (int) ($usuarioActual['id'] ?? 0);
$stmtCert->bind_param('i', $idProdCert);
$stmtCert->execute();
$entregasCert = (int) ($stmtCert->get_result()->fetch_assoc()['n'] ?? 0);
$stmtCert->close();
$metaCert = 500;
$pctCert = min(100, (int) round($entregasCert / $metaCert * 100));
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

/** CU-21: respuesta del productor a una opinión (ya enviada, o formulario para escribirla). */
function pdRespuesta(array $op): void
{
    if (!empty($op['respuesta_productor'])) {
        echo '<div class="pd-respuesta"><b><span class="material-symbols-outlined" aria-hidden="true">reply</span>Tu respuesta</b><p>' . pdEsc($op['respuesta_productor']) . '</p></div>';
        return;
    }
    $id = (int) $op['id'];
    echo '<details class="pd-rechazo" style="margin-top:10px;"><summary class="pd-btn pd-btn-claro"><span class="material-symbols-outlined" aria-hidden="true">reply</span>Responder</summary>'
        . '<form class="pd-rechazo-form pd-form js-responder" data-id="' . $id . '" novalidate>'
        . '<label for="resp' . $id . '" style="font-weight:700;">Tu respuesta al cliente</label>'
        . '<textarea id="resp' . $id . '" name="respuesta" rows="2" maxlength="500" placeholder="Ej. Gracias por avisarnos, vamos a mejorar."></textarea>'
        . '<button type="submit" class="pd-btn pd-btn-primario">Enviar respuesta</button></form></details>';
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

<section class="pd-cert <?= $entregasCert >= $metaCert ? 'is-ok' : '' ?>" aria-labelledby="pdCertTitulo">
    <span class="pd-cert-sello"><span class="material-symbols-outlined" aria-hidden="true">workspace_premium</span></span>
    <div class="pd-cert-txt">
        <h2 id="pdCertTitulo"><?= $entregasCert >= $metaCert ? '¡Eres productor certificado DACHI!' : 'Tu camino a productor certificado' ?></h2>
        <p><?= $entregasCert >= $metaCert
            ? 'Tus clientes ven tu sello dorado en cada producto. Gracias por entregar siempre bien.'
            : 'Al completar ' . $metaCert . ' pedidos entregados, tus clientes verán un sello de productor certificado en tus productos. Llevas <b>' . $entregasCert . '</b>; te faltan <b>' . ($metaCert - $entregasCert) . '</b>.' ?></p>
        <div class="pd-cert-barra" role="progressbar" aria-valuemin="0" aria-valuemax="<?= $metaCert ?>" aria-valuenow="<?= $entregasCert ?>" aria-label="Pedidos entregados"><i style="width:<?= $pctCert ?>%"></i></div>
        <small><?= $entregasCert ?> de <?= $metaCert ?> pedidos entregados (<?= $pctCert ?> %)</small>
    </div>
</section>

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
    <div style="display:grid;gap:18px;">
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
                        <?php pdRespuesta($reclamo); ?>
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
                        <?php pdRespuesta($resena); ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

        <section class="pd-card">
            <div class="pd-card-head"><h2><span class="material-symbols-outlined" aria-hidden="true">rate_review</span>Califica a tus clientes</h2></div>
            <?php if (empty($reclamosData['clientesPorCalificar'])): ?>
                <div class="pd-vacio" style="padding:28px 20px;"><span class="material-symbols-outlined" aria-hidden="true">groups</span><p>Cuando entregues un pedido podrás calificar al cliente aquí.</p></div>
            <?php else: ?>
                <?php foreach ($reclamosData['clientesPorCalificar'] as $cli): ?>
                    <article class="pd-opinion">
                        <div class="pd-opinion-top"><b><?= pdEsc(trim($cli['nombre'] . ' ' . $cli['apellido'])) ?></b><small>Pedido #<?= (int) $cli['id'] ?></small></div>
                        <details class="pd-rechazo" style="margin-top:8px;"><summary class="pd-btn pd-btn-claro"><span class="material-symbols-outlined" aria-hidden="true">star</span>Calificar cliente</summary>
                            <form class="pd-rechazo-form pd-form js-cal-cliente" data-pedido="<?= (int) $cli['id'] ?>" novalidate>
                                <label for="est<?= (int) $cli['id'] ?>" style="font-weight:700;">¿Cómo fue el trato del cliente?</label>
                                <select id="est<?= (int) $cli['id'] ?>" name="estrellas">
                                    <option value="">Elige de 1 a 5 estrellas</option>
                                    <option value="5">5 · Excelente</option><option value="4">4 · Bueno</option><option value="3">3 · Regular</option><option value="2">2 · Malo</option><option value="1">1 · Muy malo</option>
                                </select>
                                <label for="com<?= (int) $cli['id'] ?>" style="font-weight:700;">Comentario <span style="font-weight:400;">(opcional)</span></label>
                                <textarea id="com<?= (int) $cli['id'] ?>" name="comentario" rows="2" maxlength="250"></textarea>
                                <button type="submit" class="pd-btn pd-btn-primario">Enviar calificación</button>
                            </form>
                        </details>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>

    </div>
</div>

<script>
(function () {
    function enviar(form, datos) {
        var boton = form.querySelector('button[type=submit]'); boton.disabled = true;
        return fetch('../../public/api/calificaciones.php', { method: 'POST', body: new URLSearchParams(datos) })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (d) {
                if (d && d.status === 'success') { location.reload(); return; }
                DachiValidar.error(form.querySelector('textarea'), (d && d.message) || 'No pudimos enviar. Intenta de nuevo.');
                boton.disabled = false;
            });
    }
    document.querySelectorAll('.js-responder').forEach(function (f) {
        DachiValidar.campo(f.querySelector('textarea'), { etiqueta: 'tu respuesta', vacio: 'Escribe tu respuesta (mínimo 3 letras).', minLen: 3, maxLen: 500 });
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!DachiValidar.revisarTodo(f)) return;
            enviar(f, { accion: 'responder', id_calificacion: f.dataset.id, respuesta: f.querySelector('textarea').value.trim() });
        });
    });
    document.querySelectorAll('.js-cal-cliente').forEach(function (f) {
        DachiValidar.campo(f.querySelector('select'), { vacio: 'Elige cuántas estrellas le das al cliente (de 1 a 5).' });
        DachiValidar.campo(f.querySelector('textarea'), { etiqueta: 'el comentario', requerido: false, maxLen: 250 });
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!DachiValidar.revisarTodo(f)) return;
            enviar(f, { accion: 'calificar_consumidor', id_pedido: f.dataset.pedido, estrellas: f.querySelector('select').value, comentario: f.querySelector('textarea').value.trim() });
        });
    });
})();
</script>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
