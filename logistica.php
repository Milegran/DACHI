<?php
// BLOQUE CONEXION - PATRON DE DISEÑO: SINGLETON
class BD
{
    private static ?BD $instancia = null;
    private mysqli $conn;

    private function __construct()
    {
        require 'conexion.php';
        $this->conn = $conn;
    }

    public static function obtener()
    {
        if (self::$instancia === null) {
            self::$instancia = new BD();
        }
        return self::$instancia;
    }

    public function link()
    {
        return $this->conn;
    }
}

$conn = BD::obtener()->link();
require_once __DIR__ . '/app/Facades/SistemaDachiFacade.php';
require_once __DIR__ . '/app/Controllers/LogisticaController.php';

// BLOQUE SESION
require_once __DIR__ . '/app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

// BLOQUE LOGOUT
if (isset($_GET['logout'])) {
    SecurityBootstrap::destroy();
    header('Location: index.php');
    exit;
}

// BLOQUE VALIDAR SESION ACTIVA
if (!isset($_SESSION['usuario'])) {
    header('Location: index.php');
    exit;
}

$usuarioActual = $_SESSION['usuario'];
$rolSesion = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
$rolActual = match ($rolSesion) {
    'administrador' => 'admin',
    default => $rolSesion
};

// BLOQUE VALIDAR ROL (esta vista es solo para logistico)
if ($rolActual !== 'logistico') {
    header('Location: index.php');
    exit;
}

// BLOQUE DECORATOR - PATRON DE DISEÑO: DECORATOR
// La interfaz y los decoradores (rol y auditoria) estan en app/Controllers/LogisticaDecorators.php,
// que LogisticaController.php ya carga.

$sistema = new SistemaDachiFacade($conn);
$ctrlBase = new LogisticaController($conn, $sistema);
$ctrl = new LogisticaAuditDecorator(new LogisticaAuthDecorator($ctrlBase), $conn);

// BLOQUE ACCIONES 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    header('Content-Type: text/plain');

    // BLOQUE PERFIL
    if ($_POST['accion'] === 'guardar_perfil') {
        $perfil = Validador::perfil($_POST);
        if (!$perfil['ok']) {
            http_response_code(422);
            echo $perfil['error'];
            exit;
        }
        ['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono] = $perfil['datos'];
        $stmt = $conn->prepare("UPDATE usuarios SET nombre=?, apellido=?, telefono=? WHERE id=?");
        $stmt->bind_param('sssi', $nombre, $apellido, $telefono, $usuarioActual['id']);
        $stmt->execute();
        $stmt->close();
        $_SESSION['usuario']['nombre'] = $nombre;
        $_SESSION['usuario']['apellido'] = $apellido;
        $_SESSION['usuario']['telefono'] = $telefono;
        echo 'ok';
        exit;
    }

    $ctrl->manejarAccion($_POST, $usuarioActual);
    exit;
}

// BLOQUE AJUSTES 
$ajustes = isset($_COOKIE['dachi_ajustes']) ? json_decode($_COOKIE['dachi_ajustes'], true) : [];
$fontSize = $ajustes['fontSize'] ?? 'mediano';
$darkMode = !empty($ajustes['darkMode']);
$fontSizesPx = ['pequeno' => '14px', 'mediano' => '16px', 'grande' => '18px'];

// BLOQUE DATOS
$pedidos = $ctrl->obtenerPedidos();

// BLOQUE NOTIFICACIONES 
$pedidosPendientes = count(array_filter($pedidos, static function (array $ped): bool {
    $estado = $ped['estado_detallado'] ?? 'pendiente';
    return in_array($estado, ['pendiente', 'en_preparacion'], true);
}));
$notificationCount = $pedidosPendientes > 0 ? 1 : 0;

require __DIR__ . '/views/logistica/dashboard.php';
