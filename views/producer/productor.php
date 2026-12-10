<?php
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Controllers/Producer/ProductorController.php';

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

$controller = new ProductorController($conn, $usuarioActual);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $url = $controller->manejarPost($_POST, $_FILES, $conn);
    if ($url !== null) {
        $conn->close();
        header('Location: ' . $url);
        exit;
    }
}

$accion = (string) ($_GET['accion'] ?? 'tablero');
if ($accion === 'exportar_ventas') {
    $controller->exportarVentas($_GET);
    $conn->close();
    exit;
}
$producerVista = $accion;

$vistas = [
    'tablero' => 'productor_tablero.php',
    'productos' => 'productor_prod.php',
    'nuevo_producto' => 'productor_prod_nuevo.php',
    'pedidos' => 'pedidos.php',
    'pagos' => 'pagos.php',
    'reclamos' => 'reclamos.php',
    'mensajes' => 'mensajes.php',
];
$vista = $vistas[$accion] ?? 'productor_tablero.php';
require __DIR__ . '/' . $vista;