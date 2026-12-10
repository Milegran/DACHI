<?php
// Preguntas frecuentes y contacto con el administrador, dentro de "Mis pedidos".
// Espera: $ayudaRol ('consumidor'|'productor'), $ayudaApi (ruta a public/api/mensajes.php), $ayudaMensajes (ruta a la bandeja).
$ayudaRol = $ayudaRol ?? 'consumidor';
$faq = $ayudaRol === 'productor' ? [
    ['¿Cuándo debo entregar un pedido a logística?', 'Confirma el pedido y prepáralo antes de la fecha límite que ves en la tarjeta. Cuando lo tengas listo, entrégalo al proveedor logístico en la ventana de recogida y toca "Ya se lo entregué a logística".'],
    ['¿Puedo rechazar un pedido?', 'Sí, mientras esté en "Nuevo". Toca "Rechazar" y explica el motivo; el cliente recibe un aviso y el dinero se reembolsa.'],
    ['¿Cuándo me pagan mis ventas?', 'Los pedidos entregados suman a "Mi dinero". DACHI descuenta su comisión y te transfiere el resto; el desembolso lo gestiona el equipo de DACHI.'],
    ['¿Por qué un cliente lejano tiene un mínimo de compra?', 'Para que el envío entre provincias distantes valga la pena, DACHI exige un monto mínimo según la distancia. Tú no tienes que hacer nada.'],
    ['Un cliente me escribió sobre su pedido, ¿dónde respondo?', 'En Mensajes, en el menú. El equipo de DACHI también ve la conversación y puede ayudar.'],
] : [
    ['¿Cuándo llega mi pedido?', 'Cada pedido muestra su "Entrega estimada". Depende de la ventana de recogida del productor y de la distancia entre su provincia y la tuya (de 0 a 3 días extra).'],
    ['¿Por qué me piden un mínimo de compra?', 'Si el productor está en una provincia lejana a la tuya, hay un monto mínimo por pedido (B/.3, B/.8 o B/.15 según la distancia). En el carrito te decimos cuánto te falta.'],
    ['¿Puedo cancelar mi pedido?', 'Escríbenos desde aquí si todavía no va en camino. Si ya salió, el productor o soporte te dirán qué opciones hay.'],
    ['Mi producto llegó en mal estado o distinto, ¿qué hago?', 'Escribe al productor desde la tarjeta del pedido ("Escribir al productor") o a soporte aquí abajo, con una descripción de lo que pasó.'],
    ['¿Cómo pago?', 'Con efectivo contra entrega, Yappy o transferencia. Puedes guardar tus datos en Configuración → Datos bancarios.'],
];
$esc = static fn ($t) => htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8');
?>
<style>
.ay-wrap{margin-top:32px;border:1px solid #d5dbd6;border-radius:20px;background:#fff;padding:22px}
.ay-wrap h2{margin:0 0 4px;font-size:1.25rem;display:flex;gap:8px;align-items:center;color:#11663C}
.ay-wrap .ay-sub{margin:0 0 14px;color:#5b655e;font-size:.95rem}
.ay-faq details{border-top:1px solid #e3e8e4;padding:12px 2px}.ay-faq details:first-of-type{border-top:0}
.ay-faq summary{cursor:pointer;font-weight:700;color:#1a2a20;list-style:none;display:flex;justify-content:space-between;gap:10px}
.ay-faq summary::after{content:'+';color:#11663C;font-size:1.3rem;line-height:1}.ay-faq details[open] summary::after{content:'−'}
.ay-faq p{margin:8px 0 0;color:#46514a;line-height:1.5}
.ay-form{margin-top:18px;border-top:1px dashed #9db3a4;padding-top:16px;display:grid;gap:8px}
.ay-form input,.ay-form textarea{width:100%;box-sizing:border-box;padding:12px 14px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;font-size:16px}
.ay-form button{justify-self:start;padding:10px 18px;border:0;border-radius:12px;background:#11663C;color:#fff;font-weight:700;cursor:pointer}
.ay-ok{color:#11663C;font-weight:700;margin:0}
</style>
<section class="ay-wrap" aria-labelledby="ayTitulo">
    <h2 id="ayTitulo"><span class="material-symbols-outlined" aria-hidden="true">help</span>Preguntas frecuentes y ayuda</h2>
    <p class="ay-sub">Revisa las dudas más comunes o escríbele directamente al equipo de DACHI.</p>
    <div class="ay-faq">
        <?php foreach ($faq as [$q, $a]): ?>
            <details><summary><?= $esc($q) ?></summary><p><?= $esc($a) ?></p></details>
        <?php endforeach; ?>
    </div>
    <form class="ay-form" id="ayForm" novalidate>
        <strong>¿No encontraste lo que buscas? Escríbele al administrador</strong>
        <label for="ayAsunto">Tema</label>
        <input id="ayAsunto" maxlength="120" placeholder="Ej. Problema con un pedido" />
        <label for="ayCuerpo">Tu mensaje</label>
        <textarea id="ayCuerpo" rows="3" maxlength="1000"></textarea>
        <p class="ay-ok" id="ayOk" role="status" hidden></p>
        <button type="submit">Enviar al administrador</button>
    </form>
</section>
<script>
(function () {
    var f = document.getElementById('ayForm'), a = document.getElementById('ayAsunto'), c = document.getElementById('ayCuerpo'), ok = document.getElementById('ayOk');
    DachiValidar.campo(a, { etiqueta: 'el tema', vacio: 'Escribe el tema de tu consulta.', maxLen: 120 });
    DachiValidar.campo(c, { etiqueta: 'tu mensaje', vacio: 'Escribe tu mensaje (mínimo 3 letras).', minLen: 3, maxLen: 1000 });
    f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!DachiValidar.revisarTodo(f)) return;
        fetch(<?= json_encode($ayudaApi) ?>, { method: 'POST', body: new URLSearchParams({ accion: 'soporte', asunto: a.value.trim(), cuerpo: c.value.trim() }) })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (d) {
                if (d && d.status === 'success') {
                    a.value = ''; c.value = '';
                    ok.innerHTML = 'Recibimos tu mensaje. El administrador te responderá en <a href="<?= $esc($ayudaMensajes) ?>" style="color:#11663C;text-decoration:underline">Mensajes</a>.';
                    ok.hidden = false;
                } else { DachiValidar.error(c, (d && d.message) || 'No pudimos enviar. Intenta de nuevo.'); }
            });
    });
})();
</script>
