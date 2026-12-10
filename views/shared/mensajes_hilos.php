<?php
// Bandeja de mensajes compartida (consumidor, productor y administrador).
// Espera: $hilos (MensajeService::hilos), $idUsuarioMsg, $apiMensajes (ruta a public/api/mensajes.php).
$mhEsc = static fn ($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
?>
<style>
.mh-lista{display:grid;gap:16px}.mh-hilo{border:1px solid #d5dbd6;border-radius:16px;background:#fff;padding:18px}
.mh-top{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center}
.mh-top h3{margin:0;font-size:1.05rem}.mh-tag{font-size:.75rem;font-weight:700;padding:3px 10px;border-radius:99px;background:#e3f1e8;color:#11663C}
.mh-tag.nuevo{background:#fde8e6;color:#b42318}
.mh-msg{margin-top:10px;padding:10px 14px;border-radius:12px;background:#f3f5f3}.mh-msg.mio{background:#e3f1e8;margin-left:24px}
.mh-msg small{display:block;color:#5b655e;margin-bottom:2px}.mh-msg p{margin:0;white-space:pre-wrap}
.mh-form{margin-top:12px;display:grid;gap:8px}.mh-form textarea,.mh-nuevo input,.mh-nuevo textarea{width:100%;padding:12px 14px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;font-size:16px}
.mh-form button,.mh-nuevo button{justify-self:start;padding:10px 18px;border:0;border-radius:12px;background:#11663C;color:#fff;font-weight:700;cursor:pointer}
.mh-nuevo{border:1px dashed #9db3a4;border-radius:16px;padding:18px;margin-bottom:20px;display:grid;gap:10px}
.mh-vacio{padding:28px;text-align:center;color:#5b655e}
</style>
<script src="<?= $mhBase ?? '../' ?>js/dachi-validar.js?v=20261211a"></script>
<div class="mh-lista" id="mhLista">
<?php if (empty($hilos)): ?>
    <div class="mh-vacio">Todavía no tienes conversaciones.</div>
<?php endif; ?>
<?php foreach ($hilos as $h): ?>
    <article class="mh-hilo" data-hilo="<?= (int) $h['id'] ?>">
        <div class="mh-top">
            <h3><?= $mhEsc($h['asunto']) ?></h3>
            <span>
                <span class="mh-tag"><?= $h['tipo'] === 'soporte' ? 'Soporte' : ($h['tipo'] === 'pedido' ? 'Pedido #' . (int) $h['id_pedido'] : 'Consulta') ?></span>
                <?php if ((int) $h['sin_leer'] > 0): ?><span class="mh-tag nuevo"><?= (int) $h['sin_leer'] ?> nuevo<?= $h['sin_leer'] > 1 ? 's' : '' ?></span><?php endif; ?>
            </span>
        </div>
        <?php if (!empty($h['producto'])): ?><p style="margin:4px 0 0;color:#5b655e;">Sobre: <?= $mhEsc($h['producto']) ?></p><?php endif; ?>
        <div class="mh-msg <?= (int) $h['id_remitente'] === $idUsuarioMsg ? 'mio' : '' ?>"><small><?= (int) $h['id_remitente'] === $idUsuarioMsg ? 'Tú' : ((int) ($h['rol_remitente'] ?? 0) === 4 ? 'Soporte DACHI' : $mhEsc($h['remitente']) . (($h['tipo'] ?? '') === 'pedido' ? ' (' . ((int) ($h['rol_remitente'] ?? 0) === 2 ? 'productor' : 'consumidor') . ')' : '')) ?> · <?= $mhEsc($h['creado_en']) ?></small><p><?= $mhEsc($h['cuerpo']) ?></p></div>
        <?php foreach ($h['respuestas'] as $r): ?>
            <div class="mh-msg <?= (int) $r['id_remitente'] === $idUsuarioMsg ? 'mio' : '' ?>"><small><?= (int) $r['id_remitente'] === $idUsuarioMsg ? 'Tú' : ((int) ($r['rol_remitente'] ?? 0) === 4 ? 'Soporte DACHI' : $mhEsc($r['remitente']) . (($h['tipo'] ?? '') === 'pedido' ? ' (' . ((int) ($r['rol_remitente'] ?? 0) === 2 ? 'productor' : 'consumidor') . ')' : '')) ?> · <?= $mhEsc($r['creado_en']) ?></small><p><?= $mhEsc($r['cuerpo']) ?></p></div>
        <?php endforeach; ?>
        <form class="mh-form js-mh-responder" data-hilo="<?= (int) $h['id'] ?>" novalidate>
            <label for="mhr<?= (int) $h['id'] ?>" style="font-weight:700;">Responder</label>
            <?php if (!empty($h['es_admin']) && $h['tipo'] === 'pedido'): ?>
                <label for="mhp<?= (int) $h['id'] ?>">Escribirle a</label>
                <select id="mhp<?= (int) $h['id'] ?>" class="mh-para" style="padding:10px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;"><option value="consumidor">El consumidor</option><option value="productor">El productor</option></select>
            <?php endif; ?>
            <textarea id="mhr<?= (int) $h['id'] ?>" rows="2" maxlength="1000" placeholder="Escribe tu respuesta"></textarea>
            <button type="submit">Enviar</button>
        </form>
    </article>
<?php endforeach; ?>
</div>
<script>
(function () {
    var api = <?= json_encode($apiMensajes) ?>;
    document.querySelectorAll('.js-mh-responder').forEach(function (f) {
        var ta = f.querySelector('textarea');
        DachiValidar.campo(ta, { etiqueta: 'tu respuesta', vacio: 'Escribe tu respuesta (mínimo 3 letras).', minLen: 3, maxLen: 1000 });
        f.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!DachiValidar.revisarTodo(f)) return;
            fetch(api, { method: 'POST', body: new URLSearchParams({ accion: 'responder', id_hilo: f.dataset.hilo, cuerpo: ta.value.trim(), para: (f.querySelector('.mh-para') || {}).value || '' }) })
                .then(function (r) { return r.json().catch(function () { return null; }); })
                .then(function (d) { if (d && d.status === 'success') location.reload(); else DachiValidar.error(ta, (d && d.message) || 'No pudimos enviar. Intenta de nuevo.'); });
        });
    });
    document.querySelectorAll('.mh-hilo').forEach(function (h) {
        if (h.querySelector('.mh-tag.nuevo')) fetch(api, { method: 'POST', body: new URLSearchParams({ accion: 'marcar_leido', id_hilo: h.dataset.hilo }) });
    });
})();
</script>
