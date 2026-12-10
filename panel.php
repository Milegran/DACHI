<?php
// BLOQUE CONEXION - PATRON DE DISEÑO: SINGLETON
// Envuelve el $conn de conexion.php para que exista una sola instancia por peticion.
// El Singleton se centraliza en conexion.php para que todas las entradas
// utilicen exactamente el mismo punto de acceso a la base de datos.
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/app/Facades/SistemaDachiFacade.php';
require_once __DIR__ . '/app/Controllers/PanelController.php';
require_once __DIR__ . '/app/Helpers/FotoPerfilHelper.php';

// BLOQUE SESION (bootstrap de seguridad: cookies + headers)
require_once __DIR__ . '/app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

//BLOQUE ADMIN - los administradores no deben entrar aqui
if (isset($_SESSION['usuario']) && strtolower(trim($_SESSION['usuario']['nom_rol'] ?? '')) === 'administrador') {
    header('Location: admin.php');
    exit;
}

//BLOQUE LOGOUT
if (isset($_GET['logout'])) {
    SecurityBootstrap::destroy();
    header('Location: index.php');
    exit;
}

// CONTROLADOR MVC: valida sesion/rol y entrega el contexto a la vista.
$panelContext = (new PanelController())->context($_SESSION);
if ($panelContext === null) {
    SecurityBootstrap::destroy();
    header('Location: index.php');
    exit;
}

$usuarioActual = $panelContext['usuario'];
$totalCarrito = $panelContext['totalCarrito'];
$rolActual = $panelContext['rol'];

$sistema = new SistemaDachiFacade($conn);

// Aviso: consumidores deben completar su direccion de entrega antes de comprar.
$direccionIncompleta = false;
if ($rolActual === 'consumidor' && $usuarioActual['id'] > 0) {
    $dirRespuesta = $sistema->obtenerDireccionEntrega((int) $usuarioActual['id']);
    $direccionIncompleta = empty($dirRespuesta['direccion']['provincia'] ?? '')
        || empty($dirRespuesta['direccion']['distrito'] ?? '')
        || empty($dirRespuesta['direccion']['corregimiento'] ?? '');
}

// BLOQUE ACCIONES (antes era acciones.php, ahora vive aqui mismo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    // Fase 4 - CSRF + re-verificacion de acciones sensibles.
    $bloqueoSeguridad = SecurityBootstrap::protegerPost();
    if ($bloqueoSeguridad !== null) {
        header('Content-Type: application/json');
        echo json_encode($bloqueoSeguridad);
        exit;
    }

    header('Content-Type: text/plain');
    $accion = $_POST['accion'];

    switch ($accion) {
        case 'guardar_perfil':
            $perfil = Validador::perfil($_POST);
            if (!$perfil['ok']) {
                http_response_code(422);
                echo $perfil['error'];
                break;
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
            break;

        case 'toggle_producto':
            if ($rolActual !== 'admin') {
                http_response_code(403);
                die('No autorizado');
            }
            $id = Validador::entero($_POST['id'] ?? null);
            $estado = Validador::entero($_POST['estado'] ?? null, 0, 1);
            if ($id === null || $estado === null) {
                http_response_code(422);
                die('Datos invalidos');
            }
            $stmt = $conn->prepare("UPDATE productos SET estado=? WHERE id=?");
            $stmt->bind_param('ii', $estado, $id);
            $stmt->execute();
            $stmt->close();
            echo 'ok';
            break;

        case 'eliminar_producto':
            if ($rolActual !== 'admin') {
                http_response_code(403);
                die('No autorizado');
            }
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare("DELETE FROM productos WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            echo 'ok';
            break;

        case 'eliminar_comentario':
            if ($rolActual !== 'admin') {
                http_response_code(403);
                die('No autorizado');
            }
            $id = (int) ($_POST['id'] ?? 0);
            $stmt = $conn->prepare("DELETE FROM calificacion WHERE id=?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            echo 'ok';
            break;

        case 'asignar_entrega':
            if ($rolActual !== 'logistico') {
                http_response_code(403);
                echo json_encode(["status" => "error", "message" => "No autorizado"]);
                break;
            }
            $idPedido = (int) ($_POST['id_pedido'] ?? 0);
            $idRepartidor = (int) $usuarioActual['id'];
            $respuesta = $sistema->asignarEntrega($idPedido, $idRepartidor);
            if ($respuesta['status'] !== 'success') {
                http_response_code(409);
            }
            echo json_encode($respuesta);
            break;

        case 'confirmar_entrega':
            if ($rolActual !== 'logistico') {
                http_response_code(403);
                echo json_encode(["status" => "error", "message" => "No autorizado"]);
                break;
            }
            $idPedido = (int) ($_POST['id_pedido'] ?? 0);
            $idRepartidor = (int) $usuarioActual['id'];
            $respuesta = $sistema->confirmarEntrega($idPedido, $idRepartidor);
            if ($respuesta['status'] !== 'success') {
                http_response_code(409);
            }
            echo json_encode($respuesta);
            break;

        case 'reauth':
            // Re-verificacion de contrasena para acciones sensibles.
            $passwordReauth = (string) ($_POST['contrasena'] ?? '');
            $correoReauth = trim((string) ($_SESSION['usuario']['correo'] ?? ''));
            $check = $sistema->iniciarSesion($correoReauth, $passwordReauth);
            if (($check['status'] ?? '') === 'success') {
                SecuritySession::marcarReautenticado();
                header('Content-Type: application/json');
                echo json_encode(['status' => 'success']);
            } else {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Contraseña incorrecta']);
            }
            break;

        case 'cerrar_sesion_dispositivos':
            SecuritySession::cerrarOtrasSesiones();
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success']);
            break;

        // Configuracion > Seguridad: cambio de contrasena desde la sesion.
        // Es accion sensible (security.php): exige re-verificacion reciente,
        // y ademas se comprueba la contrasena actual.
        case 'cambiar_contrasena':
            header('Content-Type: application/json');
            require_once __DIR__ . '/app/Validators/AuthValidator.php';
            $actual = (string) ($_POST['actual'] ?? '');
            $nueva = (string) ($_POST['nueva'] ?? '');
            $idUsuarioPass = (int) $usuarioActual['id'];
            $stmt = $conn->prepare("SELECT `contraseña` FROM usuarios WHERE id = ?");
            $stmt->bind_param('i', $idUsuarioPass);
            $stmt->execute();
            $hashActual = (string) ($stmt->get_result()->fetch_column() ?? '');
            $stmt->close();
            if ($hashActual === '' || !password_verify($actual, $hashActual)) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'La contraseña actual no es correcta']);
                break;
            }
            if (!(new AuthValidator())->contrasenaValida($nueva)) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'La nueva contraseña debe tener 8 caracteres o más, mayúscula, minúscula, número y un símbolo (!@#$%&*_-)']);
                break;
            }
            if (password_verify($nueva, $hashActual)) {
                http_response_code(422);
                echo json_encode(['status' => 'error', 'message' => 'La nueva contraseña debe ser distinta a la actual']);
                break;
            }
            $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET `contraseña` = ?, contrasena_cambiada_en = NOW() WHERE id = ?");
            $stmt->bind_param('si', $nuevoHash, $idUsuarioPass);
            $stmt->execute();
            $stmt->close();
            // Este dispositivo sigue conectado; los demas se cierran por seguridad.
            SecuritySession::cerrarOtrasSesiones();
            try {
                (new SecurityRepository())->eventoRegistrar($idUsuarioPass, 'contrasena_cambiada', 'Cambio desde Configuracion | ' . SecuritySession::detectarDispositivo());
                Notificador::notificarCambioContrasena((string) $usuarioActual['correo'], (string) ($_SERVER['REMOTE_ADDR'] ?? ''), SecuritySession::detectarDispositivo());
            } catch (\Throwable $e) {
                // El aviso por correo es best-effort.
            }
            echo json_encode(['status' => 'success', 'message' => 'Contraseña actualizada. Cerramos tu sesión en los demás dispositivos.']);
            break;

        // Configuracion > Seguridad: estado de la verificacion en dos pasos.
        // Si no esta activa devuelve un secreto de enrolamiento (en sesion, 15 min)
        // para mostrar el QR; activar/desactivar se hace en public/seguridad.php.
        case 'mfa_estado':
            header('Content-Type: application/json');
            header('Cache-Control: no-store');
            require_once __DIR__ . '/app/Security/MfaService.php';
            $mfaSvc = new MfaService();
            $idMfa = (int) $usuarioActual['id'];
            $mfaOn = $mfaSvc->estaHabilitado($idMfa);
            $respMfa = [
                'status' => 'success',
                'habilitado' => $mfaOn,
                'obligatorio' => MfaService::rolObligatorio($rolActual),
                'restantes' => $mfaOn ? $mfaSvc->codigosRestantes($idMfa) : 0,
            ];
            if (!$mfaOn) {
                $secretoMfa = $mfaSvc->secretoEnrolamiento();
                $respMfa['secreto'] = $secretoMfa;
                $respMfa['uri'] = Totp::uri($secretoMfa, (string) ($usuarioActual['correo'] ?? 'usuario'));
            }
            echo json_encode($respMfa);
            break;

        // Configuracion > Seguridad: dispositivos con sesion abierta.
        case 'listar_sesiones':
            header('Content-Type: application/json');
            $sesiones = [];
            try {
                $repoSes = new SecurityRepository();
                $hashActualSesion = hash('sha256', session_id());
                $filaActual = $repoSes->sesionActivaBuscar($hashActualSesion);
                $idActualSesion = $filaActual !== null ? (int) $filaActual['id'] : 0;
                foreach ($repoSes->sesionesActivasPorUsuario((int) $usuarioActual['id']) as $fila) {
                    if ((int) $fila['revocada'] === 1 || strtotime((string) $fila['expira_en']) < time()) {
                        continue;
                    }
                    $ipSes = (string) $fila['ip'];
                    // IP parcial: suficiente para reconocer la conexion sin exponerla completa.
                    $ipSes = preg_replace('/\.\d+$/', '.***', $ipSes) ?? '';
                    $sesiones[] = [
                        'dispositivo' => (string) $fila['dispositivo'],
                        'ip' => $ipSes,
                        'ultima' => (string) $fila['ultima_actividad'],
                        'actual' => (int) $fila['id'] === $idActualSesion,
                    ];
                }
            } catch (\Throwable $e) {
                $sesiones = [];
            }
            echo json_encode(['status' => 'success', 'sesiones' => array_slice($sesiones, 0, 10)]);
            break;

        default:
            http_response_code(400);
            echo 'Accion no reconocida';
    }
    exit;
}

// BLOQUE AJUSTES (APARIENCIA) - GUARDADO EN COOKIES
$ajustes = isset($_COOKIE['dachi_ajustes']) ? json_decode($_COOKIE['dachi_ajustes'], true) : [];
$fontSize = $ajustes['fontSize'] ?? 'mediano';
$darkMode = !empty($ajustes['darkMode']);
$fontSizesPx = ['pequeno' => '14px', 'mediano' => '16px', 'grande' => '18px'];
$reduceMotion = !empty($ajustes['reduceMotion']);

// BLOQUE DATOS: CUENTA Y SEGURIDAD (para Configuracion)
$cuentaInfo = ['mfa' => false, 'pass_cambiada' => null, 'registro' => null, 'google' => false];
{
    $idCuenta = (int) $usuarioActual['id'];
    $stmt = $conn->prepare("SELECT mfa_habilitado, contrasena_cambiada_en, fecha_registro, google_id FROM usuarios WHERE id = ?");
    $stmt->bind_param('i', $idCuenta);
    $stmt->execute();
    $filaCuenta = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    $cuentaInfo = [
        'mfa' => !empty($filaCuenta['mfa_habilitado']),
        'pass_cambiada' => $filaCuenta['contrasena_cambiada_en'] ?? null,
        'registro' => $filaCuenta['fecha_registro'] ?? null,
        'google' => !empty($filaCuenta['google_id']),
    ];
}

// BLOQUE DATOS: PRODUCTOS
$productos = [];
{
    // Minimizacion de datos: el consumidor solo recibe productos activos y
    // aprobados (antes se enviaba el inventario completo al navegador).
    $sqlProductos = "SELECT p.id, p.nombre, p.descripcion, p.precio, p.descuento, p.imagen_id, p.imagen,
            p.nom_productor, p.cantidad, p.unidad_vendida, p.estado, p.created_at,
            p.lugar_origen, p.fecha_cosecha, p.metodo_cultivo, p.lote, p.id_usuario AS id_productor,
            (SELECT COUNT(DISTINCT ped.id) FROM pedidos ped JOIN info_pedidos ipx ON ipx.id_pedidos = ped.id JOIN productos prx ON prx.id = ipx.id_productos
              WHERE prx.id_usuario = p.id_usuario AND ped.estado_detallado = 'entregado') AS entregas_productor,
            u.nombre_negocio AS finca_nombre, u.descripcion_negocio AS finca_descripcion, u.foto_perfil AS finca_foto,
            CONCAT_WS(', ', NULLIF(u.finca_corregimiento, ''), NULLIF(u.finca_distrito, ''), NULLIF(u.finca_provincia, '')) AS finca_ubicacion,
            COALESCE(c.nombre, 'Otros') AS categoria
        FROM productos p
        LEFT JOIN usuarios u ON u.id = p.id_usuario
        LEFT JOIN categorias c ON c.id = p.id_categoria";
    if ($rolActual === 'consumidor') {
        // Mismos filtros que el admin controla: producto visible, aprobado y
        // categoria activa (si el admin desactiva una categoria, sale de la tienda).
        $sqlProductos .= " WHERE p.estado = 1 AND p.estado_aprobacion = 'aprobado' AND (c.id IS NULL OR c.estado = 'activo')";
    }
    $resProd = $conn->query($sqlProductos . " ORDER BY p.id ASC");
    while ($p = $resProd->fetch_assoc()) {
        $stmtCal = $conn->prepare("SELECT calificacion.calificacion, calificacion.comentario, calificacion.respuesta_productor, calificacion.created_at, usuarios.nombre AS nombre_consumer
            FROM calificacion JOIN usuarios ON calificacion.id_consumer = usuarios.id WHERE calificacion.id_producto = ? AND calificacion.tipo = 'producto' ORDER BY calificacion.created_at DESC");
        $stmtCal->bind_param('i', $p['id']);
        $stmtCal->execute();
        $calRes = $stmtCal->get_result();
        $ratings = [];
        while ($c = $calRes->fetch_assoc())
            $ratings[] = $c;
        $stmtCal->close();

        $p['finca_foto'] = FotoPerfilHelper::sanear((string) ($p['finca_foto'] ?? ''));
        $p['ratings'] = $ratings;
        $p['promedio'] = count($ratings) ? round(array_sum(array_column($ratings, 'calificacion')) / count($ratings), 1) : 0;
        $productos[] = $p;
    }
}

// BLOQUE DATOS: USUARIOS
$usuarios = [];
if ($rolActual === 'admin') {
    $resUsr = $conn->query("SELECT u.id, u.nombre, u.apellido, u.correo, u.telefono, r.nom_rol
        FROM usuarios u JOIN rol r ON u.id_rol = r.id ORDER BY u.id DESC");
    while ($u = $resUsr->fetch_assoc())
        $usuarios[] = $u;
}

// BLOQUE DATOS: PEDIDOS
$ESTADOS_PEDIDO = [0 => 'pendiente', 1 => 'en camino', 2 => 'entregado'];
$pedidos = [];
$sqlPedidos = "SELECT p.id, p.fecha, p.total_compra, p.estado, p.id_consumer,
            u.nombre AS comprador_nombre, u.apellido AS comprador_apellido, u.correo AS comprador_correo,
            d.provincia AS zona,
            e.id_repartidor, ur.nombre AS repartidor_nombre
     FROM pedidos p
     JOIN usuarios u ON p.id_consumer = u.id
     LEFT JOIN direccion d ON d.id_usuario = u.id
     LEFT JOIN entregas e ON e.id_pedidos = p.id
     LEFT JOIN usuarios ur ON ur.id = e.id_repartidor";
if ($rolActual === 'consumidor') {
    $sqlPedidos .= " WHERE p.id_consumer = ?";
    $stmtPedidos = $conn->prepare($sqlPedidos . " ORDER BY p.id DESC");
    $idConsumidorSesion = (int) $usuarioActual['id'];
    $stmtPedidos->bind_param('i', $idConsumidorSesion);
    $stmtPedidos->execute();
    $resPed = $stmtPedidos->get_result();
} else {
    $resPed = $conn->query($sqlPedidos . " ORDER BY p.id DESC");
}
while ($ped = $resPed->fetch_assoc()) {
    $stmtItems = $conn->prepare("SELECT ip.cantidad, ip.precio_unitario, ip.subtotal, pr.nombre AS producto_nombre, pr.id AS producto_id
         FROM info_pedidos ip JOIN productos pr ON ip.id_productos = pr.id WHERE ip.id_pedidos = ?");
    $stmtItems->bind_param('i', $ped['id']);
    $stmtItems->execute();
    $itemsRes = $stmtItems->get_result();
    $items = [];
    while ($it = $itemsRes->fetch_assoc())
        $items[] = $it;
    $stmtItems->close();

    $ped['items'] = $items;
    $ped['estado_label'] = $ESTADOS_PEDIDO[(int) $ped['estado']] ?? 'pendiente';
    $pedidos[] = $ped;
}
if (isset($stmtPedidos)) {
    $stmtPedidos->close();
}

$pedidosPendientes = count(array_filter($pedidos, static fn(array $pedido): bool => (int) $pedido['estado'] < 2));
$productosSinStock = count(array_filter($productos, static fn(array $producto): bool => (int) $producto['estado'] === 1 && (int) $producto['cantidad'] <= 0));
$inventoryNotificationTarget = match ($rolActual) {
    'admin' => 'sec-productos',
    'productor' => 'dist-inventario',
    default => null
};
$notificationCount = $rolActual === 'consumidor'
    ? (($totalCarrito > 0 ? 1 : 0) + ($pedidosPendientes > 0 ? 1 : 0))
    : ((($inventoryNotificationTarget !== null && $productosSinStock > 0) ? 1 : 0) + ($pedidosPendientes > 0 ? 1 : 0));

// CU-35: avisos del sistema para el consumidor (pedido confirmado, rechazado, respuestas, mensajes)
$avisosConsumidor = [];
$avisosSinLeer = 0;
if (in_array($rolActual, ['consumidor', 'logistico'], true)) {
    require_once __DIR__ . '/app/Repositories/NotificacionRepository.php';
    $repoAvisos = new NotificacionRepository($conn);
    $avisosConsumidor = $repoAvisos->listarParaUsuario((int) ($usuarioActual['id'] ?? 0), 8);
    $avisosSinLeer = $repoAvisos->noLeidas((int) ($usuarioActual['id'] ?? 0));
    $notificationCount += $avisosSinLeer;
}

// BLOQUE DATOS: COMENTARIOS
$comentarios = [];
if (in_array($rolActual, ['admin', 'productor'], true)) {
    $resCom = $conn->query(
        "SELECT c.id, c.comentario, c.calificacion, u.nombre AS consumidor, pr.nombre AS producto, pr.id AS producto_id
         FROM calificacion c
         JOIN usuarios u ON c.id_consumer = u.id
         JOIN productos pr ON c.id_producto = pr.id
         ORDER BY c.id DESC"
    );
    while ($c = $resCom->fetch_assoc())
        $comentarios[] = $c;
}
?>
<!DOCTYPE html>
<html class="light<?= $darkMode ? ' dark' : '' ?><?= $reduceMotion ? ' dachi-reduce-motion' : '' ?>" lang="es" style="font-size:<?= $fontSizesPx[$fontSize] ?>">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Panel de Control</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Source+Serif+4:ital,opsz,wght@0,8..60,200..900;1,8..60,200..900&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <link href="css/dachi-brand.css" rel="stylesheet" />
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#11663C", "primary-container": "#0d4f2e", "on-primary-container": "#83b691",
                        "primary-fixed": "#b9efc7", "primary-fixed-dim": "#9ed3ac", "on-primary-fixed": "#00210e",
                        "on-primary-fixed-variant": "#0b4a2b", "secondary": "#795900", "secondary-container": "#ffc641",
                        "on-secondary-container": "#715300", "secondary-fixed": "#ffdfa0", "secondary-fixed-dim": "#f6be39",
                        "on-secondary-fixed": "#261a00", "tertiary": "#491a21", "tertiary-container": "#642f36",
                        "on-tertiary-container": "#e0979f", "tertiary-fixed": "#ffdadc", "tertiary-fixed-dim": "#ffb2b9",
                        "on-tertiary-fixed": "#370c14", "on-tertiary-fixed-variant": "#6d363d", "surface": "#f7faf5",
                        "surface-dim": "#d8dbd6", "surface-bright": "#f7faf5", "surface-container-lowest": "#ffffff",
                        "surface-container-low": "#f1f4f0", "surface-container": "#ecefea", "surface-container-high": "#e6e9e4",
                        "surface-container-highest": "#e0e3df", "on-surface": "#191c1a", "on-surface-variant": "#414942",
                        "outline": "#717971", "outline-variant": "#c1c9bf", "background": "#f7faf5", "on-background": "#191c1a",
                        "error": "#ba1a1a", "error-container": "#ffdad6", "on-error": "#ffffff", "on-error-container": "#93000a",
                        "inverse-surface": "#2d312e", "inverse-on-surface": "#eff2ed", "inverse-primary": "#9ed3ac", "surface-tint": "#1b7f4d"
                    },
                    "borderRadius": { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "full": "9999px" },
                    "spacing": { "stack-sm": "8px", "stack-md": "16px", "margin-mobile": "16px", "stack-lg": "32px", "stack-xl": "64px", "container-max": "1280px", "gutter": "24px", "base": "8px", "margin-desktop": "48px" },
                    "fontFamily": { "headline-sm": ["\"Source Serif 4\""], "label-md": ["Hanken Grotesk"], "display-lg-mobile": ["\"Source Serif 4\""], "body-lg": ["Hanken Grotesk"], "headline-md": ["\"Source Serif 4\""], "display-lg": ["\"Source Serif 4\""], "body-md": ["Hanken Grotesk"], "label-sm": ["Hanken Grotesk"] },
                    "fontSize": { "headline-sm": ["24px", { "lineHeight": "32px", "fontWeight": "600" }], "label-md": ["14px", { "lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "600" }], "display-lg-mobile": ["40px", { "lineHeight": "48px", "letterSpacing": "-0.01em", "fontWeight": "700" }], "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }], "headline-md": ["32px", { "lineHeight": "40px", "fontWeight": "600" }], "display-lg": ["56px", { "lineHeight": "64px", "letterSpacing": "-0.02em", "fontWeight": "700" }], "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }], "label-sm": ["12px", { "lineHeight": "16px", "fontWeight": "500" }] }
                }
            }
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .shadow-forest {
            box-shadow: 0px 4px 20px rgba(13, 79, 46, 0.04);
        }

        .shadow-forest-active {
            box-shadow: 0px 10px 30px rgba(13, 79, 46, 0.08);
        }

        .table-row-hover:hover {
            background-color: rgba(241, 244, 240, 0.5);
        }

        .sidebar-transition {
            transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        .glass-container {
            background: radial-gradient(circle at top left, rgba(185, 239, 199, 0.15), transparent 40%), radial-gradient(circle at bottom right, rgba(255, 223, 160, 0.15), transparent 40%);
        }

        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f7faf5;
        }

        ::-webkit-scrollbar-thumb {
            background: #c1c9bf;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #717971;
        }

        body {
            background-color: #f7faf5;
        }

        .user-menu {
            transform: translateY(-8px);
            opacity: 0;
            pointer-events: none;
            transition: all .15s ease;
        }

        .user-menu.open {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }

        .modal-overlay {
            transition: opacity .2s ease;
        }

        html.dark body {
            background-color: #10130f;
            color: #dfe5dc;
        }

        html.dark .glass-container {
            background: radial-gradient(circle at top left, rgba(185, 239, 199, 0.04), transparent 40%), radial-gradient(circle at bottom right, rgba(255, 223, 160, 0.04), transparent 40%);
        }

        html.dark .bg-surface,
        html.dark .bg-background {
            background-color: #10130f !important;
        }

        html.dark .bg-surface-container-lowest,
        html.dark .bg-white {
            background-color: #1c211b !important;
        }

        html.dark .bg-surface-container-low {
            background-color: #20261f !important;
        }

        html.dark .bg-surface-container {
            background-color: #242b23 !important;
        }

        html.dark .bg-surface-container-high {
            background-color: #2b3229 !important;
        }

        html.dark .bg-surface-container-highest,
        html.dark .bg-surface-container-highest\/80 {
            background-color: #333c30 !important;
        }

        html.dark .glass-card {
            background: rgba(28, 33, 27, 0.75) !important;
            border-color: rgba(255, 255, 255, 0.06) !important;
        }

        html.dark .shadow-forest,
        html.dark .shadow-forest-active,
        html.dark .forest-shadow,
        html.dark .forest-shadow-active {
            box-shadow: 0px 4px 20px rgba(0, 0, 0, 0.35) !important;
        }

        html.dark .text-on-surface,
        html.dark .text-on-background {
            color: #e5e9e2 !important;
        }

        html.dark .text-on-surface-variant {
            color: #9fab9a !important;
        }

        html.dark .text-primary {
            color: #8fd6a3 !important;
        }

        html.dark .text-on-primary {
            color: #02160c !important;
        }

        html.dark .text-secondary {
            color: #f6be39 !important;
        }

        html.dark .bg-primary {
            background-color: #3a7a55 !important;
        }

        html.dark .bg-primary-fixed {
            background-color: #1e3b28 !important;
        }

        html.dark .bg-primary-fixed\/20,
        html.dark .bg-primary-fixed\/30 {
            background-color: rgba(143, 214, 163, 0.12) !important;
        }

        html.dark .bg-primary-container\/10 {
            background-color: rgba(143, 214, 163, 0.08) !important;
        }

        html.dark .text-on-primary-fixed {
            color: #dfe5dc !important;
        }

        html.dark .bg-secondary-container {
            background-color: #5c4200 !important;
            color: #ffdfa0 !important;
        }

        html.dark .text-on-secondary-container {
            color: #ffdfa0 !important;
        }

        html.dark .bg-secondary-fixed,
        html.dark .bg-secondary-fixed\/30 {
            background-color: rgba(246, 190, 57, 0.18) !important;
        }

        html.dark .border-outline-variant {
            border-color: #333c30 !important;
        }

        html.dark .border-outline {
            border-color: #4a5546 !important;
        }

        html.dark .table-row-hover:hover {
            background-color: rgba(255, 255, 255, 0.04) !important;
        }

        html.dark input,
        html.dark select,
        html.dark textarea {
            background-color: #1c211b !important;
            color: #e5e9e2 !important;
            border-color: #333c30 !important;
        }

        html.dark input::placeholder,
        html.dark textarea::placeholder {
            color: #77826f !important;
        }

        html.dark .bg-primary-fixed\/10 {
            background-color: rgba(143, 214, 163, 0.06) !important;
        }

        html.dark ::-webkit-scrollbar-track {
            background: #10130f !important;
        }

        html.dark ::-webkit-scrollbar-thumb {
            background: #333c30 !important;
        }

        /* BLOQUE: CLASES CON OPACIDAD QUE FALTABAN (causaban el gris "lavado" en modo oscuro) */
        html.dark .bg-surface\/80 {
            background-color: rgba(16, 19, 15, 0.85) !important;
        }

        html.dark .bg-surface-container-highest\/40 {
            background-color: rgba(51, 60, 48, 0.5) !important;
        }

        html.dark .bg-surface-container-low\/30 {
            background-color: rgba(32, 38, 31, 0.4) !important;
        }

        html.dark .bg-surface-container\/30 {
            background-color: rgba(36, 43, 35, 0.4) !important;
        }

        html.dark .bg-secondary-container\/80 {
            background-color: rgba(92, 66, 0, 0.8) !important;
            color: #ffdfa0 !important;
        }

        html.dark .bg-primary-fixed\/40 {
            background-color: rgba(143, 214, 163, 0.16) !important;
        }

        html.dark .bg-primary-fixed\/60 {
            background-color: rgba(143, 214, 163, 0.22) !important;
        }

        html.dark .bg-primary-fixed\/80 {
            background-color: rgba(143, 214, 163, 0.28) !important;
        }

        html.dark .bg-primary\/10 {
            background-color: rgba(58, 122, 85, 0.18) !important;
        }

        html.dark .bg-error-container\/40 {
            background-color: rgba(147, 0, 10, 0.25) !important;
            color: #ffb4ab !important;
        }

        html.dark .bg-tertiary-fixed\/30 {
            background-color: rgba(255, 178, 185, 0.12) !important;
        }

        html.dark .bg-white\/10 {
            background-color: rgba(255, 255, 255, 0.06) !important;
        }

        html.dark .border-outline-variant\/30 {
            border-color: rgba(51, 60, 48, 0.5) !important;
        }

        html.dark .border-outline-variant\/50 {
            border-color: rgba(51, 60, 48, 0.7) !important;
        }

        html.dark .border-primary-container\/20 {
            border-color: rgba(13, 79, 46, 0.3) !important;
        }

        html.dark .border-white\/20 {
            border-color: rgba(255, 255, 255, 0.12) !important;
        }

        html.dark .text-on-surface-variant\/60 {
            color: rgba(159, 171, 154, 0.7) !important;
        }

        html.dark .text-primary-fixed-dim\/80 {
            color: rgba(158, 211, 172, 0.85) !important;
        }

        html.dark .text-primary-fixed\/70 {
            color: rgba(185, 239, 199, 0.75) !important;
        }

        /* BLOQUE: ESTADOS HOVER QUE FALTABAN (causaban el fondo blanco al pasar el cursor) */
        html.dark .hover\:bg-surface-container-low:hover {
            background-color: #20261f !important;
        }

        html.dark .hover\:bg-primary-fixed:hover {
            background-color: #1e3b28 !important;
        }

        html.dark .hover\:bg-primary-fixed\/20:hover {
            background-color: rgba(143, 214, 163, 0.12) !important;
        }

        html.dark .hover\:bg-primary-container:hover {
            background-color: #0d4f2e !important;
            color: #dfe5dc !important;
        }

        html.dark .hover\:bg-error-container:hover,
        html.dark .hover\:bg-error-container\/40:hover {
            background-color: rgba(147, 0, 10, 0.25) !important;
        }

        html.dark .hover\:text-primary:hover {
            color: #8fd6a3 !important;
        }
    </style>
    <link href="css/dachi-botanical.css" rel="stylesheet" />
    <?php if ($rolActual === 'consumidor'): ?>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet" />
        <link href="css/dachi-catalogo.css?v=20261212h" rel="stylesheet" />
        <link href="css/dachi-topnav.css?v=20261209g" rel="stylesheet" />
    <link href="css/dachi-ajustes.css?v=20261212e" rel="stylesheet" />
    <?php endif; ?>
    <?= Csrf::head('') ?>
    <?= FotoPerfilHelper::head((int) ($usuarioActual['id'] ?? 0), '') ?>
    <link href="css/dachi-validar.css?v=20261211a" rel="stylesheet" />
    <script src="js/dachi-validar.js?v=20261211a"></script>
</head>

<body class="<?= $rolActual === 'consumidor' ? 'dachi-topnav ' : '' ?>dachi-app bg-background text-on-background font-body-md min-h-screen glass-container">
    <!-- BLOQUE SIDEBAR OVERLAY -->
    <div class="fixed inset-0 bg-black/50 z-[60] hidden transition-opacity" id="sidebarOverlay"
        onclick="toggleSidebar()"></div>
    <!-- BLOQUE SIDEBAR -->
    <aside
        class="fixed left-0 top-0 h-full w-72 bg-surface-container-lowest border-r border-outline-variant z-[70] -translate-x-full sidebar-transition flex flex-col"
        id="sidebar">
        <div class="p-gutter flex items-center justify-between border-b border-outline-variant h-16">
            <div class="dachi-sidebar-brand">
                <img src="img/LG-recortado.png" alt="DACHI" />
                <span>Gesti&oacute;n agr&iacute;cola</span>
            </div>
            <button class="dachi-sidebar-close p-2 hover:bg-surface-container-low rounded-full" onclick="toggleSidebar()" title="Compactar men&uacute;" type="button">
                <span class="material-symbols-outlined dachi-sidebar-close-icon">left_panel_close</span>
            </button>
        </div>
        <nav class="p-4 space-y-2 flex-grow" id="sidebarNav"></nav>
        <div class="p-4 border-t border-outline-variant">
            <button
                class="w-full flex items-center gap-4 p-3 rounded-xl text-error hover:bg-error-container/40 transition-all"
                onclick="logout()">
                <span class="material-symbols-outlined">logout</span>
                <span class="font-label-md">Cerrar Sesión</span>
            </button>
        </div>
    </aside>
    <!-- BLOQUE NAVBAR -->
    <nav class="dachi-topbar bg-surface/80 backdrop-blur-md w-full top-0 sticky z-50 border-b border-outline-variant shadow-sm">
        <div class="flex items-center gap-3 px-gutter max-w-container-max mx-auto h-[72px]">
            <div class="dachi-mobile-brand flex items-center gap-stack-md flex-none">
                <button class="dachi-sidebar-toggle p-2 -ml-2 rounded-full hover:bg-surface-container-low transition-colors"
                    onclick="toggleSidebar()" title="Abrir men&uacute;" type="button">
                    <span class="material-symbols-outlined text-primary dachi-sidebar-toggle-icon">menu</span>
                </button>
                <img alt="DACHI" class="dachi-topbar-logo" src="img/LG-recortado.png" />
            </div>

            <?php if ($rolActual === 'consumidor'): ?>
                <div class="dachi-global-search has-sort relative flex-1 max-w-2xl mx-auto" role="search">
                    <span class="material-symbols-outlined" aria-hidden="true">search</span>
                    <input aria-label="Buscar productos o productores" autocomplete="off" name="buscar_catalogo" data-lpignore="true" data-1p-ignore readonly onfocus="this.removeAttribute('readonly')" id="globalProductSearch" maxlength="60"
                        oninput="filterConsumerProducts(this.value)"
                        placeholder="Buscar productos o productores..." spellcheck="false" type="search" />
                    <label class="dachi-search-sort" title="Ordenar productos">
                        <span class="material-symbols-outlined" aria-hidden="true">swap_vert</span>
                        <span class="sr-only">Ordenar productos</span>
                        <select id="shopSort">
                            <option value="relevancia">M&aacute;s relevantes</option>
                            <option value="precio-asc">Menor precio</option>
                            <option value="precio-desc">Mayor precio</option>
                            <option value="valoracion">Mejor valorados</option>
                            <option value="descuento">Mayor descuento</option>
                            <option value="nombre">Nombre (A-Z)</option>
                        </select>
                    </label>
                    <div class="dachi-search-results hidden" id="globalSearchResults"></div>
                </div>
            <?php else: ?>
                <div class="flex-1"></div>
            <?php endif; ?>

            <div class="dachi-topbar-actions flex items-center gap-1 sm:gap-2 relative flex-none">
                <?php if ($rolActual === 'consumidor'): ?>
                    <a class="dachi-cart-pill" href="public/carrito.php" aria-label="Abrir carrito">
                        <span class="material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                        <span class="dachi-cart-pill-label">Carrito</span>
                        <span class="<?= $totalCarrito > 0 ? '' : 'hidden ' ?>dachi-cart-pill-badge" id="panelCartCount"><?= $totalCarrito ?></span>
                    </a>
                <?php endif; ?>

                <div class="relative">
                    <button class="dachi-icon-button relative" id="notificationButton" onclick="toggleNotificationMenu()"
                        title="Notificaciones" type="button">
                        <span class="material-symbols-outlined">notifications</span>
                        <span class="<?= $notificationCount > 0 ? '' : 'hidden ' ?>dachi-action-badge" id="notificationCount"><?= $notificationCount ?></span>
                    </button>
                    <div class="dachi-notification-menu hidden" id="notificationMenu">
                        <div class="dachi-popover-heading">
                            <div>
                                <p>Notificaciones</p>
                                <span>Actividad reciente de tu cuenta</span>
                            </div>
                            <span class="material-symbols-outlined">notifications</span>
                        </div>
                        <div class="dachi-notification-list">
                            <?php if ($rolActual === 'consumidor' && $totalCarrito > 0): ?>
                                <a href="public/carrito.php">
                                    <span class="material-symbols-outlined">shopping_bag</span>
                                    <div><strong>Carrito pendiente</strong><small>Tienes <?= $totalCarrito ?> unidad<?= $totalCarrito === 1 ? '' : 'es' ?> por confirmar.</small></div>
                                </a>
                            <?php endif; ?>
                            <?php if ($pedidosPendientes > 0): ?>
                                <a href="<?= $rolActual === 'consumidor' ? 'public/seguimiento.php' : '#sec-dashboard' ?>">
                                    <span class="material-symbols-outlined">local_shipping</span>
                                    <div><strong>Pedidos en proceso</strong><small><?= $pedidosPendientes ?> pedido<?= $pedidosPendientes === 1 ? '' : 's' ?> requiere<?= $pedidosPendientes === 1 ? '' : 'n' ?> seguimiento.</small></div>
                                </a>
                            <?php endif; ?>
                            <?php if ($inventoryNotificationTarget !== null && $productosSinStock > 0): ?>
                                <button onclick="showSection('<?= $inventoryNotificationTarget ?>', document.querySelector('[data-target=<?= $inventoryNotificationTarget ?>]')); toggleNotificationMenu()" type="button">
                                    <span class="material-symbols-outlined">inventory</span>
                                    <div><strong>Inventario agotado</strong><small><?= $productosSinStock ?> producto<?= $productosSinStock === 1 ? '' : 's' ?> sin stock.</small></div>
                                </button>
                            <?php endif; ?>
                            <?php foreach ($avisosConsumidor as $av): ?>
                                <a href="<?= htmlspecialchars($av['destino'] ?: 'public/mensajes.php', ENT_QUOTES, 'UTF-8') ?>" style="<?= $av['leida'] ? '' : 'font-weight:700;' ?>">
                                    <span class="material-symbols-outlined">notifications_active</span>
                                    <div><strong><?= htmlspecialchars($av['titulo'], ENT_QUOTES, 'UTF-8') ?></strong><small><?= htmlspecialchars(mb_strimwidth((string) $av['mensaje'], 0, 90, '…', 'UTF-8'), ENT_QUOTES, 'UTF-8') ?></small></div>
                                </a>
                            <?php endforeach; ?>
                            <?php if ($rolActual !== 'administrador' && $rolActual !== 'admin'): ?>
                                <a href="public/mensajes.php"><span class="material-symbols-outlined">forum</span><div><strong>Mis mensajes</strong><small>Preguntas a productores y soporte.</small></div></a>
                            <?php endif; ?>
                            <?php if ($notificationCount === 0): ?>
                                <div class="dachi-notification-empty">
                                    <span class="material-symbols-outlined">task_alt</span>
                                    <p>Todo est&aacute; al d&iacute;a.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <button class="dachi-icon-button" onclick="openSettingsModal()" title="Configuraci&oacute;n" type="button">
                    <span class="material-symbols-outlined">settings</span>
                </button>
                <span class="dachi-topbar-divider hidden sm:block"></span>
                <div class="dachi-account-text hidden md:block">
                    <span class="dachi-account-name" id="panelUserName"></span>
                    <small class="dachi-account-role"><?= htmlspecialchars(ucfirst($rolActual), ENT_QUOTES, 'UTF-8') ?></small>
                </div>
                <button
                    class="dachi-account-avatar w-10 h-10 rounded-full border-2 border-primary overflow-hidden flex items-center justify-center font-bold text-primary cursor-pointer"
                    id="userAvatarBtn" onclick="toggleUserMenu()" title="Abrir perfil" type="button">
                    <span class="avatar-initial" id="panelUserAvatar">?</span>
                </button>
                <div class="user-menu absolute right-0 top-12 w-72 bg-white rounded-2xl border border-outline-variant/50 shadow-xl p-2 z-[200]"
                    id="userMenu">
                    <div class="flex items-center gap-3 p-3 border-b border-outline-variant/30 mb-2">
                        <div
                            class="w-12 h-12 rounded-full bg-primary-fixed overflow-hidden border border-outline-variant flex items-center justify-center font-bold text-primary flex-none">
                            <span class="avatar-initial" id="menuInitial">?</span>
                        </div>
                        <div class="min-w-0">
                            <p class="font-label-md text-label-md text-on-surface truncate" id="userMenuName">Usuario
                            </p>
                            <p class="text-label-sm text-on-surface-variant truncate" id="userMenuEmail"></p>
                            <span
                                class="inline-block mt-1 px-2 py-0.5 rounded-full bg-primary/10 text-primary text-[10px] font-bold uppercase tracking-wide"
                                id="menuRoleTag">ROL</span>
                        </div>
                    </div>
                    <button
                        class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-label-md font-label-md text-on-surface flex items-center gap-3"
                        onclick="logout()">
                        <span class="material-symbols-outlined text-[18px] text-on-surface-variant">swap_horiz</span>
                        Cambiar Cuenta
                    </button>
                    <button
                        class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-label-md font-label-md text-on-surface flex items-center gap-3"
                        onclick="openSettingsModal()">
                        <span class="material-symbols-outlined text-[18px] text-on-surface-variant">tune</span>
                        Configuración
                    </button>
                    <button
                        class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-label-md font-label-md text-on-surface flex items-center gap-3"
                        onclick="openProfileModal()">
                        <span class="material-symbols-outlined text-[18px] text-on-surface-variant">person</span> Editar
                        Perfil
                    </button>
                    <a class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-label-md font-label-md text-on-surface flex items-center gap-3"
                        href="public/seguridad.php" onclick="event.preventDefault(); openSettingsModal('seguridad')">
                        <span class="material-symbols-outlined text-[18px] text-on-surface-variant">shield_lock</span>
                        Seguridad y verificaci&oacute;n
                    </a>
                    <hr class="border-outline-variant/50 my-1" />
                    <button
                        class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-label-md font-label-md text-error flex items-center gap-3"
                        onclick="logout()">
                        <span class="material-symbols-outlined text-[18px]">logout</span> Cerrar Sesión
                    </button>
                </div>
            </div>
        </div>
        <?php if ($rolActual === 'consumidor'): ?>
            <?php $baseMenu = ''; $paginaActiva = 'inicio'; $totalCarritoMenu = $totalCarrito; require __DIR__ . '/public/partials/menu_superior.php'; ?>
        <?php endif; ?>
    </nav>
    <main class="max-w-container-max mx-auto px-margin-mobile md:px-margin-desktop py-stack-lg relative z-10">
        <div class="<?= $rolActual === 'consumidor' ? 'hidden ' : '' ?>flex flex-col md:flex-row md:justify-between md:items-end mb-stack-lg gap-4">
            <div>
                <h1 class="font-display-lg text-headline-md text-primary" id="panelTitle">Panel de Control</h1>
                <p class="text-on-surface-variant font-body-md mt-1" id="roleSubtitle"></p>
            </div>
        </div>

        <!-- BLOQUE ADMIN: DASHBOARD -->
        <section class="space-y-stack-xl hidden" id="sec-dashboard">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter">
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary-fixed/30 flex items-center justify-center text-primary mb-6">
                        <span class="material-symbols-outlined font-bold">inventory_2</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Productos</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiProducts">0</h2>
                </div>
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-secondary-fixed/30 flex items-center justify-center text-secondary mb-6">
                        <span class="material-symbols-outlined font-bold">group</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Usuarios</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiUsers">0</h2>
                </div>
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-tertiary-fixed/30 flex items-center justify-center text-tertiary mb-6">
                        <span class="material-symbols-outlined font-bold">local_shipping</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Pedidos Totales
                    </p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiOrders">0</h2>
                </div>
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary-container/10 flex items-center justify-center border border-primary-container/20 text-primary mb-6">
                        <span class="material-symbols-outlined font-bold">payments</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Ingresos</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiRevenue">$0.00</h2>
                </div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-gutter">
                <div class="lg:col-span-2 glass-card rounded-[32px] shadow-forest overflow-hidden flex flex-col">
                    <div class="px-gutter py-6 flex justify-between items-center">
                        <h3 class="font-headline-sm text-primary text-[22px]">Pedidos Recientes</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-surface-container-low/30 backdrop-blur-sm">
                                <tr>
                                    <th
                                        class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                        Pedido</th>
                                    <th
                                        class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                        Cliente</th>
                                    <th
                                        class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                        Estado</th>
                                    <th
                                        class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                        Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/30" id="recentOrdersBody"></tbody>
                        </table>
                    </div>
                </div>
                <div
                    class="dachi-reputation-card bg-primary-container text-on-primary-container p-gutter rounded-[32px] flex flex-col shadow-xl border border-primary relative overflow-hidden">
                    <div class="absolute top-0 right-0 p-8 opacity-10"><span
                            class="material-symbols-outlined text-[120px]">monitoring</span></div>
                    <div class="relative z-10">
                        <h3 class="font-headline-sm text-white text-[22px] mb-1">Calidad y Reputación</h3>
                        <p class="font-body-md text-primary-fixed-dim/80 text-[14px]">Basado en calificaciones de
                            consumidores</p>
                    </div>
                    <div class="mt-8 space-y-6 relative z-10">
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-label-sm font-bold text-white">Calificación promedio</span>
                                <span class="font-bold text-primary-fixed" id="avgRatingValue">0.0</span>
                            </div>
                            <div class="w-full h-2.5 bg-black/30 rounded-full overflow-hidden">
                                <div class="h-full bg-primary-fixed transition-all duration-700" id="avgRatingBar"
                                    style="width:0%"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 bg-white/10 p-4 rounded-2xl border border-white/20">
                            <div
                                class="w-10 h-10 rounded-full bg-secondary-fixed/20 flex items-center justify-center text-secondary-fixed">
                                <span class="material-symbols-outlined">forum</span></div>
                            <div class="text-[13px]">
                                <p class="font-bold text-white" id="commentCountText">0 comentarios</p>
                                <p class="text-primary-fixed/70">Registrados en el catálogo</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- BLOQUE ADMIN: USUARIOS -->
        <section class="space-y-stack-lg hidden" id="sec-usuarios">
            <div class="glass-card rounded-[32px] shadow-forest overflow-hidden">
                <div class="px-gutter py-6">
                    <h3 class="font-headline-sm text-primary text-[22px]">Usuarios Registrados</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low/30">
                            <tr>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Nombre</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Correo</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Rol</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Teléfono</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30" id="usersBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- BLOQUE ADMIN: PRODUCTOS -->
        <section class="space-y-stack-lg hidden" id="sec-productos">
            <div class="glass-card rounded-[32px] shadow-forest overflow-hidden">
                <div class="px-gutter py-6">
                    <h3 class="font-headline-sm text-primary text-[22px]">Moderación de Productos</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low/30">
                            <tr>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Producto</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Productor</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Precio</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Calificación</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Estado</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md text-center">
                                    Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30" id="productsAdminBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- BLOQUE ADMIN: COMENTARIOS -->
        <section class="space-y-stack-lg hidden" id="sec-comentarios">
            <div class="glass-card rounded-[32px] shadow-forest p-gutter">
                <h3 class="font-headline-sm text-primary text-[22px] mb-6">Comentarios de Consumidores</h3>
                <div class="space-y-4" id="commentsAdminList"></div>
            </div>
        </section>

        <!-- BLOQUE ADMIN: LOGISTICA -->
        <section class="space-y-stack-lg hidden" id="sec-logistica-admin">
            <div class="glass-card rounded-[32px] shadow-forest p-gutter">
                <h3 class="font-headline-sm text-primary text-[22px] mb-6">Monitoreo de Entregas</h3>
                <div class="space-y-4" id="logisticaAdminList"></div>
            </div>
        </section>

        <!-- BLOQUE REPARTIDOR: DISPONIBLES -->
        <section class="space-y-stack-lg hidden" id="sec-disponibles">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-headline-sm text-primary flex items-center gap-3">
                    <span
                        class="material-symbols-outlined text-primary bg-primary-fixed/20 p-2 rounded-xl">explore</span>
                    Entregas Disponibles
                </h3>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter" id="availableDeliveriesList"></div>
            <p class="hidden text-center py-16 text-on-surface-variant" id="noAvailable">No hay entregas disponibles por
                el momento.</p>
        </section>

        <!-- BLOQUE REPARTIDOR: ACTIVA -->
        <section class="space-y-stack-lg hidden" id="sec-activa">
            <h3 class="font-headline-sm text-primary flex items-center gap-3 mb-4">
                <span class="material-symbols-outlined text-primary bg-primary-fixed/20 p-2 rounded-xl">package_2</span>
                Mi Entrega Activa
            </h3>
            <div id="activeDeliveryContainer"></div>
        </section>

        <!-- BLOQUE REPARTIDOR: HISTORIAL -->
        <section class="space-y-stack-lg hidden" id="sec-historial">
            <h3 class="font-headline-sm text-primary flex items-center gap-3 mb-4">
                <span class="material-symbols-outlined text-primary bg-primary-fixed/20 p-2 rounded-xl">history</span>
                Historial de Entregas
            </h3>
            <div class="space-y-4" id="historyList"></div>
        </section>

        <!-- BLOQUE DISTRIBUIDOR: DASHBOARD -->
        <section class="space-y-stack-xl hidden" id="dist-dashboard">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-gutter">
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary-fixed/30 flex items-center justify-center text-primary mb-6">
                        <span class="material-symbols-outlined font-bold">inventory_2</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Productos
                        Disponibles</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiInventario">0</h2>
                </div>
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-secondary-fixed/30 flex items-center justify-center text-secondary mb-6">
                        <span class="material-symbols-outlined font-bold">agriculture</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Productores
                        Asociados</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiProductores">0</h2>
                </div>
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-tertiary-fixed/30 flex items-center justify-center text-tertiary mb-6">
                        <span class="material-symbols-outlined font-bold">local_shipping</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Pedidos en
                        Proceso</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiPedidosProceso">0</h2>
                </div>
                <div class="glass-card p-6 rounded-[24px] shadow-forest">
                    <div
                        class="w-12 h-12 rounded-2xl bg-primary-container/10 flex items-center justify-center border border-primary-container/20 text-primary mb-6">
                        <span class="material-symbols-outlined font-bold">payments</span></div>
                    <p class="text-label-sm uppercase tracking-widest text-on-surface-variant font-bold">Valor de
                        Inventario</p>
                    <h2 class="text-headline-md font-bold text-primary" id="kpiValorInventario">$0.00</h2>
                </div>
            </div>
            <div class="glass-card rounded-[32px] shadow-forest overflow-hidden">
                <div class="px-gutter py-6">
                    <h3 class="font-headline-sm text-primary text-[22px]">Pedidos Recientes en Proceso</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low/30 backdrop-blur-sm">
                            <tr>
                                <th
                                    class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                    Pedido</th>
                                <th
                                    class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                    Zona</th>
                                <th
                                    class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                    Cliente</th>
                                <th
                                    class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                    Estado</th>
                                <th
                                    class="px-gutter py-4 font-label-md text-on-surface-variant uppercase tracking-wider text-[11px]">
                                    Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30" id="distribuidorOrdersBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- BLOQUE DISTRIBUIDOR: INVENTARIO -->
        <section class="space-y-stack-lg hidden" id="dist-inventario">
            <div class="glass-card rounded-[32px] shadow-forest overflow-hidden">
                <div class="px-gutter py-6">
                    <h3 class="font-headline-sm text-primary text-[22px]">Inventario Disponible por Productor</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low/30">
                            <tr>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Producto</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Productor</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Cantidad</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Precio</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Valor Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30" id="inventarioBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- BLOQUE DISTRIBUIDOR: PRODUCTORES -->
        <section class="space-y-stack-lg hidden" id="dist-productores">
            <div class="glass-card rounded-[32px] shadow-forest overflow-hidden">
                <div class="px-gutter py-6">
                    <h3 class="font-headline-sm text-primary text-[22px]">Productores Asociados</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead class="bg-surface-container-low/30">
                            <tr>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Productor</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Productos Activos</th>
                                <th
                                    class="px-gutter py-4 text-[11px] uppercase tracking-wider text-on-surface-variant font-label-md">
                                    Unidades Disponibles</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-outline-variant/30" id="productoresBody"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- BLOQUE DISTRIBUIDOR: PEDIDOS -->
        <section class="space-y-stack-lg hidden" id="dist-pedidos">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-headline-sm text-primary flex items-center gap-3">
                    <span
                        class="material-symbols-outlined text-primary bg-primary-fixed/20 p-2 rounded-xl">local_shipping</span>
                    Pedidos en Movimiento
                </h3>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter" id="pedidosDistribuidorList"></div>
            <p class="hidden text-center py-16 text-on-surface-variant" id="noPedidosDistribuidor">No hay pedidos en
                proceso por el momento.</p>
        </section>

        <!-- BLOQUE CONSUMIDOR: INICIO -->
        <section class="dachi-shop space-y-stack-lg hidden" id="consumer-dashboard">
            <!-- HERO (diseno Stitch: bienvenida dentro del banner verde) -->
            <header class="shop-hero" aria-labelledby="shopHeroTitle">
                <div class="shop-hero-content">
                    <p class="shop-hero-eyebrow"><span class="material-symbols-outlined" aria-hidden="true">eco</span>DACHI &middot; Del campo a tu mesa</p>
                    <h1 class="shop-hero-title" id="shopHeroTitle">&iexcl;Bienvenido de vuelta!</h1>
                    <p class="shop-hero-sub">Tus productos favoritos est&aacute;n en temporada. Descubre lo fresco del campo paname&ntilde;o hoy.</p>
                    <div class="shop-hero-actions">
                        <a class="shop-hero-btn" href="#productos">
                            <span class="material-symbols-outlined" aria-hidden="true">storefront</span>
                            Explorar cat&aacute;logo
                        </a>
                        <a class="shop-hero-btn is-ghost" href="public/seguimiento.php">
                            <span class="material-symbols-outlined" aria-hidden="true">package_2</span>
                            Ver mis pedidos
                        </a>
                    </div>
                    <?php if ($direccionIncompleta): ?>
                        <a class="shop-hero-notice" href="public/seguimiento.php">
                            <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                            <span><strong>Completa tu direcci&oacute;n de entrega</strong> para poder confirmar tus pedidos</span>
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                        </a>
                    <?php endif; ?>
                </div>
                <aside class="shop-hero-card" aria-label="Por qu&eacute; comprar en DACHI">
                    <div class="shop-hero-stat">
                        <strong id="shopHeroProducts">&mdash;</strong>
                        <span>productos frescos</span>
                    </div>
                    <div class="shop-hero-stat">
                        <strong id="shopHeroProducers">&mdash;</strong>
                        <span>productores locales</span>
                    </div>
                    <ul class="shop-hero-values" aria-label="Valores DACHI">
                        <li><span class="material-symbols-outlined" aria-hidden="true">verified</span>Calidad verificada</li>
                        <li><span class="material-symbols-outlined" aria-hidden="true">handshake</span>Precio justo al productor</li>
                        <li><span class="material-symbols-outlined" aria-hidden="true">local_shipping</span>Entrega coordinada</li>
                    </ul>
                </aside>
            </header>


            <div class="consumer-offers-section shop-deals" aria-labelledby="consumerOffersTitle" id="ofertas" role="region">
                <div class="shop-deals-head">
                    <div>
                        <p class="shop-deals-eyebrow"><span class="material-symbols-outlined" aria-hidden="true">local_fire_department</span>Ofertas de temporada</p>
                        <h2 class="shop-section-title" id="consumerOffersTitle">Ofertas para ti</h2>
                        <p class="shop-section-sub">Precios especiales de productores locales, por tiempo limitado.</p>
                    </div>
                    <div class="shop-deals-tools">
                        <span class="shop-deals-max" id="consumerOffersMax"></span>
                        <div class="shop-deals-arrows">
                            <button aria-label="Ofertas anteriores" id="consumerOffersPrev" onclick="changeConsumerOffer(-1)" type="button"><span class="material-symbols-outlined" aria-hidden="true">chevron_left</span></button>
                            <button aria-label="M&aacute;s ofertas" id="consumerOffersNext" onclick="changeConsumerOffer(1)" type="button"><span class="material-symbols-outlined" aria-hidden="true">chevron_right</span></button>
                        </div>
                    </div>
                </div>
                <div aria-label="Lista de ofertas" class="shop-deals-rail" id="consumerOffersTrack" tabindex="0"></div>
            </div>
            <div class="shop-catalog" id="productos" aria-labelledby="shopTitle" role="region">
                <header class="shop-head">
                    <div>
                        <p class="shop-eyebrow">Mercado local &middot; Cosecha de temporada</p>
                        <h2 class="shop-title" id="shopTitle">Productos disponibles</h2>
                        <p class="shop-sub">Compra directo a productores paname&ntilde;os verificados. Frescura de finca, precio justo.</p>
                    </div>
                    <ul class="shop-trust" aria-label="Garant&iacute;as DACHI">
                        <li><span class="material-symbols-outlined">verified_user</span><span><strong>Productores verificados</strong><small>Origen trazable</small></span></li>
                        <li><span class="material-symbols-outlined">local_shipping</span><span><strong>Entrega coordinada</strong><small>Del campo a tu mesa</small></span></li>
                        <li><span class="material-symbols-outlined">lock</span><span><strong>Compra protegida</strong><small>Conexi&oacute;n cifrada</small></span></li>
                    </ul>
                </header>

                <div class="shop-chips" id="shopCategories" aria-label="Filtrar por categor&iacute;a" role="group"></div>

                <div class="shop-meta">
                    <p id="consumerProductRange" aria-live="polite"></p>
                    <button class="shop-reset" id="shopReset" type="button" hidden>
                        <span class="material-symbols-outlined">filter_alt_off</span> Quitar filtros
                    </button>
                </div>

                <div class="shop-grid" id="consumerProductRail"></div>
                <div class="shop-empty hidden" id="consumerProductEmpty">
                    <span class="material-symbols-outlined">nutrition</span>
                    <h3 id="consumerProductEmptyTitle">No encontramos productos</h3>
                    <p id="consumerProductEmptyText">Prueba con otro nombre u otra categor&iacute;a.</p>
                    <button class="shop-btn-secondary" onclick="resetShopFilters()" type="button">Ver todo el cat&aacute;logo</button>
                </div>
                <nav aria-label="Paginaci&oacute;n del cat&aacute;logo" class="shop-pagination" id="consumerProductPagination">
                    <div id="consumerProductPages"></div>
                </nav>
            </div>
            <div class="shop-toast" id="shopToast" role="status" aria-live="polite" hidden>
                <span class="material-symbols-outlined" id="shopToastIcon">check_circle</span>
                <p id="shopToastText"></p>
                <a class="shop-toast-link" href="public/carrito.php" id="shopToastLink">Ver carrito</a>
            </div>

            <div class="consumer-home-grid">
                <a class="consumer-orders-card" href="public/seguimiento.php">
                    <span class="material-symbols-outlined">package_2</span>
                    <div>
                        <p class="consumer-eyebrow">Pedidos</p>
                        <h3>Seguimiento e historial</h3>
                        <p><?= $pedidosPendientes > 0 ? $pedidosPendientes . ' pedido' . ($pedidosPendientes === 1 ? '' : 's') . ' en proceso.' : 'No tienes pedidos pendientes.' ?></p>
                    </div>
                    <span class="material-symbols-outlined">arrow_forward</span>
                </a>
            </div>
        </section>

    </main>
    <footer class="bg-surface-container-highest/40 backdrop-blur-md w-full mt-stack-xl border-t border-outline-variant">
        <div
            class="flex flex-col md:flex-row justify-between items-center px-margin-desktop py-stack-lg w-full max-w-container-max mx-auto">
            <div class="mb-stack-md md:mb-0">
                <span class="dachi-wordmark text-outline text-[14px]">DACHI</span>
                <p class="text-on-surface-variant font-body-md text-[13px]">© 2026 DACHI. Cultivando confianza.</p>
            </div>
        </div>
    </footer>

    <!-- BLOQUE DETALLE DE PRODUCTO DEL CONSUMIDOR -->
    <div class="consumer-product-drawer hidden" id="consumerProductDrawer" onclick="if (event.target === this) closeConsumerProduct()">
        <aside aria-labelledby="consumerDrawerName" aria-modal="true" role="dialog">
            <div class="consumer-drawer-topbar">
                <div>
                    <p class="consumer-eyebrow">Detalle del producto</p>
                    <span>Informaci&oacute;n, procedencia y rese&ntilde;as</span>
                </div>
                <button onclick="closeConsumerProduct()" title="Cerrar detalle" type="button"><span class="material-symbols-outlined">close</span></button>
            </div>
            <div class="consumer-drawer-content">
                <div class="consumer-drawer-hero">
                    <div class="consumer-drawer-gallery">
                        <div class="consumer-drawer-main-image">
                            <button onclick="changeConsumerGallery(-1)" title="Imagen anterior" type="button"><span class="material-symbols-outlined">chevron_left</span></button>
                            <img alt="" id="consumerDrawerImage" src="" />
                            <button onclick="changeConsumerGallery(1)" title="Siguiente imagen" type="button"><span class="material-symbols-outlined">chevron_right</span></button>
                        </div>
                        <div class="consumer-drawer-thumbnails" id="consumerDrawerThumbnails"></div>
                    </div>
                    <div class="consumer-drawer-summary">
                        <div class="consumer-drawer-badges">
                            <span id="consumerDrawerStock"></span>
                            <span><span class="material-symbols-outlined">star</span><b id="consumerDrawerRating">0.0</b><small id="consumerDrawerRatingCount"></small></span>
                        </div>
                        <h2 id="consumerDrawerName"></h2>
                        <p class="consumer-drawer-origin"><span class="material-symbols-outlined">location_on</span><span id="consumerDrawerOrigin"></span></p>
                        <strong class="consumer-drawer-price" id="consumerDrawerPrice"></strong>
                        <div class="consumer-drawer-producer">
                            <div class="consumer-drawer-producer-heading">
                                <span class="material-symbols-outlined">agriculture</span>
                                <div>
                                    <small>PRODUCTOR</small>
                                    <strong id="consumerDrawerProducerName"></strong>
                                </div>
                                <span class="consumer-drawer-producer-rating"><span class="material-symbols-outlined">star</span><b id="consumerDrawerProducerRating">0.0</b><small id="consumerDrawerProducerRatingCount"></small></span>
                            </div>
                            <div id="consumerProducerCert" class="consumer-cert"></div>
                            <p id="consumerDrawerProducerInfo"></p>
                            <button class="consumer-drawer-producer-link" onclick="document.getElementById('consumerProducerReviews')?.scrollIntoView({ behavior: 'smooth', block: 'start' })" type="button">Ver perfil y reseñas <span class="material-symbols-outlined">arrow_forward</span></button>
                            <?php if ($rolActual === 'consumidor'): ?>
                            <div class="consumer-contact" style="margin-top:12px;display:grid;gap:8px;">
                                <button class="consumer-drawer-producer-link" id="btnContactarProductor" type="button" aria-expanded="false" onclick="document.getElementById('formContactarProductor').classList.toggle('hidden'); this.setAttribute('aria-expanded', !document.getElementById('formContactarProductor').classList.contains('hidden'))"><span class="material-symbols-outlined">mail</span> Escribir al productor</button>
                                <form class="hidden" id="formContactarProductor" novalidate>
                                    <label for="contactoCuerpo" style="font-weight:700;">Tu pregunta</label>
                                    <textarea id="contactoCuerpo" rows="3" maxlength="1000" placeholder="Ej. ¿Tienen disponible para el viernes?" style="width:100%;padding:10px 12px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;font-size:16px;"></textarea>
                                    <button type="submit" style="justify-self:start;padding:9px 16px;border:0;border-radius:12px;background:#11663C;color:#fff;font-weight:700;">Enviar pregunta</button>
                                    <p class="hidden" id="contactoOk" role="status" style="color:#11663C;font-weight:700;"></p>
                                </form>
                                <button class="consumer-drawer-producer-link" type="button" aria-expanded="false" onclick="document.getElementById('formReportar').classList.toggle('hidden'); this.setAttribute('aria-expanded', !document.getElementById('formReportar').classList.contains('hidden'))" style="opacity:.85;"><span class="material-symbols-outlined">flag</span> Reportar este producto</button>
                                <form class="hidden consumer-report-form" id="formReportar" novalidate>
                                    <label for="reporteTipo" style="font-weight:700;">¿Qué problema tiene?</label>
                                    <select id="reporteTipo" style="width:100%;padding:10px 12px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;">
                                        <option>Información falsa</option><option>Foto incorrecta</option><option>Precio engañoso</option><option>Producto no es orgánico o de la finca</option><option>Otro</option>
                                    </select>
                                    <label for="reporteDetalle" style="font-weight:700;">Cuéntanos más</label>
                                    <textarea id="reporteDetalle" rows="3" maxlength="500" placeholder="Describe qué viste mal en este producto" style="width:100%;padding:10px 12px;border:1.5px solid #c9d1cb;border-radius:12px;font:inherit;"></textarea>
                                    <button type="submit" style="justify-self:start;padding:9px 16px;border:0;border-radius:12px;background:#11663C;color:#fff;font-weight:700;">Enviar reporte</button>
                                    <p class="hidden" id="reporteOk" role="status" style="color:#11663C;font-weight:700;"></p>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="consumer-drawer-info-grid">
                    <div class="consumer-drawer-section">
                        <h3><span class="material-symbols-outlined">description</span> Sobre este producto</h3>
                        <p class="consumer-desc-text" id="consumerDrawerDescription"></p>
                        <ul class="consumer-desc-facts" id="consumerDrawerFacts"></ul>
                    </div>
                    <div class="consumer-drawer-section consumer-cultivation-section">
                        <h3><span class="material-symbols-outlined">eco</span> Cultivo y procedencia</h3>
                        <dl class="consumer-cultivation-list">
                            <div><dt>Lugar exacto</dt><dd id="consumerDrawerCultivationPlace"></dd></div>
                            <div><dt>Condiciones</dt><dd id="consumerDrawerCultivationConditions"></dd></div>
                            <div><dt>Proceso</dt><dd id="consumerDrawerCultivationProcess"></dd></div>
                        </dl>
                    </div>
                </div>
                <div class="consumer-drawer-section" id="consumerFarm">
                    <h3><span class="material-symbols-outlined">agriculture</span> Conoce la finca</h3>
                    <div class="consumer-farm-head">
                        <div class="consumer-farm-photo" id="consumerFarmPhoto"></div>
                        <div>
                            <strong id="consumerFarmName"></strong>
                            <small id="consumerFarmPlace"></small>
                            <p id="consumerFarmDesc"></p>
                        </div>
                    </div>
                    <h4 class="consumer-farm-more-title">M&aacute;s de esta finca</h4>
                    <div class="consumer-farm-more" id="consumerFarmMore"></div>
                </div>
                <div class="consumer-drawer-section">
                    <div class="consumer-review-heading">
                        <h3>Rese&ntilde;as del producto</h3>
                        <span id="consumerDrawerReviewTotal"></span>
                    </div>
                    <div class="consumer-rating-summary" id="consumerRatingSummary"></div>
                    <div class="consumer-review-list" id="consumerDrawerReviews"></div>
                </div>
                <div class="consumer-drawer-section" id="consumerProducerReviews">
                    <div class="consumer-review-heading">
                        <h3>Rese&ntilde;as del productor</h3>
                        <span id="consumerProducerReviewTotal"></span>
                    </div>
                    <div class="consumer-review-list" id="consumerDrawerProducerReviews"></div>
                </div>
            </div>
            <div class="consumer-drawer-footer">
                <div><span>Precio por unidad</span><strong id="consumerDrawerFooterPrice"></strong></div>
                <button id="consumerDrawerAdd" type="button"><span class="material-symbols-outlined">add_shopping_cart</span><span>A&ntilde;adir al carrito</span></button>
            </div>
        </aside>
    </div>

    <!-- BLOQUE MODAL PERFIL -->
    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay"
        id="profileModal">
        <div class="bg-white rounded-[24px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-primary">Editar Perfil</h3>
                    <span
                        class="inline-block mt-1 px-2 py-0.5 rounded-full bg-primary/10 text-primary text-[10px] font-bold uppercase tracking-wide"
                        id="profileRoleTag">ROL</span>
                </div>
                <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeProfileModal()"><span
                        class="material-symbols-outlined">close</span></button>
            </div>
            <form class="space-y-stack-md" id="profileForm">
                <?php $fotoInicial = $usuarioActual['nombre'] ?? '?'; require __DIR__ . '/public/partials/foto_perfil_campo.php'; ?>
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Nombre</label>
                    <input
                        class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white"
                        id="profileNombre" required type="text" />
                </div>
                <div>
                    <label class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Apellido</label>
                    <input
                        class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white"
                        id="profileApellido" type="text" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-stack-md">
                    <div>
                        <label
                            class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Correo</label>
                        <input
                            class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-low text-on-surface-variant outline-none"
                            disabled id="profileCorreo" type="email" />
                    </div>
                    <div>
                        <label
                            class="block font-label-sm text-label-sm text-on-surface-variant mb-1 ml-1">Teléfono</label>
                        <input
                            class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white"
                            id="profileTelefono" placeholder="+507 6000-0000" type="tel" />
                    </div>
                </div>
                <button
                    class="w-full bg-primary text-on-primary py-4 rounded-xl font-label-md text-label-md hover:bg-primary-container transition-all active:scale-[0.98] mt-2"
                    type="submit">GUARDAR CAMBIOS</button>
            </form>
        </div>
    </div>

    <!-- BLOQUE MODAL CONFIGURACION -->
    <?php require __DIR__ . '/public/partials/ajustes_modal.php'; ?>

    <!-- BLOQUE LOGICA JS -->
    <script>
        const SESSION = <?= json_encode([
            'id' => $usuarioActual['id'],
            'nombre' => $usuarioActual['nombre'],
            'apellido' => $usuarioActual['apellido'],
            'correo' => $usuarioActual['correo'],
            'telefono' => $usuarioActual['telefono'],
            'rol' => $rolActual
        ]) ?>;
        const DB_PRODUCTOS = <?= json_encode($productos) ?>;
        const DB_USUARIOS = <?= json_encode($usuarios) ?>;
        const DB_PEDIDOS = <?= json_encode($pedidos) ?>;
        const DB_COMENTARIOS = <?= json_encode($comentarios) ?>;
        const AJUSTES_ACTUALES = <?= json_encode(['fontSize' => $fontSize, 'darkMode' => $darkMode, 'sortDefault' => (string) ($ajustes['sortDefault'] ?? 'relevancia')]) ?>;
        const INITIAL_PRODUCT_SEARCH = <?= json_encode(trim($_GET['buscar'] ?? '')) ?>;
        const ROLE_LABELS = {
            admin: 'PERFIL DE ADMIN',
            logistico: 'PERFIL LOGISTICO',
            productor: 'PERFIL DE PRODUCTOR',
            consumidor: 'PERFIL DE CONSUMIDOR'
        };

        const CONSUMER_PRODUCER_PROFILES = {
            'finca el roble': {
                rating: 4.8,
                reviewCount: 24,
                location: 'Boquete, Chiriqui',
                info: 'Finca familiar enfocada en cultivos frescos y cafe de altura, con cosecha responsable y trazabilidad local.',
                reviews: [
                    { name: 'Maria G.', rating: 5, text: 'Productos frescos y muy bien seleccionados.' },
                    { name: 'Carlos R.', rating: 4.5, text: 'La calidad se mantiene en cada compra.' }
                ]
            },
            'huerto santa maria': {
                rating: 4.7,
                reviewCount: 18,
                location: 'La Chorrera, Panama Oeste',
                info: 'Huerto de produccion de hojas verdes con practicas de bajo impacto y cosecha por pedido.',
                reviews: [
                    { name: 'Ana P.', rating: 5, text: 'Las hojas llegan crujientes y limpias.' },
                    { name: 'Luis M.', rating: 4.5, text: 'Buen producto y entrega consistente.' }
                ]
            },
            'apiario valle verde': {
                rating: 4.9,
                reviewCount: 31,
                location: 'El Valle de Anton, Cocle',
                info: 'Apiario artesanal rodeado de floracion nativa y manejo cuidadoso de las colmenas.',
                reviews: [
                    { name: 'Sofia T.', rating: 5, text: 'Miel con aroma natural y excelente textura.' },
                    { name: 'Jorge A.', rating: 5, text: 'Se nota el cuidado del productor.' }
                ]
            },
            'finca los robles': {
                rating: 4.6,
                reviewCount: 16,
                location: 'Tierras Altas, Chiriqui',
                info: 'Productor de frutas de temporada que trabaja con seleccion manual y rotacion de cultivos.',
                reviews: [
                    { name: 'Elena C.', rating: 4.5, text: 'Frutas dulces y de buena madurez.' },
                    { name: 'Ramon D.', rating: 4.5, text: 'Muy buena presentacion del producto.' }
                ]
            },
            'cafe boquete dorado': {
                rating: 4.9,
                reviewCount: 27,
                location: 'Los Naranjos, Boquete',
                info: 'Cafe de especialidad producido en altura, con procesos de seleccion y tostado por lotes.',
                reviews: [
                    { name: 'Diego S.', rating: 5, text: 'Aroma floral y tostado muy equilibrado.' },
                    { name: 'Paola V.', rating: 4.5, text: 'Excelente cafe para preparar en casa.' }
                ]
            },
            'cacao darien organico': {
                rating: 4.8,
                reviewCount: 21,
                location: 'Meteti, Darien',
                info: 'Organizacion de productores de cacao con manejo organico y transformacion artesanal.',
                reviews: [
                    { name: 'Natalia B.', rating: 5, text: 'Sabor intenso y origen muy bien explicado.' },
                    { name: 'Omar L.', rating: 4.5, text: 'Producto artesanal de gran calidad.' }
                ]
            },
            'hacienda el valle': {
                rating: 4.5,
                reviewCount: 14,
                location: 'Penonome, Cocle',
                info: 'Hacienda de frutas tropicales con maduracion natural y manejo de cosecha por temporada.',
                reviews: [
                    { name: 'Gloria F.', rating: 4.5, text: 'Muy buen sabor y maduracion natural.' },
                    { name: 'Ivan N.', rating: 4.5, text: 'Compra sencilla y producto confiable.' }
                ]
            },
            'finca cerro azul': {
                rating: 4.7,
                reviewCount: 19,
                location: 'Cerro Azul, Panama',
                info: 'Finca de clima fresco dedicada a variedades de aguacate y tomate de seleccion local.',
                reviews: [
                    { name: 'Teresa J.', rating: 5, text: 'Aguacates cremosos y bien empacados.' },
                    { name: 'Marco E.', rating: 4.5, text: 'El producto corresponde con la descripcion.' }
                ]
            }
        };

        const CONSUMER_CULTIVATION_BY_PRODUCER = {
            'finca el roble': { place: 'El Bajo Mono, Boquete, Chiriqui', conditions: 'Clima templado de montana, suelo volcanico y riego controlado.', process: 'Cosecha manual y seleccion por madurez.' },
            'huerto santa maria': { place: 'Santa Rita, La Chorrera, Panama Oeste', conditions: 'Sombra parcial, humedad constante y suelo enriquecido con compost.', process: 'Corte por pedido y lavado el mismo dia.' },
            'apiario valle verde': { place: 'El Macano, El Valle de Anton, Cocle', conditions: 'Colmenas ubicadas cerca de floracion nativa y sin fumigacion cercana.', process: 'Extraccion en frio, filtrado y envasado artesanal.' },
            'finca los robles': { place: 'Volcan, Tierras Altas, Chiriqui', conditions: 'Altitud media, dias soleados y noches frescas.', process: 'Cosecha manual y clasificacion por tamano.' },
            'cafe boquete dorado': { place: 'Los Naranjos, Boquete, Chiriqui', conditions: 'Altitud de montana, sombra natural y lluvias moderadas.', process: 'Recoleccion selectiva y tostado por lotes.' },
            'cacao darien organico': { place: 'Meteti, Chepigana, Darien', conditions: 'Bosque humedo tropical y manejo sin agroquimicos sinteticos.', process: 'Fermentacion controlada, secado natural y seleccion manual.' },
            'hacienda el valle': { place: 'El Coco, Penonome, Cocle', conditions: 'Clima tropical con ventilacion natural y riego de apoyo.', process: 'Maduracion natural y cosecha escalonada.' },
            'finca cerro azul': { place: 'Cerro Azul, Panama', conditions: 'Clima fresco, suelo arcilloso y drenaje natural.', process: 'Cosecha manual y revision pieza por pieza.' }
        };

        const CONSUMER_GALLERY_POSITIONS = ['center center', '25% center', '75% center', 'center 25%', 'center 75%'];
        let consumerGalleryItems = [];
        let consumerGalleryIndex = 0;

        function logout() {
            window.location.href = 'panel.php?logout=1';
        }

        function escapeMarkup(value) {
            return String(value ?? '').replace(/[&<>'"]/g, character => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;'
            })[character]);
        }

        function getProductImage(product) {
            if (product.imagen_id && product.imagen_id > 0) {
                return 'public/imagen_productor.php?id=' + product.imagen_id;
            }
            return product.imagen || 'img/products/placeholder.svg';
        }

        function getConsumerProducerProfile(product) {
            const key = normalizeProductSearch(product.nom_productor);
            return CONSUMER_PRODUCER_PROFILES[key] || {
                rating: 4.5,
                reviewCount: 0,
                location: 'Panama',
                info: 'Productor local registrado en la plataforma DACHI.',
                reviews: []
            };
        }

        function getConsumerCultivation(product) {
            const key = normalizeProductSearch(product.nom_productor);
            const base = CONSUMER_CULTIVATION_BY_PRODUCER[key];
            if (product.lugar_origen || product.metodo_cultivo || product.fecha_cosecha || product.lote) {
                const partes = [];
                if (product.metodo_cultivo) partes.push('Cultivo ' + product.metodo_cultivo.toLowerCase());
                if (product.fecha_cosecha) partes.push('cosechado el ' + product.fecha_cosecha);
                if (product.lote) partes.push('lote ' + product.lote);
                return {
                    place: product.lugar_origen || (base ? base.place : 'Panama'),
                    conditions: partes.join(' · ') || (base ? base.conditions : 'Informado por el productor.'),
                    process: base ? base.process : 'Seleccion y manejo responsable del producto.'
                };
            }
            return base || {
                place: 'Panama',
                conditions: 'Condiciones de cultivo informadas por el productor.',
                process: 'Seleccion y manejo responsable del producto.'
            };
        }

        function getConsumerProductGallery(product) {
            const baseImage = getProductImage(product);
            const provided = Array.isArray(product.galeria) ? product.galeria.filter(Boolean).slice(0, 5) : [];
            const sources = provided.length ? provided : [baseImage, baseImage, baseImage, baseImage, baseImage];
            return sources.slice(0, 5).map((src, index) => ({
                src,
                position: CONSUMER_GALLERY_POSITIONS[index] || 'center center',
                alt: `${product.nombre} - vista ${index + 1}`
            }));
        }

        function setConsumerGalleryImage(index) {
            const image = document.getElementById('consumerDrawerImage');
            if (!image || !consumerGalleryItems.length) return;
            consumerGalleryIndex = (index + consumerGalleryItems.length) % consumerGalleryItems.length;
            const item = consumerGalleryItems[consumerGalleryIndex];
            image.src = item.src;
            image.alt = item.alt;
            image.style.objectPosition = item.position;
            document.querySelectorAll('#consumerDrawerThumbnails button').forEach((button, buttonIndex) => {
                button.classList.toggle('is-active', buttonIndex === consumerGalleryIndex);
                button.setAttribute('aria-current', buttonIndex === consumerGalleryIndex ? 'true' : 'false');
            });
        }

        function renderConsumerGallery(product) {
            consumerGalleryItems = getConsumerProductGallery(product);
            const thumbnails = document.getElementById('consumerDrawerThumbnails');
            if (!thumbnails) return;
            thumbnails.innerHTML = consumerGalleryItems.map((item, index) => `
                <button aria-label="Ver imagen ${index + 1}" onclick="setConsumerGalleryImage(${index})" type="button">
                    <img alt="" src="${escapeMarkup(item.src)}" style="object-position: ${escapeMarkup(item.position)}" />
                </button>`).join('');
            setConsumerGalleryImage(0);
        }

        function changeConsumerGallery(direction) {
            setConsumerGalleryImage(consumerGalleryIndex + direction);
        }

        function availableConsumerProducts() {
            return DB_PRODUCTOS.filter(product => Number(product.estado) === 1);
        }

        function normalizeProductSearch(value) {
            return String(value || '')
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .trim()
                .toLocaleLowerCase('es');
        }

        const CONSUMER_PRODUCTS_PER_PAGE = 12;
        let consumerFilteredProducts = [];
        let consumerProductPage = 1;

        // Descuento real del productor (productos.descuento). El carrito y el
        // pedido cobran este mismo precio final, asi lo mostrado es lo cobrado.
        function productDiscount(product) {
            const discount = Number(product?.descuento) || 0;
            return discount > 0 && discount < 100 ? Math.round(discount) : 0;
        }

        function productFinalPrice(product) {
            const base = Number(product?.precio) || 0;
            return Math.round(base * (1 - productDiscount(product) / 100) * 100) / 100;
        }

        // ===== CATALOGO (vista de tienda) =====
        const SHOP_REDUCED_MOTION = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        const SHOP_DEFAULT_SORT = ['relevancia', 'precio-asc', 'precio-desc', 'valoracion', 'descuento', 'nombre'].includes(AJUSTES_ACTUALES.sortDefault) ? AJUSTES_ACTUALES.sortDefault : 'relevancia';
        const shopState = { term: '', category: 'Todas', sort: SHOP_DEFAULT_SORT };
        document.addEventListener('DOMContentLoaded', () => {
            const sortSelect = document.getElementById('shopSort');
            if (sortSelect) sortSelect.value = shopState.sort;
        });
        function formatShopPrice(value) {
            return '$' + (Number(value) || 0).toFixed(2);
        }

        function shopStars(value) {
            const rating = Math.max(0, Math.min(5, Number(value) || 0));
            const full = Math.round(rating);
            return Array.from({ length: 5 }, (_, index) =>
                `<span class="material-symbols-outlined ${index < full ? 'is-on' : ''}" aria-hidden="true">star</span>`).join('');
        }

        function shopUnit(product) {
            const unit = String(product.unidad_vendida || '').trim();
            return unit && unit !== '0' ? unit.toLowerCase() : 'unidad';
        }

        function shopCategories() {
            const counts = new Map();
            availableConsumerProducts().forEach(product => {
                const name = String(product.categoria || 'Otros');
                counts.set(name, (counts.get(name) || 0) + 1);
            });
            return [...counts.entries()].sort((a, b) => b[1] - a[1] || a[0].localeCompare(b[0], 'es'));
        }

        function renderShopCategories() {
            const box = document.getElementById('shopCategories');
            if (!box) return;
            const total = availableConsumerProducts().length;
            const chips = [['Todas', total], ...shopCategories()];
            // Categoria elegida desde el menu sin productos: igual se muestra como filtro activo.
            if (shopState.category !== 'Todas' && !chips.some(([name]) => name === shopState.category)) {
                chips.push([shopState.category, 0]);
            }
            box.innerHTML = chips.map(([name, count]) => `
                <button class="shop-chip ${name === shopState.category ? 'is-active' : ''}" aria-pressed="${name === shopState.category}"
                    data-category="${escapeMarkup(name)}" type="button">
                    ${escapeMarkup(name)}
                </button>`).join('');
        }

        // Si la foto de un producto no carga, se usa la imagen generica de DACHI.
        document.addEventListener('error', event => {
            const img = event.target;
            if (img?.tagName !== 'IMG' || img.dataset.fallback) return;
            if (!img.closest('.dachi-shop, .consumer-product-drawer, .dachi-search-results')) return;
            img.dataset.fallback = '1';
            img.src = 'img/products/placeholder.svg';
        }, true);

        // Menu superior: resalta Inicio / Catalogo / Ofertas segun la seccion visible.
        function initTopnavSpy() {
            const links = [...document.querySelectorAll('.dachi-topnav-link[data-spy]')];
            if (!links.length) return;
            const setActive = id => links.forEach(link => {
                const active = link.dataset.spy === id;
                link.classList.toggle('is-active', active);
                if (active) link.setAttribute('aria-current', 'page'); else link.removeAttribute('aria-current');
            });
            const pick = () => {
                const line = 160;
                const catalog = document.getElementById('productos');
                const offers = document.getElementById('ofertas');
                if (catalog && catalog.getBoundingClientRect().top <= line) return setActive('productos');
                if (offers && !offers.classList.contains('hidden') && offers.getBoundingClientRect().top <= line) return setActive('ofertas');
                setActive('consumer-dashboard');
            };
            let frame = 0;
            window.addEventListener('scroll', () => {
                cancelAnimationFrame(frame);
                frame = requestAnimationFrame(pick);
            }, { passive: true });
            pick();
        }

        function updateTopnavCart(total) {
            const link = document.querySelector('.dachi-topnav-link[href$="carrito.php"]');
            if (!link) return;
            let badge = link.querySelector('[data-cart-count]');
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'dachi-topnav-badge';
                badge.dataset.cartCount = '';
                link.appendChild(badge);
            }
            badge.textContent = String(total);
        }

        // Fila de categorias en circulo: todas las categorias activas con la
        // imagen que define el admin (Admin > Categorias). Al pulsar filtra.
        function renderShopCategoryCircles() {
            const row = document.getElementById('shopCatsRow');
            if (!row) return;
            const draw = list => {
                row.innerHTML = list.map(cat => {
                    const total = Number(cat.total) || 0;
                    return `
                        <button class="shop-cat${total ? '' : ' is-empty'}" data-category="${escapeMarkup(cat.nombre)}" type="button">
                            <span class="shop-cat-img"><img alt="" loading="lazy" src="${escapeMarkup(cat.imagen)}" /></span>
                            <span class="shop-cat-name">${escapeMarkup(cat.nombre)}</span>
                            <span class="shop-cat-count">${total ? `${total} producto${total === 1 ? '' : 's'}` : 'Pr&oacute;ximamente'}</span>
                        </button>`;
                }).join('');
            };
            const fallback = () => shopCategories().map(([nombre, total]) => ({ nombre, total, imagen: 'img/categorias/otros.svg' }));
            const fromAdmin = () => window.DachiCategorias?.load().then(list => { if (list.length) draw(list); });
            draw(fallback());
            // El script del menu se carga con defer: si aun no esta, se espera a que cargue.
            if (window.DachiCategorias) fromAdmin(); else window.addEventListener('DOMContentLoaded', fromAdmin, { once: true });
            row.addEventListener('click', event => {
                const btn = event.target.closest('.shop-cat');
                if (btn) filterShopCategory(btn.dataset.category);
            });
        }

        // Punto unico para filtrar por categoria (circulos, menu superior y ?categoria=).
        function filterShopCategory(name) {
            shopState.category = name || 'Todas';
            consumerProductPage = 1;
            renderShopCategories();
            applyShopFilters();
            const empty = shopState.category !== 'Todas' && !availableConsumerProducts().some(p => String(p.categoria || 'Otros') === shopState.category);
            document.getElementById('consumerProductEmptyTitle').textContent = empty
                ? `Pronto tendremos ${shopState.category}`
                : 'No encontramos productos';
            document.getElementById('consumerProductEmptyText').textContent = empty
                ? 'Nuestros productores aún no publican productos en esta categoría. Explora las demás mientras tanto.'
                : 'Prueba con otro nombre u otra categoría.';
            document.getElementById('productos')?.scrollIntoView({ behavior: SHOP_REDUCED_MOTION ? 'auto' : 'smooth', block: 'start' });
        }
        window.DachiShop = {
            filterCategory: filterShopCategory,
            setSort(sort) {
                const select = document.getElementById('shopSort');
                if (!select || ![...select.options].some(o => o.value === sort)) return;
                select.value = sort;
                shopState.sort = sort;
                applyShopFilters();
            }
        };
        function shopFilteredProducts() {
            const term = normalizeProductSearch(shopState.term);
            let list = availableConsumerProducts().filter(product => {
                if (shopState.category !== 'Todas' && String(product.categoria || 'Otros') !== shopState.category) return false;
                if (!term) return true;
                return normalizeProductSearch(product.nombre).includes(term)
                    || normalizeProductSearch(product.nom_productor).includes(term)
                    || normalizeProductSearch(product.categoria).includes(term);
            });
            const byStock = (a, b) => (Number(b.cantidad) > 0) - (Number(a.cantidad) > 0);
            const sorters = {
                'relevancia': (a, b) => byStock(a, b) || Number(b.promedio || 0) - Number(a.promedio || 0),
                'precio-asc': (a, b) => productFinalPrice(a) - productFinalPrice(b),
                descuento: (a, b) => productDiscount(b) - productDiscount(a),
                'precio-desc': (a, b) => productFinalPrice(b) - productFinalPrice(a),
                'valoracion': (a, b) => Number(b.promedio || 0) - Number(a.promedio || 0) || (b.ratings || []).length - (a.ratings || []).length,
                'nombre': (a, b) => String(a.nombre).localeCompare(String(b.nombre), 'es')
            };
            return list.slice().sort(sorters[shopState.sort] || sorters.relevancia);
        }

        function applyShopFilters(page = 1) {
            renderConsumerProducts(shopFilteredProducts(), page);
            const filtered = shopState.term || shopState.category !== 'Todas' || shopState.sort !== 'relevancia';
            const reset = document.getElementById('shopReset');
            if (reset) reset.hidden = !filtered;
            document.querySelectorAll('#shopCategories .shop-chip').forEach(chip => {
                const active = chip.dataset.category === shopState.category;
                chip.classList.toggle('is-active', active);
                chip.setAttribute('aria-pressed', String(active));
            });
        }

        function resetShopFilters() {
            Object.assign(shopState, { term: '', category: 'Todas', sort: SHOP_DEFAULT_SORT });
            const global = document.getElementById('globalProductSearch');
            if (global) global.value = '';
            document.getElementById('globalSearchResults')?.classList.add('hidden');
            document.getElementById('shopSort').value = SHOP_DEFAULT_SORT;
            applyShopFilters();
        }

        function shopCard(product, index) {
            const id = Number(product.id);
            const stock = Number(product.cantidad);
            const hasStock = stock > 0;
            const ratingCount = (product.ratings || []).length;
            const rating = Number(product.promedio || 0);
            const name = escapeMarkup(product.nombre);
            const discount = productDiscount(product);
            let badge = '';
            if (!hasStock) badge = '<span class="shop-badge is-out">Agotado</span>';
            else if (discount) badge = `<span class="shop-badge is-deal">-${discount}%</span>`;
            else if (stock <= 5) badge = `<span class="shop-badge is-low">&Uacute;ltimas unidades</span>`;
            return `
                <article class="shop-card ${hasStock ? '' : 'is-out'}" style="--i:${index};cursor:pointer" onclick="if(!event.target.closest('button,a')) openConsumerProduct(${id})">
                    <button class="shop-card-media" onclick="openConsumerProduct(${id})" type="button" aria-label="Ver detalle de ${name}">
                        <img alt="" decoding="async" loading="lazy" src="${escapeMarkup(getProductImage(product))}" />
                        ${badge}
                        <span class="shop-organico"><span class="material-symbols-outlined" aria-hidden="true">verified</span>100% Org&aacute;nico</span>
                    </button>
                    <div class="shop-card-body">
                        <p class="shop-card-meta">
                            <span class="shop-card-category">${escapeMarkup(product.categoria || 'Otros')}</span>
                            <span class="shop-card-producer"><span class="material-symbols-outlined" aria-hidden="true">agriculture</span>${escapeMarkup(product.nom_productor)}</span>
                        </p>
                        <h3 class="shop-card-name"><button onclick="openConsumerProduct(${id})" type="button">${name}</button></h3>
                        <div class="shop-rating" aria-label="Valoraci&oacute;n ${rating.toFixed(1)} de 5">
                            <span class="shop-stars">${shopStars(rating)}</span>
                            <span class="shop-rating-count">${ratingCount ? `${rating.toFixed(1)} (${ratingCount})` : 'Nuevo'}</span>
                        </div>
                        <div class="shop-card-foot">
                            <p class="shop-price${discount ? ' is-deal' : ''}"><strong>${formatShopPrice(productFinalPrice(product))}</strong>${discount ? `<del>${formatShopPrice(product.precio)}</del>` : ''}<small>/ ${escapeMarkup(shopUnit(product))}</small></p>
                            <button class="shop-add" ${hasStock ? '' : 'disabled'} onclick="addConsumerProduct(${id}, this)" type="button" aria-label="A&ntilde;adir ${name} al carrito">
                                <span class="material-symbols-outlined" aria-hidden="true">${hasStock ? 'add_shopping_cart' : 'remove_shopping_cart'}</span>
                                <span class="shop-add-label">${hasStock ? 'Agregar' : 'Agotado'}</span>
                            </button>
                        </div>
                    </div>
                </article>`;
        }

        function renderConsumerProducts(products = shopFilteredProducts(), requestedPage = 1) {
            const rail = document.getElementById('consumerProductRail');
            const empty = document.getElementById('consumerProductEmpty');
            const pagination = document.getElementById('consumerProductPagination');
            const range = document.getElementById('consumerProductRange');
            if (!rail || !empty || !pagination) return;

            consumerFilteredProducts = products;

            if (!products.length) {
                rail.innerHTML = '';
                rail.classList.add('hidden');
                empty.classList.remove('hidden');
                pagination.classList.add('hidden');
                if (range) range.textContent = '0 productos';
                return;
            }

            const pageCount = Math.ceil(products.length / CONSUMER_PRODUCTS_PER_PAGE);
            consumerProductPage = Math.min(Math.max(Number(requestedPage) || 1, 1), pageCount);
            const start = (consumerProductPage - 1) * CONSUMER_PRODUCTS_PER_PAGE;
            const visibleProducts = products.slice(start, start + CONSUMER_PRODUCTS_PER_PAGE);

            rail.classList.remove('hidden');
            empty.classList.add('hidden');
            pagination.classList.toggle('hidden', pageCount <= 1);
            rail.innerHTML = visibleProducts.map(shopCard).join('');
            revealShopCards(rail);

            const lastVisible = Math.min(start + CONSUMER_PRODUCTS_PER_PAGE, products.length);
            if (range) {
                range.innerHTML = `<strong>${products.length}</strong> producto${products.length === 1 ? '' : 's'}`
                    + (pageCount > 1 ? ` &middot; mostrando ${start + 1}&ndash;${lastVisible}` : '');
            }
            document.getElementById('consumerProductPages').innerHTML = `
                <button ${consumerProductPage === 1 ? 'disabled' : ''} onclick="goToConsumerProductPage(${consumerProductPage - 1})" aria-label="P&aacute;gina anterior" type="button"><span class="material-symbols-outlined">chevron_left</span></button>
                ${Array.from({ length: pageCount }, (_, index) => {
                    const page = index + 1;
                    return `<button class="${page === consumerProductPage ? 'is-active' : ''}" ${page === consumerProductPage ? 'aria-current="page"' : ''} onclick="goToConsumerProductPage(${page})" type="button">${page}</button>`;
                }).join('')}
                <button ${consumerProductPage === pageCount ? 'disabled' : ''} onclick="goToConsumerProductPage(${consumerProductPage + 1})" aria-label="P&aacute;gina siguiente" type="button"><span class="material-symbols-outlined">chevron_right</span></button>`;
        }

        // Aparicion escalonada de tarjetas al entrar en pantalla (una sola vez).
        let shopRevealObserver = null;
        function revealShopCards(root) {
            const cards = root.querySelectorAll('.shop-card');
            if (SHOP_REDUCED_MOTION || !('IntersectionObserver' in window)) {
                cards.forEach(card => card.classList.add('is-visible'));
                return;
            }
            shopRevealObserver?.disconnect();
            shopRevealObserver = new IntersectionObserver(entries => {
                entries.forEach(entry => {
                    if (!entry.isIntersecting) return;
                    entry.target.classList.add('is-visible');
                    shopRevealObserver.unobserve(entry.target);
                });
            }, { rootMargin: '0px 0px -40px 0px', threshold: 0.08 });
            cards.forEach(card => shopRevealObserver.observe(card));
        }

        function goToConsumerProductPage(page) {
            renderConsumerProducts(consumerFilteredProducts, page);
            document.getElementById('productos')?.scrollIntoView({ behavior: SHOP_REDUCED_MOTION ? 'auto' : 'smooth', block: 'start' });
        }

        function initShop() {
            renderShopCategories();
            // Buscador superior: Enter (o "Ver todos") lleva a los resultados del catalogo.
            document.getElementById('globalProductSearch')?.addEventListener('keydown', event => {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                showSearchResultsInCatalog();
            });
            document.getElementById('shopSort')?.addEventListener('change', event => {
                shopState.sort = event.target.value;
                applyShopFilters();
                document.getElementById('globalSearchResults')?.classList.add('hidden');
                document.getElementById('productos')?.scrollIntoView({ behavior: SHOP_REDUCED_MOTION ? 'auto' : 'smooth', block: 'start' });
            });
            document.getElementById('shopReset')?.addEventListener('click', resetShopFilters);
            document.getElementById('shopCategories')?.addEventListener('click', event => {
                const chip = event.target.closest('.shop-chip');
                if (!chip) return;
                shopState.category = chip.dataset.category;
                applyShopFilters();
            });
        }

        // Ofertas: productos con descuento real, ordenados por mayor ahorro.
        function renderConsumerOffers() {
            const rail = document.getElementById('consumerOffersTrack');
            if (!rail) return;
            const offers = availableConsumerProducts()
                .filter(product => productDiscount(product) > 0 && Number(product.cantidad) > 0)
                .sort((a, b) => productDiscount(b) - productDiscount(a))
                .slice(0, 12);

            const section = document.getElementById('ofertas');
            if (!offers.length) {
                section?.classList.add('hidden');
                return;
            }
            const best = productDiscount(offers[0]);
            document.getElementById('consumerOffersMax').textContent = `Hasta -${best}%`;

            rail.innerHTML = offers.map((product, index) => {
                const id = Number(product.id);
                const name = escapeMarkup(product.nombre);
                const discount = productDiscount(product);
                const finalPrice = productFinalPrice(product);
                const saving = Number(product.precio) - finalPrice;
                return `
                    <article class="deal-card" style="--i:${index}">
                        <button class="deal-media" onclick="openConsumerProduct(${id})" type="button" aria-label="Ver detalle de ${name}">
                            <img alt="" decoding="async" loading="lazy" src="${escapeMarkup(getProductImage(product))}" />
                            <span class="deal-badge">-${discount}%</span>
                        </button>
                        <div class="deal-body">
                            <p class="deal-producer"><span class="material-symbols-outlined" aria-hidden="true">agriculture</span>${escapeMarkup(product.nom_productor)}</p>
                            <h3 class="deal-name"><button onclick="openConsumerProduct(${id})" type="button">${name}</button></h3>
                            <p class="deal-price"><strong>${formatShopPrice(finalPrice)}</strong><del>${formatShopPrice(product.precio)}</del><small>/ ${escapeMarkup(shopUnit(product))}</small></p>
                            <p class="deal-save">Ahorras ${formatShopPrice(saving)}</p>
                            <button class="shop-add deal-add" onclick="addConsumerProduct(${id}, this)" type="button" aria-label="A&ntilde;adir ${name} al carrito">
                                <span class="material-symbols-outlined" aria-hidden="true">add_shopping_cart</span>
                                <span class="shop-add-label">Agregar</span>
                            </button>
                        </div>
                    </article>`;
            }).join('');
            updateConsumerOfferArrows();
            rail.addEventListener('scroll', () => requestAnimationFrame(updateConsumerOfferArrows), { passive: true });
        }

        function updateConsumerOfferArrows() {
            const rail = document.getElementById('consumerOffersTrack');
            if (!rail) return;
            const max = rail.scrollWidth - rail.clientWidth - 4;
            document.getElementById('consumerOffersPrev')?.toggleAttribute('disabled', rail.scrollLeft <= 4);
            document.getElementById('consumerOffersNext')?.toggleAttribute('disabled', rail.scrollLeft >= max);
        }

        function changeConsumerOffer(direction) {
            const rail = document.getElementById('consumerOffersTrack');
            if (!rail) return;
            rail.scrollBy({ left: direction * rail.clientWidth * 0.85, behavior: SHOP_REDUCED_MOTION ? 'auto' : 'smooth' });
        }
        function filterConsumerProducts(value) {
            shopState.term = String(value || '').slice(0, 60);
            const term = normalizeProductSearch(shopState.term);
            applyShopFilters();
            const products = shopFilteredProducts();

            const results = document.getElementById('globalSearchResults');
            if (!results) return;
            if (!term) {
                results.classList.add('hidden');
                results.innerHTML = '';
                return;
            }

            results.classList.remove('hidden');
            results.innerHTML = products.length
                ? products.slice(0, 5).map(product => `
                    <button onclick="selectGlobalProduct(${Number(product.id)})" type="button">
                        <img alt="" src="${escapeMarkup(getProductImage(product))}" />
                        <span><strong>${escapeMarkup(product.nombre)}</strong><small>${escapeMarkup(product.nom_productor)}</small></span>
                        <b>${formatShopPrice(productFinalPrice(product))}</b>
                    </button>`).join('') + `
                    <button class="dachi-search-all" onclick="showSearchResultsInCatalog()" type="button">
                        Ver ${products.length === 1 ? 'el resultado' : `los ${products.length} resultados`} en el cat&aacute;logo
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                    </button>`
                : '<p>No hay coincidencias.</p>';
        }

        function showSearchResultsInCatalog() {
            document.getElementById('globalSearchResults')?.classList.add('hidden');
            document.getElementById('productos')?.scrollIntoView({ behavior: SHOP_REDUCED_MOTION ? 'auto' : 'smooth', block: 'start' });
        }

        function selectGlobalProduct(id) {
            document.getElementById('globalSearchResults')?.classList.add('hidden');
            document.getElementById('productos')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            openConsumerProduct(id);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const fr = document.getElementById('formReportar');
            if (!fr || !window.DachiValidar) return;
            const det = document.getElementById('reporteDetalle');
            DachiValidar.campo(det, { etiqueta: 'el detalle', vacio: 'Cuéntanos el problema (mínimo 5 letras).', minLen: 5, maxLen: 500 });
            fr.addEventListener('submit', e => {
                e.preventDefault();
                if (!DachiValidar.revisarTodo(fr)) return;
                const motivo = document.getElementById('reporteTipo').value + ': ' + det.value.trim();
                fetch('public/api/reportes.php', { method: 'POST', body: new URLSearchParams({ accion: 'reportar', id_producto: window.consumerProductoActual, motivo }) })
                    .then(r => r.json().catch(() => null))
                    .then(d => {
                        if (d && d.status === 'success') { det.value = ''; const ok = document.getElementById('reporteOk'); ok.textContent = d.message || 'Reporte enviado. Gracias por avisarnos.'; ok.classList.remove('hidden'); }
                        else DachiValidar.error(det, (d && d.message) || 'No pudimos enviar el reporte. Intenta de nuevo.');
                    });
            });
        });
        document.addEventListener('DOMContentLoaded', () => {
            const f = document.getElementById('formContactarProductor');
            if (!f || !window.DachiValidar) return;
            const t = document.getElementById('contactoCuerpo');
            DachiValidar.campo(t, { etiqueta: 'tu pregunta', vacio: 'Escribe tu pregunta (mínimo 3 letras).', minLen: 3, maxLen: 1000 });
            f.addEventListener('submit', e => {
                e.preventDefault();
                if (!DachiValidar.revisarTodo(f)) return;
                fetch('public/api/mensajes.php', { method: 'POST', body: new URLSearchParams({ accion: 'contactar_productor', id_producto: window.consumerProductoActual, cuerpo: t.value.trim() }) })
                    .then(r => r.json().catch(() => null))
                    .then(d => {
                        if (d && d.status === 'success') { t.value = ''; const ok = document.getElementById('contactoOk'); ok.textContent = d.message; ok.classList.remove('hidden'); }
                        else DachiValidar.error(t, (d && d.message) || 'No pudimos enviar. Intenta de nuevo.');
                    });
            });
        });

        // Certificado: productor con 500+ pedidos entregados (el avance se muestra mientras tanto)
        const CERT_META = 500;
        function renderConsumerCert(product) {
            const n = Number(product.entregas_productor || 0);
            const box = document.getElementById('consumerProducerCert');
            if (n >= CERT_META) {
                box.className = 'consumer-cert is-verified';
                box.innerHTML = `<span class="consumer-cert-seal"><span class="material-symbols-outlined">workspace_premium</span></span>
                    <div><strong>Productor certificado DACHI</strong><small>${n.toLocaleString('es-PA')} pedidos entregados completos y sin problemas</small></div>`;
            } else {
                box.className = 'hidden';
                box.innerHTML = '';
            }
        }

        function renderConsumerRatingSummary(ratings) {
            const box = document.getElementById('consumerRatingSummary');
            const total = ratings.length;
            if (!total) { box.innerHTML = ''; return; }
            const avg = ratings.reduce((s, r) => s + Number(r.calificacion), 0) / total;
            const rows = [5, 4, 3, 2, 1].map(n => {
                const c = ratings.filter(r => Number(r.calificacion) === n).length;
                return `<div class="consumer-bar-row"><span>${n} ★</span><span class="consumer-bar"><i style="width:${Math.round(c / total * 100)}%"></i></span><span>${c}</span></div>`;
            }).join('');
            box.innerHTML = `<div class="consumer-rating-big"><b>${avg.toFixed(1)}</b>
                <span class="consumer-rating-stars" aria-label="${avg.toFixed(1)} de 5 estrellas">${'★'.repeat(Math.round(avg))}<i>${'★'.repeat(5 - Math.round(avg))}</i></span>
                <small>${total} reseña${total === 1 ? '' : 's'}</small></div><div class="consumer-rating-bars">${rows}</div>`;
        }

        function renderConsumerFarm(product) {
            const nombre = product.finca_nombre || product.nom_productor;
            document.getElementById('consumerFarmName').textContent = nombre;
            document.getElementById('consumerFarmPlace').textContent = product.finca_ubicacion || 'Panamá';
            document.getElementById('consumerFarmDesc').textContent = product.finca_descripcion || 'Este productor local aún no ha escrito la descripción de su finca.';
            const foto = document.getElementById('consumerFarmPhoto');
            foto.innerHTML = product.finca_foto
                ? `<img alt="Foto de ${escapeMarkup(nombre)}" src="${escapeMarkup(product.finca_foto)}" />`
                : `<span>${escapeMarkup(String(nombre).charAt(0).toUpperCase())}</span>`;
            const otros = availableConsumerProducts()
                .filter(p => Number(p.id_productor) === Number(product.id_productor) && Number(p.id) !== Number(product.id) && Number(p.cantidad) > 0)
                .slice(0, 4);
            const caja = document.getElementById('consumerFarmMore');
            caja.innerHTML = otros.length ? otros.map(p => `
                <button type="button" class="consumer-farm-item" onclick="openConsumerProduct(${Number(p.id)})">
                    <img alt="" loading="lazy" src="${escapeMarkup(getProductImage(p))}" />
                    <span>${escapeMarkup(p.nombre)}</span>
                    <b>${formatShopPrice(productFinalPrice(p))}</b>
                </button>`).join('') : '<p class="consumer-farm-empty">Por ahora no tiene otros productos disponibles.</p>';
        }

        function openConsumerProduct(id) {
            const product = availableConsumerProducts().find(item => Number(item.id) === Number(id));
            if (!product) return;

            window.consumerProductoActual = Number(product.id);
            const rf = document.getElementById('formReportar'); if (rf) { rf.classList.add('hidden'); document.getElementById('reporteOk').classList.add('hidden'); }
            const cf = document.getElementById('formContactarProductor'); if (cf) { cf.classList.add('hidden'); document.getElementById('contactoOk').classList.add('hidden'); }
            const ratings = product.ratings || [];
            const hasStock = Number(product.cantidad) > 0;
            const productDeal = productDiscount(product);
            const price = formatShopPrice(productFinalPrice(product));
            const producer = getConsumerProducerProfile(product);
            const cultivation = getConsumerCultivation(product);
            renderConsumerGallery(product);
            document.getElementById('consumerDrawerName').textContent = product.nombre;
            document.getElementById('consumerDrawerOrigin').textContent = `Producido por ${product.nom_productor} - ${producer.location}`;
            document.getElementById('consumerDrawerDescription').textContent = product.descripcion;
            document.getElementById('consumerDrawerPrice').innerHTML = productDeal
                ? `${price} <del class="consumer-drawer-old">${formatShopPrice(product.precio)}</del> <span class="consumer-drawer-deal">-${productDeal}%</span>`
                : price;
            document.getElementById('consumerDrawerFooterPrice').textContent = price;
            document.getElementById('consumerDrawerRating').textContent = Number(product.promedio || 0).toFixed(1);
            document.getElementById('consumerDrawerProducerName').textContent = product.nom_productor;
            document.getElementById('consumerDrawerProducerRating').textContent = Number(producer.rating).toFixed(1);
            document.getElementById('consumerDrawerProducerRatingCount').textContent = producer.reviewCount ? `(${producer.reviewCount})` : '(sin resenas)';
            document.getElementById('consumerDrawerProducerInfo').textContent = producer.info;
            document.getElementById('consumerDrawerCultivationPlace').textContent = cultivation.place;
            document.getElementById('consumerDrawerCultivationConditions').textContent = cultivation.conditions;
            document.getElementById('consumerDrawerCultivationProcess').textContent = cultivation.process;
            document.getElementById('consumerProducerReviewTotal').textContent = producer.reviewCount ? `${producer.reviewCount} resenas` : 'Sin resenas';
            document.getElementById('consumerDrawerRatingCount').textContent = ratings.length ? `(${ratings.length})` : '(sin reseñas)';
            document.getElementById('consumerDrawerReviewTotal').textContent = `${ratings.length} reseña${ratings.length === 1 ? '' : 's'}`;

            renderConsumerFarm(product);
            renderConsumerCert(product);
            renderConsumerRatingSummary(ratings);
            const facts = [];
            if (product.categoria) facts.push(['category', product.categoria]);
            if (product.unidad_vendida) facts.push(['scale', 'Se vende por ' + product.unidad_vendida]);
            facts.push([hasStock ? 'check_circle' : 'block', hasStock ? Number(product.cantidad) + ' disponibles' : 'Agotado por ahora']);
            document.getElementById('consumerDrawerFacts').innerHTML = facts.map(f => `<li><span class="material-symbols-outlined">${f[0]}</span>${escapeMarkup(f[1])}</li>`).join('');

            const stock = document.getElementById('consumerDrawerStock');
            stock.textContent = hasStock ? 'Disponible' : 'Agotado';
            stock.classList.toggle('is-empty', !hasStock);

            document.getElementById('consumerDrawerReviews').innerHTML = ratings.length
                ? ratings.map(rating => `
                    <article class="consumer-review-card">
                        <div><strong><span class="consumer-avatar">${escapeMarkup((rating.nombre_consumer || 'C').charAt(0).toUpperCase())}</span>${escapeMarkup(rating.nombre_consumer || 'Consumidor')}<small class="consumer-verified-buy"><span class="material-symbols-outlined">verified</span>Compra verificada</small></strong><span class="consumer-stars-txt" aria-label="${Number(rating.calificacion)} de 5 estrellas">${'★'.repeat(Number(rating.calificacion))}<i>${'★'.repeat(5 - Number(rating.calificacion))}</i></span></div>
                        <p>${escapeMarkup(rating.comentario || 'Sin comentario escrito.')}</p>
                        ${rating.respuesta_productor ? `<div class="consumer-review-reply"><b><span class="material-symbols-outlined">reply</span>Respuesta del productor</b><p>${escapeMarkup(rating.respuesta_productor)}</p></div>` : ''}
                    </article>`).join('')
                : '<p class="consumer-review-empty">A&uacute;n no hay rese&ntilde;as para este producto.</p>';

            document.getElementById('consumerDrawerProducerReviews').innerHTML = producer.reviews.length
                ? producer.reviews.map(review => `
                    <article class="consumer-review-card">
                        <div><strong>${escapeMarkup(review.name)}</strong><span>${Number(review.rating).toFixed(1)} &#9733;</span></div>
                        <p>${escapeMarkup(review.text)}</p>
                    </article>`).join('')
                : '<p class="consumer-review-empty">A&uacute;n no hay rese&ntilde;as del productor.</p>';

            const addButton = document.getElementById('consumerDrawerAdd');
            addButton.disabled = !hasStock;
            addButton.querySelector('span:last-child').textContent = hasStock ? 'Añadir al carrito' : 'Sin stock';
            addButton.onclick = hasStock ? () => addConsumerProduct(product.id, addButton) : null;

            document.getElementById('consumerProductDrawer').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeConsumerProduct() {
            document.getElementById('consumerProductDrawer')?.classList.add('hidden');
            document.body.style.overflow = '';
        }

        let consumerMessageTimer;
        function showConsumerCartMessage(message, isError = false) {
            const toast = document.getElementById('shopToast');
            if (!toast) return;
            clearTimeout(consumerMessageTimer);
            document.getElementById('shopToastText').textContent = String(message || '');
            document.getElementById('shopToastIcon').textContent = isError ? 'error' : 'check_circle';
            document.getElementById('shopToastLink').hidden = isError;
            toast.classList.toggle('is-error', isError);
            toast.hidden = false;
            requestAnimationFrame(() => toast.classList.add('is-open'));
            consumerMessageTimer = setTimeout(() => {
                toast.classList.remove('is-open');
                setTimeout(() => { toast.hidden = true; }, 260);
            }, 3600);
        }

        async function addConsumerProduct(id, button) {
            const productId = Number(id);
            if (!Number.isInteger(productId) || productId <= 0) return;
            if (button) {
                button.disabled = true;
                button.classList.add('is-loading');
            }
            const body = new URLSearchParams({ accion: 'agregar', id_producto: String(productId), cantidad: '1' });
            let ok = false;
            try {
                const response = await fetch('public/carrito.php', { method: 'POST', body });
                const data = await response.json();
                ok = data.status === 'success';
                // Exito: se abre el carrito lateral; el aviso queda solo para errores.
                const autoOpen = window.DACHI_PREFS ? window.DACHI_PREFS.cartAutoOpen !== false : true;
                if (!ok || !window.DachiCart || !autoOpen) showConsumerCartMessage(ok && !autoOpen ? 'Producto agregado al carrito' : data.message, !ok);
                if (ok) {
                    if (autoOpen) window.DachiCart?.open({ highlight: productId });
                    else window.DachiCart?.refresh?.();
                    const badge = document.getElementById('panelCartCount');
                    if (badge) {
                        badge.textContent = Number(data.total_unidades) || 0;
                        badge.classList.remove('hidden');
                        badge.classList.remove('is-bump');
                        void badge.offsetWidth;
                        badge.classList.add('is-bump');
                    }
                    updateTopnavCart(Number(data.total_unidades) || 0);
                    closeConsumerProduct();
                }
            } catch (_error) {
                showConsumerCartMessage('No se pudo conectar con el carrito.', true);
            } finally {
                if (button) {
                    button.classList.remove('is-loading');
                    if (ok && button.classList.contains('shop-add')) {
                        const label = button.querySelector('.shop-add-label');
                        const icon = button.querySelector('.material-symbols-outlined');
                        button.classList.add('is-added');
                        if (label) label.textContent = 'Agregado';
                        if (icon) icon.textContent = 'check';
                        setTimeout(() => {
                            button.classList.remove('is-added');
                            if (label) label.textContent = 'Agregar';
                            if (icon) icon.textContent = 'add_shopping_cart';
                            button.disabled = false;
                        }, 1600);
                    } else {
                        button.disabled = false;
                    }
                }
            }
        }

        function toggleNotificationMenu() {
            document.getElementById('userMenu')?.classList.remove('open');
            document.getElementById('globalSearchResults')?.classList.add('hidden');
            const menu = document.getElementById('notificationMenu');
            menu?.classList.toggle('hidden');
            const badge = document.getElementById('notificationCount');
            if (menu && !menu.classList.contains('hidden') && <?= json_encode($avisosSinLeer > 0) ?> && !window.avisosMarcados) {
                window.avisosMarcados = true;
                fetch('public/api/mensajes.php', { method: 'POST', body: new URLSearchParams({ accion: 'marcar_notificaciones' }) });
            }
        }

        // BLOQUE AJUSTES
        function applyAjustes(a) {
            const sizes = { pequeno: '14px', mediano: '16px', grande: '18px' };
            document.documentElement.style.fontSize = sizes[a.fontSize] || '16px';
            document.documentElement.classList.toggle('dark', !!a.darkMode);
        }
        function guardarAjustesCookie(a) {
            document.cookie = 'dachi_ajustes=' + encodeURIComponent(JSON.stringify(a)) + ';path=/;max-age=' + (60 * 60 * 24 * 365);
        }

        // BLOQUE PERFIL
        function refreshAvatarUI() {
            const initial = SESSION.nombre.charAt(0).toUpperCase();
            document.querySelectorAll('.avatar-initial').forEach(el => el.textContent = initial);
            document.getElementById('menuRoleTag').textContent = ROLE_LABELS[SESSION.rol] || '';
            document.getElementById('userMenuName').textContent = SESSION.nombre + ' ' + (SESSION.apellido || '');
            document.getElementById('userMenuEmail').textContent = SESSION.correo;
            document.getElementById('panelUserName').textContent = SESSION.nombre;
        }
        function toggleUserMenu() {
            document.getElementById('notificationMenu')?.classList.add('hidden');
            document.getElementById('globalSearchResults')?.classList.add('hidden');
            document.getElementById('userMenu').classList.toggle('open');
        }
        document.addEventListener('click', (e) => {
            const menu = document.getElementById('userMenu');
            const btn = document.getElementById('userAvatarBtn');
            if (menu && menu.classList.contains('open') && !menu.contains(e.target) && !btn.contains(e.target)) menu.classList.remove('open');

            const notifications = document.getElementById('notificationMenu');
            const notificationButton = document.getElementById('notificationButton');
            if (notifications && !notifications.classList.contains('hidden') && !notifications.contains(e.target) && !notificationButton.contains(e.target)) {
                notifications.classList.add('hidden');
            }

            const search = document.querySelector('.dachi-global-search');
            const results = document.getElementById('globalSearchResults');
            if (search && results && !search.contains(e.target)) results.classList.add('hidden');
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeConsumerProduct();
                document.getElementById('notificationMenu')?.classList.add('hidden');
                document.getElementById('globalSearchResults')?.classList.add('hidden');
            }
        });
        function openProfileModal() {
            document.getElementById('userMenu').classList.remove('open');
            document.getElementById('profileNombre').value = SESSION.nombre;
            document.getElementById('profileApellido').value = SESSION.apellido || '';
            document.getElementById('profileCorreo').value = SESSION.correo;
            document.getElementById('profileTelefono').value = SESSION.telefono || '';
            document.getElementById('profileRoleTag').textContent = ROLE_LABELS[SESSION.rol] || '';
            document.getElementById('profileModal').classList.remove('hidden');
            document.getElementById('profileModal').classList.add('flex');
        }
        function closeProfileModal() {
            document.getElementById('profileModal').classList.add('hidden');
            document.getElementById('profileModal').classList.remove('flex');
        }
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const body = new URLSearchParams({
                accion: 'guardar_perfil',
                nombre: document.getElementById('profileNombre').value.trim(),
                apellido: document.getElementById('profileApellido').value.trim(),
                telefono: document.getElementById('profileTelefono').value.trim()
            });
            const response = await fetch('panel.php', { method: 'POST', body });
            if (!response.ok) {
                const mensaje = (await response.text()).trim();
                alert(mensaje.startsWith('{') ? (JSON.parse(mensaje).message || 'No se pudo guardar.') : (mensaje || 'No se pudo guardar.'));
                return;
            }
            location.reload();
        });

        // BLOQUE NAVEGACION SIDEBAR
        const NAV_ADMIN = [
            { id: 'sec-dashboard', label: 'Dashboard', icon: 'dashboard' },
            { id: 'sec-usuarios', label: 'Usuarios', icon: 'group' },
            { id: 'sec-productos', label: 'Productos', icon: 'inventory_2' },
            { id: 'sec-comentarios', label: 'Comentarios', icon: 'forum' },
            { id: 'sec-logistica-admin', label: 'Logística', icon: 'local_shipping' }
        ];
        const NAV_REPARTIDOR = [
            { id: 'sec-disponibles', label: 'Entregas Disponibles', icon: 'explore' },
            { id: 'sec-activa', label: 'Mi Entrega Activa', icon: 'package_2' },
            { id: 'sec-historial', label: 'Historial', icon: 'history' }
        ];
        const NAV_DISTRIBUIDOR = [
            { id: 'dist-dashboard', label: 'Dashboard', icon: 'dashboard' },
            { id: 'dist-inventario', label: 'Inventario', icon: 'inventory_2' },
            { id: 'dist-productores', label: 'Productores', icon: 'agriculture' },
            { id: 'dist-pedidos', label: 'Pedidos', icon: 'local_shipping' }
        ];
        const NAV_CONSUMIDOR = [
            { id: 'consumer-dashboard', label: 'Inicio', icon: 'person' },
            { href: 'public/carrito.php', label: 'Carrito', icon: 'shopping_cart' },
            { href: 'public/seguimiento.php', label: 'Mis pedidos', icon: 'package_2' }
        ];
        function buildSidebar(items) {
            const nav = document.getElementById('sidebarNav');
            nav.innerHTML = items.map((it, i) => {
                if (it.href) {
                    return `
        <a class="nav-item flex items-center gap-4 p-3 rounded-xl transition-all cursor-pointer hover:bg-primary-fixed/20 text-on-surface-variant hover:text-primary" href="${it.href}" title="${it.label}">
            <span class="material-symbols-outlined">${it.icon}</span>
            <span class="font-label-md">${it.label}</span>
        </a>`;
                }
                return `
        <a class="nav-item flex items-center gap-4 p-3 rounded-xl transition-all cursor-pointer ${i === 0 ? 'bg-primary text-on-primary shadow-lg shadow-primary/20' : 'hover:bg-primary-fixed/20 text-on-surface-variant hover:text-primary'}" data-target="${it.id}" onclick="showSection('${it.id}', this)" title="${it.label}">
            <span class="material-symbols-outlined">${it.icon}</span>
            <span class="font-label-md">${it.label}</span>
        </a>`;
            }).join('');
        }
        function showSection(id, el) {
            document.querySelectorAll('main section').forEach(s => s.classList.add('hidden'));
            document.getElementById(id).classList.remove('hidden');
            document.querySelectorAll('.nav-item').forEach(a => a.classList.remove('bg-primary', 'text-on-primary', 'shadow-lg', 'shadow-primary/20'));
            document.querySelectorAll('.nav-item').forEach(a => a.classList.add('text-on-surface-variant'));
            const activeItem = el || document.querySelector(`.nav-item[data-target="${id}"]`);
            if (activeItem) activeItem.classList.add('bg-primary', 'text-on-primary', 'shadow-lg', 'shadow-primary/20');
            if (el && window.innerWidth < 1024) toggleSidebar();
        }
        const SIDEBAR_STATE_KEY = 'dachiSidebarCollapsed';

        function updateSidebarControls() {
            const collapsed = document.body.classList.contains('dachi-sidebar-collapsed');
            document.querySelectorAll('.dachi-sidebar-toggle-icon').forEach(icon => {
                icon.textContent = collapsed ? 'left_panel_open' : 'menu';
            });
        }

        function applySavedSidebarState() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth >= 1024) {
                document.body.classList.toggle('dachi-sidebar-collapsed', localStorage.getItem(SIDEBAR_STATE_KEY) === '1');
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.style.overflow = '';
            } else {
                document.body.classList.remove('dachi-sidebar-collapsed');
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
            updateSidebarControls();
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth >= 1024) {
                const collapsed = document.body.classList.toggle('dachi-sidebar-collapsed');
                localStorage.setItem(SIDEBAR_STATE_KEY, collapsed ? '1' : '0');
                updateSidebarControls();
                return;
            }
            const isHidden = sidebar.classList.contains('-translate-x-full');
            if (isHidden) {
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            } else {
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }

        let sidebarUsesDesktopLayout = window.innerWidth >= 1024;
        window.addEventListener('resize', () => {
            const usesDesktopLayout = window.innerWidth >= 1024;
            if (usesDesktopLayout !== sidebarUsesDesktopLayout) {
                sidebarUsesDesktopLayout = usesDesktopLayout;
                applySavedSidebarState();
            }
            if (SESSION.rol === 'consumidor') {
                updateConsumerOfferArrows();
            }
        });

        // BLOQUE INIT
        function init() {
            applyAjustes(AJUSTES_ACTUALES);
            applySavedSidebarState();
            refreshAvatarUI();

            if (SESSION.rol === 'admin') {
                document.getElementById('panelTitle').textContent = 'Panel de Administración';
                document.getElementById('roleSubtitle').textContent = 'Monitoreo global de la plataforma DACHI.';
                buildSidebar(NAV_ADMIN);
                showSection('sec-dashboard');
                renderAdminDashboard();
                renderAdminUsers();
                renderAdminProducts();
                renderAdminComments();
                renderAdminLogistics();
            } else if (SESSION.rol === 'logistico') {
                document.getElementById('panelTitle').textContent = 'Panel de Logística';
                document.getElementById('roleSubtitle').textContent = 'Gestiona tus entregas de campo a mesa.';
                buildSidebar(NAV_REPARTIDOR);
                showSection('sec-disponibles');
                renderAvailableDeliveries();
                renderActiveDelivery();
                renderHistory();
            } else if (SESSION.rol === 'productor') {
                document.getElementById('panelTitle').textContent = 'Panel de Productor';
                document.getElementById('roleSubtitle').textContent = 'Coordina inventario y pedidos entre productores y consumidores.';
                buildSidebar(NAV_DISTRIBUIDOR);
                showSection('dist-dashboard');
                renderDistribuidorDashboard();
                renderInventario();
                renderProductores();
                renderPedidosDistribuidor();
            } else if (SESSION.rol === 'consumidor') {
                const customerName = `${SESSION.nombre} ${SESSION.apellido || ''}`.trim()
                    .split(/\s+/)
                    .map(part => part.charAt(0).toLocaleUpperCase('es') + part.slice(1))
                    .join(' ');
                document.getElementById('panelTitle').textContent = `Le damos la bienvenida, ${customerName}`;
                document.getElementById('roleSubtitle').textContent = 'Productos locales, compras y pedidos en un solo lugar.';
                const firstName = customerName.split(' ')[0] || '';
                document.getElementById('shopHeroTitle').textContent = firstName ? `¡Bienvenido de vuelta, ${firstName}!` : '¡Bienvenido de vuelta!';
                buildSidebar(NAV_CONSUMIDOR);
                showSection('consumer-dashboard');
                initShop();
    
                const heroProducts = availableConsumerProducts();
                document.getElementById('shopHeroProducts').textContent = heroProducts.length;
                document.getElementById('shopHeroProducers').textContent = new Set(heroProducts.map(p => p.nom_productor)).size;
                initTopnavSpy();
                applyShopFilters();
                renderConsumerOffers();
                const searchInput = document.getElementById('globalProductSearch');
                if (searchInput && INITIAL_PRODUCT_SEARCH) {
                    searchInput.value = INITIAL_PRODUCT_SEARCH;
                    filterConsumerProducts(INITIAL_PRODUCT_SEARCH);
                }
                const initialCategory = new URLSearchParams(window.location.search).get('categoria');
                if (initialCategory) {
                    filterShopCategory(initialCategory.slice(0, 40));
                } else if (window.location.hash === '#productos' || INITIAL_PRODUCT_SEARCH) {
                    setTimeout(() => document.getElementById('productos')?.scrollIntoView({ block: 'start' }), 0);
                }
            }

            if (new URLSearchParams(window.location.search).get('config') === '1') {
                openSettingsModal(new URLSearchParams(window.location.search).get('tab') || 'cuenta');
            }
        }

        // BLOQUE ADMIN: DASHBOARD
        function renderAdminDashboard() {
            const revenue = DB_PEDIDOS.reduce((a, o) => a + parseFloat(o.total_compra), 0);
            document.getElementById('kpiProducts').textContent = DB_PRODUCTOS.length;
            document.getElementById('kpiUsers').textContent = DB_USUARIOS.length;
            document.getElementById('kpiOrders').textContent = DB_PEDIDOS.length;
            document.getElementById('kpiRevenue').textContent = `$${revenue.toFixed(2)}`;

            const allRatings = DB_PRODUCTOS.flatMap(p => p.ratings || []);
            const avg = allRatings.length ? allRatings.reduce((a, r) => a + Number(r.calificacion), 0) / allRatings.length : 0;
            document.getElementById('avgRatingValue').textContent = avg.toFixed(1);
            document.getElementById('avgRatingBar').style.width = `${(avg / 5) * 100}%`;
            document.getElementById('commentCountText').textContent = `${DB_COMENTARIOS.length} comentarios`;

            const statusColor = { pendiente: 'bg-surface-container-highest/80 text-on-surface-variant', 'en camino': 'bg-secondary-container/80 text-on-secondary-container', entregado: 'bg-primary-fixed/80 text-on-primary-fixed' };
            const tbody = document.getElementById('recentOrdersBody');
            tbody.innerHTML = DB_PEDIDOS.slice(0, 8).map(o => `
        <tr class="table-row-hover transition-colors">
            <td class="px-gutter py-5 font-bold text-primary">#${o.id}</td>
            <td class="px-gutter py-5">${o.comprador_nombre} ${o.comprador_apellido}</td>
            <td class="px-gutter py-5"><span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase ${statusColor[o.estado_label] || statusColor.pendiente}">${o.estado_label}</span></td>
            <td class="px-gutter py-5 font-bold text-primary">$${parseFloat(o.total_compra).toFixed(2)}</td>
        </tr>
    `).join('') || '<tr><td class="px-gutter py-5 text-on-surface-variant" colspan="4">Sin pedidos aún.</td></tr>';
        }

        // BLOQUE ADMIN: USUARIOS
        function renderAdminUsers() {
            const tbody = document.getElementById('usersBody');
            tbody.innerHTML = DB_USUARIOS.map(u => `
        <tr class="table-row-hover transition-colors">
            <td class="px-gutter py-5 font-bold text-on-surface">${u.nombre} ${u.apellido}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${u.correo}</td>
            <td class="px-gutter py-5"><span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase bg-primary-fixed/40 text-on-primary-fixed-variant">${u.nom_rol}</span></td>
            <td class="px-gutter py-5 text-on-surface-variant">${u.telefono || '—'}</td>
        </tr>
    `).join('') || '<tr><td class="px-gutter py-5 text-on-surface-variant" colspan="4">No hay usuarios registrados.</td></tr>';
        }

        // BLOQUE ADMIN: PRODUCTOS
        function renderAdminProducts() {
            const tbody = document.getElementById('productsAdminBody');
            tbody.innerHTML = DB_PRODUCTOS.map(p => `
        <tr class="table-row-hover transition-colors">
            <td class="px-gutter py-5 font-bold text-on-surface">${p.nombre}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${p.nom_productor}</td>
            <td class="px-gutter py-5 font-bold text-primary">$${parseFloat(p.precio).toFixed(2)}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${p.promedio} ★ (${p.ratings.length})</td>
            <td class="px-gutter py-5"><span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase ${Number(p.estado) === 1 ? 'bg-primary-fixed/60 text-on-primary-fixed' : 'bg-error-container text-error'}">${Number(p.estado) === 1 ? 'activo' : 'bajado'}</span></td>
            <td class="px-gutter py-5 text-center flex gap-2 justify-center">
                <button class="px-3 py-2 rounded-full text-label-sm font-bold bg-surface-container-high text-on-surface" onclick="toggleProductStatus(${p.id}, ${Number(p.estado)})">${Number(p.estado) === 1 ? 'Bajar' : 'Activar'}</button>
                <button class="px-3 py-2 rounded-full text-label-sm font-bold bg-error-container text-error" onclick="deleteProductAdmin(${p.id})">Eliminar</button>
            </td>
        </tr>`).join('') || '<tr><td class="px-gutter py-5 text-on-surface-variant" colspan="6">No hay productos registrados.</td></tr>';
        }
        async function toggleProductStatus(id, estadoActual) {
            const nuevoEstado = estadoActual === 1 ? 0 : 1;
            const body = new URLSearchParams({ accion: 'toggle_producto', id, estado: nuevoEstado });
            await fetch('panel.php', { method: 'POST', body });
            location.reload();
        }
        async function deleteProductAdmin(id) {
            if (!confirm('¿Eliminar este producto de la plataforma?')) return;
            const body = new URLSearchParams({ accion: 'eliminar_producto', id });
            await fetch('panel.php', { method: 'POST', body });
            location.reload();
        }

        // BLOQUE ADMIN: COMENTARIOS
        function renderAdminComments() {
            const list = document.getElementById('commentsAdminList');
            list.innerHTML = DB_COMENTARIOS.map(c => `
        <div class="bg-white rounded-xl p-4 border border-outline-variant/30 flex justify-between items-start gap-4">
            <div>
                <p class="font-bold text-on-surface">${c.consumidor} <span class="text-label-sm text-on-surface-variant font-normal">sobre "${c.producto}" · ${c.calificacion} ★</span></p>
                <p class="text-on-surface-variant">${c.comentario}</p>
            </div>
            <button class="px-3 py-2 rounded-full text-label-sm font-bold bg-error-container text-error whitespace-nowrap" onclick="deleteComment(${c.id})">Eliminar</button>
        </div>
    `).join('') || '<p class="text-on-surface-variant">No hay comentarios registrados.</p>';
        }
        async function deleteComment(id) {
            if (!confirm('¿Eliminar este comentario?')) return;
            const body = new URLSearchParams({ accion: 'eliminar_comentario', id });
            await fetch('panel.php', { method: 'POST', body });
            location.reload();
        }

        // BLOQUE ADMIN: LOGISTICA
        function renderAdminLogistics() {
            const list = document.getElementById('logisticaAdminList');
            list.innerHTML = DB_PEDIDOS.map(o => `
        <div class="bg-white rounded-xl p-4 border border-outline-variant/30 flex justify-between items-center flex-wrap gap-2">
            <div>
                <p class="font-bold text-primary">#${o.id} · ${o.comprador_nombre}</p>
                <p class="text-label-sm text-on-surface-variant">${o.repartidor_nombre ? 'Repartidor: ' + o.repartidor_nombre : 'Sin asignar'}</p>
            </div>
            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase bg-surface-container-high text-on-surface-variant">${o.estado_label}</span>
        </div>
    `).join('') || '<p class="text-on-surface-variant">No hay entregas registradas.</p>';
        }

        // BLOQUE REPARTIDOR: DISPONIBLES
        function renderAvailableDeliveries() {
            const pending = DB_PEDIDOS.filter(o => Number(o.estado) === 0 && !o.id_repartidor);
            const container = document.getElementById('availableDeliveriesList');
            const noAvailable = document.getElementById('noAvailable');
            if (pending.length === 0) { container.innerHTML = ''; noAvailable.classList.remove('hidden'); return; }
            noAvailable.classList.add('hidden');
            container.innerHTML = pending.map(o => {
                const itemsSummary = o.items.map(i => `${i.cantidad}x ${i.producto_nombre}`).join(', ');
                return `
        <div class="glass-card border-l-4 border-l-secondary p-gutter rounded-[28px] shadow-forest hover:shadow-forest-active transition-all">
            <div class="flex justify-between items-start mb-6">
                <div>
                    <span class="text-[10px] font-bold text-on-secondary-container bg-secondary-fixed px-3 py-1 rounded-full uppercase tracking-widest">Pedido</span>
                    <h4 class="font-headline-sm mt-3 text-[20px]">#${o.id}</h4>
                </div>
                <div class="text-right">
                    <span class="block text-label-sm text-on-surface-variant mb-1">Pago</span>
                    <span class="font-bold text-primary text-headline-sm">$${parseFloat(o.total_compra).toFixed(2)}</span>
                </div>
            </div>
            <div class="space-y-4 mb-8">
                <div class="flex items-start gap-4 text-on-surface-variant bg-surface-container-low/30 p-3 rounded-xl">
                    <span class="material-symbols-outlined text-primary mt-0.5">location_on</span>
                    <div><p class="font-label-md text-on-surface leading-tight">Destino</p><p class="text-[12px]">${o.comprador_nombre} (${o.comprador_correo}) · ${o.zona || 'Sin zona registrada'}</p></div>
                </div>
                <div class="flex items-center gap-4 text-on-surface-variant p-3">
                    <span class="material-symbols-outlined text-primary">inventory</span>
                    <span class="font-label-md">${itemsSummary}</span>
                </div>
            </div>
            <button class="w-full py-4 bg-primary text-white rounded-2xl font-label-md hover:shadow-lg hover:shadow-primary/20 active:scale-[0.98] transition-all flex items-center justify-center gap-2" onclick="assignDelivery(${o.id})">
                <span class="material-symbols-outlined">add_circle</span> Asignarme esta entrega
            </button>
        </div>`;
            }).join('');
        }
        async function assignDelivery(pedidoId) {
            const body = new URLSearchParams({ accion: 'asignar_entrega', id_pedido: pedidoId });
            const response = await fetch('panel.php', { method: 'POST', body });
            const data = await response.json();
            if (data.status === 'success') {
                location.reload();
                return;
            }
            alert(data.message || 'No se pudo asignar la entrega.');
        }

        // BLOQUE REPARTIDOR: ACTIVA
        function renderActiveDelivery() {
            const active = DB_PEDIDOS.find(o => Number(o.id_repartidor) === SESSION.id && Number(o.estado) === 1);
            const container = document.getElementById('activeDeliveryContainer');
            if (!active) {
                container.innerHTML = `
        <div class="text-center py-12 px-6 bg-surface-container/30 rounded-[28px] border-2 border-dashed border-outline-variant">
            <span class="material-symbols-outlined text-outline text-[48px] mb-4">task</span>
            <p class="font-headline-sm text-outline-variant">Sin entregas activas</p>
            <p class="text-label-md text-on-surface-variant/60">Selecciona una del listado para comenzar.</p>
        </div>`;
                return;
            }
            const itemsSummary = active.items.map(i => `${i.cantidad}x ${i.producto_nombre}`).join(', ');
            container.innerHTML = `
        <div class="glass-card border-2 border-primary p-gutter rounded-[28px] shadow-forest-active relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4"><span class="px-3 py-1 rounded-full bg-primary text-white text-[10px] font-bold uppercase tracking-widest">En curso</span></div>
            <div class="flex items-center gap-4 mb-8">
                <div class="w-14 h-14 bg-primary-fixed/40 rounded-2xl flex items-center justify-center shadow-inner"><span class="material-symbols-outlined text-primary text-[32px]">directions_bike</span></div>
                <div><h4 class="font-bold text-primary text-[20px]">#${active.id}</h4><p class="text-label-md text-on-surface-variant">Cliente: ${active.comprador_nombre}</p></div>
            </div>
            <div class="bg-surface-container-low/30 p-5 rounded-2xl mb-4 border border-outline-variant/30">
                <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-2">Destino (entrega)</p>
                <p class="font-body-md font-bold text-primary">${active.comprador_nombre} — ${active.comprador_correo} · ${active.zona || 'Sin zona registrada'}</p>
            </div>
            <div class="bg-surface-container-low/30 p-5 rounded-2xl mb-8 border border-outline-variant/30">
                <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-2">Contenido del pedido</p>
                <p class="font-body-md font-bold text-primary">${itemsSummary}</p>
            </div>
            <button class="w-full py-3.5 bg-primary text-white rounded-2xl font-label-md shadow-lg shadow-primary/20 hover:opacity-90 transition-all flex items-center justify-center gap-2" onclick="confirmDelivery(${active.id})">
                <span class="material-symbols-outlined text-[20px]">check</span> Confirmar Entrega
            </button>
        </div>`;
        }
        async function confirmDelivery(pedidoId) {
            const body = new URLSearchParams({ accion: 'confirmar_entrega', id_pedido: pedidoId });
            const response = await fetch('panel.php', { method: 'POST', body });
            const data = await response.json();
            if (data.status === 'success') {
                location.reload();
                return;
            }
            alert(data.message || 'No se pudo completar la entrega.');
        }

        // BLOQUE REPARTIDOR: HISTORIAL
        function renderHistory() {
            const orders = DB_PEDIDOS.filter(o => Number(o.id_repartidor) === SESSION.id && Number(o.estado) === 2);
            const list = document.getElementById('historyList');
            list.innerHTML = orders.map(o => `
        <div class="bg-white rounded-xl p-4 border border-outline-variant/30 flex justify-between items-center">
            <div><p class="font-bold text-primary">#${o.id} · ${o.comprador_nombre}</p><p class="text-label-sm text-on-surface-variant">${o.fecha}</p></div>
            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase bg-primary-fixed/60 text-on-primary-fixed">Entregado</span>
        </div>
    `).join('') || '<p class="text-on-surface-variant">Aún no has completado entregas.</p>';
        }

        // BLOQUE DISTRIBUIDOR: DASHBOARD
        function renderDistribuidorDashboard() {
            const productosActivos = DB_PRODUCTOS.filter(p => Number(p.estado) === 1);
            const pedidosProceso = DB_PEDIDOS.filter(o => Number(o.estado) === 0 || Number(o.estado) === 1);
            const productores = new Set(productosActivos.map(p => p.nom_productor));
            const valorInventario = productosActivos.reduce((a, p) => a + (parseFloat(p.precio) * p.cantidad), 0);

            document.getElementById('kpiInventario').textContent = productosActivos.length;
            document.getElementById('kpiProductores').textContent = productores.size;
            document.getElementById('kpiPedidosProceso').textContent = pedidosProceso.length;
            document.getElementById('kpiValorInventario').textContent = `$${valorInventario.toFixed(2)}`;

            const statusColor = { pendiente: 'bg-surface-container-highest/80 text-on-surface-variant', 'en camino': 'bg-secondary-container/80 text-on-secondary-container' };
            const tbody = document.getElementById('distribuidorOrdersBody');
            tbody.innerHTML = pedidosProceso.slice(0, 8).map(o => `
        <tr class="table-row-hover transition-colors">
            <td class="px-gutter py-5 font-bold text-primary">#${o.id}</td>
            <td class="px-gutter py-5">${o.zona || '—'}</td>
            <td class="px-gutter py-5">${o.comprador_nombre}</td>
            <td class="px-gutter py-5"><span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase ${statusColor[o.estado_label] || statusColor.pendiente}">${o.estado_label}</span></td>
            <td class="px-gutter py-5 font-bold text-primary">$${parseFloat(o.total_compra).toFixed(2)}</td>
        </tr>`).join('') || '<tr><td class="px-gutter py-5 text-on-surface-variant" colspan="5">Sin pedidos en proceso.</td></tr>';
        }

        // BLOQUE DISTRIBUIDOR: INVENTARIO
        function renderInventario() {
            const productos = DB_PRODUCTOS.filter(p => Number(p.estado) === 1);
            const tbody = document.getElementById('inventarioBody');
            tbody.innerHTML = productos.map(p => `
        <tr class="table-row-hover transition-colors">
            <td class="px-gutter py-5 font-bold text-on-surface">${p.nombre}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${p.nom_productor}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${p.cantidad}</td>
            <td class="px-gutter py-5 font-bold text-primary">$${parseFloat(p.precio).toFixed(2)}</td>
            <td class="px-gutter py-5 font-bold text-primary">$${(parseFloat(p.precio) * p.cantidad).toFixed(2)}</td>
        </tr>
    `).join('') || '<tr><td class="px-gutter py-5 text-on-surface-variant" colspan="5">No hay inventario disponible.</td></tr>';
        }

        // BLOQUE DISTRIBUIDOR: PRODUCTORES
        function renderProductores() {
            const productos = DB_PRODUCTOS.filter(p => Number(p.estado) === 1);
            const byProducer = {};
            productos.forEach(p => {
                if (!byProducer[p.nom_productor]) byProducer[p.nom_productor] = { count: 0, unidades: 0 };
                byProducer[p.nom_productor].count++;
                byProducer[p.nom_productor].unidades += p.cantidad;
            });
            const tbody = document.getElementById('productoresBody');
            tbody.innerHTML = Object.entries(byProducer).map(([nombre, d]) => `
        <tr class="table-row-hover transition-colors">
            <td class="px-gutter py-5 font-bold text-on-surface">${nombre}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${d.count}</td>
            <td class="px-gutter py-5 text-on-surface-variant">${d.unidades}</td>
        </tr>
    `).join('') || '<tr><td class="px-gutter py-5 text-on-surface-variant" colspan="3">No hay productores con inventario activo.</td></tr>';
        }

        // BLOQUE DISTRIBUIDOR: PEDIDOS EN MOVIMIENTO
        function renderPedidosDistribuidor() {
            const orders = DB_PEDIDOS.filter(o => Number(o.estado) === 0 || Number(o.estado) === 1);
            const container = document.getElementById('pedidosDistribuidorList');
            const noPedidos = document.getElementById('noPedidosDistribuidor');
            if (orders.length === 0) { container.innerHTML = ''; noPedidos.classList.remove('hidden'); return; }
            noPedidos.classList.add('hidden');
            container.innerHTML = orders.map(o => {
                const itemsSummary = o.items.map(i => `${i.cantidad}x ${i.producto_nombre}`).join(', ');
                const statusStyle = o.estado_label === 'pendiente' ? 'bg-surface-container-highest text-on-surface-variant' : 'bg-secondary-container text-on-secondary-container';
                return `
        <div class="glass-card border-l-4 border-l-primary p-gutter rounded-[28px] shadow-forest">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <span class="text-[10px] font-bold text-on-secondary-container bg-secondary-fixed px-3 py-1 rounded-full uppercase tracking-widest">Pedido</span>
                    <h4 class="font-headline-sm mt-3 text-[20px] text-primary">#${o.id}</h4>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase ${statusStyle}">${o.estado_label}</span>
            </div>
            <div class="space-y-2 text-label-sm text-on-surface-variant">
                <p><span class="font-bold text-on-surface">Zona:</span> ${o.zona || '—'}</p>
                <p><span class="font-bold text-on-surface">Destino:</span> ${o.comprador_nombre}</p>
                <p><span class="font-bold text-on-surface">Contenido:</span> ${itemsSummary}</p>
                <p><span class="font-bold text-on-surface">Total:</span> $${parseFloat(o.total_compra).toFixed(2)}</p>
            </div>
        </div>`;
            }).join('');
        }

        window.onload = init;
    </script>
<?php if ($rolActual === 'consumidor'): ?>
    <?php $baseCarrito = ''; require __DIR__ . '/public/partials/carrito_drawer.php'; ?>
<?php endif; ?>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@2.0.4/dist/qrcode.min.js" integrity="sha384-o5vdFlIHJf1L/hUFEtj8tgNVtCT+02DKNT3MPA47wJ9Eo5HocC7qCL2YL+sWNsk8" crossorigin="anonymous"></script>
    <script src="js/dachi-ajustes.js?v=20261212e"></script>
</body>

</html>
