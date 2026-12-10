<?php
// Bandeja de mensajes: consultas a productores (CU-22/23) y soporte (CU-36).
require_once __DIR__ . '/../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../app/Services/MensajeService.php';
if (!isset($_SESSION['usuario'])) {
    header('Location: ../index.php');
    exit;
}
$idUsuarioMsg = (int) $_SESSION['usuario']['id'];
$rol = strtolower(trim($_SESSION['usuario']['nom_rol'] ?? ''));
$volver = $rol === 'administrador' || $rol === 'admin' ? '../admin.php' : ($rol === 'productor' ? '../views/producer/productor.php' : '../panel.php');
$filtro = in_array($_GET['ver'] ?? '', ['soporte', 'consultas', 'pedidos'], true) ? $_GET['ver'] : 'todos';
$hilos = (new MensajeService($conn))->hilos($idUsuarioMsg, $filtro);
$conn->close();
$apiMensajes = 'api/mensajes.php';
$mhBase = '../';
$ajustes = isset($_COOKIE['dachi_ajustes']) ? json_decode($_COOKIE['dachi_ajustes'], true) : [];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Mensajes</title>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet" />
    <link href="../css/dachi-validar.css?v=20261211a" rel="stylesheet" />
    <style>body{font-family:system-ui,sans-serif;background:#f6f8f6;margin:0;color:#1a2a20}main{max-width:820px;margin:0 auto;padding:24px 16px}
    a.volver{display:inline-flex;gap:6px;align-items:center;color:#11663C;font-weight:700;text-decoration:none;margin-bottom:12px}h1{margin:0 0 4px}
    .filtros{display:flex;gap:8px;margin:14px 0}.filtros a{padding:6px 14px;border-radius:99px;border:1px solid #c9d1cb;text-decoration:none;color:#1a2a20}.filtros a.on{background:#11663C;color:#fff;border-color:#11663C}</style>
</head>
<body>
<main>
    <a class="volver" href="<?= $volver ?>"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>Volver</a>
    <h1>Mensajes</h1>
    <p>Tus preguntas a productores y tus consultas a soporte.</p>

    <form class="mh-nuevo" id="soporteForm" novalidate>
        <style>.mh-nuevo{border:1px dashed #9db3a4;border-radius:16px;padding:18px;margin:16px 0;display:grid;gap:10px;background:#fff}.mh-nuevo input,.mh-nuevo textarea{width:100%;box-sizing:border-box;padding:12px 14px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;font-size:16px}.mh-nuevo button{justify-self:start;padding:10px 18px;border:0;border-radius:12px;background:#11663C;color:#fff;font-weight:700;cursor:pointer}</style>
        <strong>Escribir a soporte de DACHI</strong>
        <label for="soporteAsunto">Tema</label>
        <input id="soporteAsunto" maxlength="120" placeholder="Ej. No me llegó mi pedido" />
        <label for="soporteCuerpo">Tu consulta</label>
        <textarea id="soporteCuerpo" rows="3" maxlength="1000"></textarea>
        <button type="submit">Enviar a soporte</button>
    </form>

    <nav class="filtros" aria-label="Filtrar">
        <a href="mensajes.php" class="<?= $filtro === 'todos' ? 'on' : '' ?>">Todos</a>
        <a href="mensajes.php?ver=consultas" class="<?= $filtro === 'consultas' ? 'on' : '' ?>">Productores</a>
        <a href="mensajes.php?ver=pedidos" class="<?= $filtro === 'pedidos' ? 'on' : '' ?>">Pedidos</a>
        <a href="mensajes.php?ver=soporte" class="<?= $filtro === 'soporte' ? 'on' : '' ?>">Soporte</a>
    </nav>
    <?php require __DIR__ . '/../views/shared/mensajes_hilos.php'; ?>
</main>
<script>
(function () {
    var f = document.getElementById('soporteForm'), a = document.getElementById('soporteAsunto'), c = document.getElementById('soporteCuerpo');
    DachiValidar.campo(a, { etiqueta: 'el tema', vacio: 'Escribe el tema de tu consulta.', maxLen: 120 });
    DachiValidar.campo(c, { etiqueta: 'tu consulta', vacio: 'Escribe tu consulta (mínimo 3 letras).', minLen: 3, maxLen: 1000 });
    f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!DachiValidar.revisarTodo(f)) return;
        fetch(<?= json_encode($apiMensajes) ?>, { method: 'POST', body: new URLSearchParams({ accion: 'soporte', asunto: a.value.trim(), cuerpo: c.value.trim() }) })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (d) { if (d && d.status === 'success') location.reload(); else DachiValidar.error(c, (d && d.message) || 'No pudimos enviar. Intenta de nuevo.'); });
    });
})();
</script>
</body>
</html>
