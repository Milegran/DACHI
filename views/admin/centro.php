<?php $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<style>
.cc-card{background:#fff;border:1px solid #d5dbd6;border-radius:18px;padding:22px;margin-bottom:20px}.cc-card h2{margin:0 0 4px;font-size:1.2rem;display:flex;gap:8px;align-items:center}
.cc-card p.sub{margin:0 0 14px;color:#5b655e}.cc-card input,.cc-card textarea,.cc-card select{width:100%;padding:11px 14px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;margin:4px 0 10px;box-sizing:border-box}
.cc-btn{padding:10px 18px;border:0;border-radius:12px;background:#11663C;color:#fff;font-weight:700;cursor:pointer}.cc-btn.sec{background:#fff;color:#11663C;border:1.5px solid #11663C}.cc-btn.rojo{background:#b42318}
.cc-ok{background:#e3f1e8;color:#11663C;padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:700}.cc-err{background:#fde8e6;color:#b42318;padding:12px 16px;border-radius:12px;margin-bottom:16px;font-weight:700}
.cc-rep{border-top:1px solid #e3e7e4;padding:12px 0;display:flex;gap:12px;justify-content:space-between;flex-wrap:wrap;align-items:center}
.cc-tag{font-size:.75rem;font-weight:700;padding:3px 10px;border-radius:99px;background:#fff1d6;color:#8a5a00}.cc-tag.ok{background:#e3f1e8;color:#11663C}
</style>
<header style="margin-bottom:20px"><h1 style="margin:0">Centro de control</h1><p style="color:#5b655e;margin:4px 0 0">Reportes de productos, avisos a usuarios, soporte y ajustes del sistema.</p></header>
<?php if ($aviso): ?><div class="cc-ok" role="status"><?= $e($aviso) ?></div><?php endif; ?>
<?php if ($error): ?><div class="cc-err" role="alert"><?= $e($error) ?></div><?php endif; ?>

<section class="cc-card" aria-labelledby="ccSoporte">
    <h2 id="ccSoporte"><span class="material-symbols-outlined" aria-hidden="true">support_agent</span>Soporte y consultas</h2>
    <p class="sub"><?= $soporteSinResponder > 0 ? "Hay <b>$soporteSinResponder</b> consulta(s) sin responder." : 'No hay consultas pendientes.' ?></p>
    <a class="cc-btn" style="text-decoration:none;display:inline-block" href="public/mensajes.php?ver=soporte">Abrir bandeja de soporte</a>
    <a class="cc-btn" style="text-decoration:none;display:inline-block" href="public/mensajes.php?ver=pedidos">Conversaciones sobre pedidos</a>
</section>

<section class="cc-card" aria-labelledby="ccRep">
    <h2 id="ccRep"><span class="material-symbols-outlined" aria-hidden="true">flag</span>Productos reportados</h2>
    <p class="sub">Los clientes avisan cuando algo no está bien en un producto. Ocúltalo de la tienda o descarta el reporte.</p>
    <?php if (!$reportes): ?><p>No hay reportes.</p><?php endif; ?>
    <?php foreach ($reportes as $r): ?>
        <div class="cc-rep">
            <div><b><?= $e($r['producto']) ?></b> <span class="cc-tag <?= $r['estado'] === 'pendiente' ? '' : 'ok' ?>"><?= $e(ucfirst($r['estado'])) ?></span>
                <div style="color:#5b655e">“<?= $e($r['motivo']) ?>” — <?= $e($r['reporta']) ?>, <?= $e($r['creado_en']) ?></div></div>
            <?php if ($r['estado'] === 'pendiente'): ?>
            <form method="post" action="admin.php?accion=centro_control" style="display:flex;gap:8px">
                <input type="hidden" name="subaccion" value="resolver_reporte_producto"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button class="cc-btn rojo" name="decision" value="ocultar" type="submit">Ocultar producto</button>
                <button class="cc-btn sec" name="decision" value="descartar" type="submit">Descartar</button>
            </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</section>

<section class="cc-card" aria-labelledby="ccAviso">
    <h2 id="ccAviso"><span class="material-symbols-outlined" aria-hidden="true">campaign</span>Enviar un aviso</h2>
    <p class="sub">El aviso aparece en la campana de notificaciones de cada usuario.</p>
    <form method="post" action="admin.php?accion=centro_control" id="avisoForm" novalidate>
        <input type="hidden" name="subaccion" value="enviar_anuncio">
        <label for="avPara">¿A quién?</label>
        <select id="avPara" name="para"><option value="">Elige un grupo</option><option value="consumidores">Consumidores</option><option value="productores">Productores</option><option value="logisticos">Logística</option><option value="todos">Todos</option></select>
        <label for="avTitulo">Título</label><input id="avTitulo" name="titulo" maxlength="80" />
        <label for="avMensaje">Mensaje</label><textarea id="avMensaje" name="mensaje" rows="3" maxlength="400"></textarea>
        <button class="cc-btn" type="submit">Enviar aviso</button>
    </form>
</section>

<section class="cc-card" aria-labelledby="ccConf">
    <h2 id="ccConf"><span class="material-symbols-outlined" aria-hidden="true">tune</span>Configuración del sistema</h2>
    <p class="sub">Se aplica a los pedidos nuevos; los pedidos ya hechos no cambian.</p>
    <form method="post" action="admin.php?accion=centro_control" id="confForm" novalidate>
        <input type="hidden" name="subaccion" value="guardar_configuracion">
        <label for="cfCom">Comisión de DACHI sobre cada venta (%)</label>
        <input id="cfCom" name="comision_porcentaje" inputmode="decimal" value="<?= $e($config['comision_porcentaje']['valor'] ?? '5.00') ?>" />
        <button class="cc-btn" type="submit">Guardar</button>
    </form>
</section>
<link href="css/dachi-validar.css?v=20261211a" rel="stylesheet" />
<script src="js/dachi-validar.js?v=20261211a"></script>
<script>
(function () {
    var V = window.DachiValidar; if (!V) return;
    V.campo('avPara', { vacio: 'Elige a quién le llega el aviso.' });
    V.campo('avTitulo', { etiqueta: 'el título', vacio: 'Escribe el título del aviso.', minLen: 3, maxLen: 80 });
    V.campo('avMensaje', { etiqueta: 'el mensaje', vacio: 'Escribe el mensaje del aviso.', minLen: 3, maxLen: 400 });
    V.campo('cfCom', { etiqueta: 'la comisión', vacio: 'Escribe la comisión, por ejemplo 5 o 7.5.', tipo: 'decimal', min: 0, max: 30, decimales: 2 });
    document.getElementById('avisoForm').addEventListener('submit', function (e) { if (!V.revisarTodo(this)) e.preventDefault(); });
    document.getElementById('confForm').addEventListener('submit', function (e) { if (!V.revisarTodo(this)) e.preventDefault(); });
})();
</script>
