<?php
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/productor_panel_data.php';
require_once __DIR__ . '/../../app/Services/MensajeService.php';
if (!isset($_SESSION['usuario']) || strtolower(trim($_SESSION['usuario']['nom_rol'] ?? '')) !== 'productor') {
    header('Location: ../../index.php');
    exit;
}
$idUsuarioMsg = (int) $_SESSION['usuario']['id'];
$contexto = obtenerContextoProductor($conn, $_SESSION['usuario']);
$hilos = (new MensajeService($conn))->hilos($idUsuarioMsg);
$conn->close();
$apiMensajes = '../../public/api/mensajes.php';
$mhBase = '../../';
$pageTitle = 'Mensajes';
require_once __DIR__ . '/producer_layout_start.php';
?>
<header class="pd-head">
    <div>
        <p class="pd-head-kicker"><span class="material-symbols-outlined" aria-hidden="true">forum</span>Clientes</p>
        <h1>Mensajes</h1>
        <p>Las preguntas que te hacen los clientes sobre tus productos. Responde aquí mismo.</p>
    </div>
</header>
<?php require __DIR__ . '/../shared/mensajes_hilos.php'; ?>
<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
