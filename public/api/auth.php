<?php
// ============================================================
// API de Autenticación DACHI (JSON) - Fase 6
//
// Punto único de orquestación de login, registro y recuperación
// de contraseña. Reemplaza el bloque POST que vivía en index.php,
// reutilizando intactos AuthController / SistemaDachiFacade y todas
// las capas de seguridad (Bootstrap, Csrf, LoginProtector,
// RememberMe, SecuritySession, SecurityRepository).
//
// Acciones: login, registro, recuperar_solicitud, recuperar_confirmacion
// ============================================================

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

header('Content-Type: application/json');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
    exit();
}

$accion = (string) ($_POST['accion'] ?? '');
if ($accion === '') {
    http_response_code(422);
    echo json_encode(['status' => 'error', 'message' => 'Acción requerida']);
    exit();
}

// Fase 4 - CSRF obligatorio en toda accion de este endpoint.
$bloqueoCsrf = SecurityBootstrap::protegerPost();
if ($bloqueoCsrf !== null) {
    echo json_encode($bloqueoCsrf);
    exit();
}

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Controllers/AuthController.php';
require_once __DIR__ . '/../../app/Security/LoginProtector.php';

$config = SecurityBootstrap::config();

// ---------------------------------------------------------------
// Turnstile (CAPTCHA adaptativo). Solo verifica si hay secret_key
// configurada (producción); en local se ignora y el flujo continúa.
// ---------------------------------------------------------------
$errorCaptcha = null;
$secretKey = (string) ($config['captcha']['secret_key'] ?? '');
if ($secretKey !== '') {
    $tokenTurnstile = (string) ($_POST['cf-turnstile-response'] ?? '');
    if ($tokenTurnstile === '') {
        $errorCaptcha = [
            'status' => 'error',
            'message' => 'Verificación de seguridad requerida. Marca el recuadro y vuelve a intentar.',
            'captcha' => true,
        ];
    } else {
        $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_POSTFIELDS => http_build_query([
                'secret' => $secretKey,
                'response' => $tokenTurnstile,
                'remoteip' => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ]),
        ]);
        $curlResponse = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $verificado = false;
        if ($httpCode === 200 && is_string($curlResponse)) {
            $datos = json_decode($curlResponse, true);
            $verificado = is_array($datos) && !empty($datos['success']);
        }

        if (!$verificado) {
            $errorCaptcha = [
                'status' => 'error',
                'message' => 'No pudimos validar la verificación. Intenta de nuevo.',
                'captcha' => true,
            ];
        }
    }
}

$controller = new AuthController(new SistemaDachiFacade($conn));
$respuesta = null;
$previo = null;

// Subida opcional de fotos de los productos del productor (hasta 3).
// Se leen los bytes y se guardan temporalmente en la $_SESSION para
// insertarlos como BLOB despues de crear el usuario.
if ($accion === 'registro_productor') {
    $productos = $_POST['productos'] ?? [];
    if (!is_array($productos)) {
        $productos = [];
    }
    $fotosTemporales = [];
    foreach ($productos as $i => $producto) {
        $archivo = $_FILES['producto_imagen_' . $i] ?? null;
        if (is_array($archivo) && ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (!is_array($archivo) || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $conn->close();
            echo json_encode(['status' => 'error', 'message' => "No se pudo subir la foto del producto " . ($i + 1)]);
            exit();
        }
        $ok = false;
        $extension = strtolower(pathinfo((string) ($archivo['name'] ?? ''), PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($extension, $permitidas, true) && ($archivo['size'] ?? 0) <= 2 * 1024 * 1024) {
            $bytes = @file_get_contents($archivo['tmp_name']);
            if ($bytes !== false) {
                $mime = mime_content_type($archivo['tmp_name']) ?: 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
                $fotosTemporales[$i] = [
                    'bytes'  => $bytes,
                    'mime'   => $mime,
                    'nombre' => (string) ($archivo['name'] ?? ''),
                    'tamano' => strlen($bytes),
                ];
                $productos[$i]['imagen'] = '__blob_' . $i;
                $ok = true;
            }
        }
        if (!$ok) {
            $conn->close();
            echo json_encode(['status' => 'error', 'message' => "La foto del producto " . ($i + 1) . " debe ser JPG, PNG o WEBP de hasta 2 MB"]);
            exit();
        }
    }
    if (!empty($fotosTemporales)) {
        $_SESSION['registro_fotos_temp'] = $fotosTemporales;
    }
    $_POST['productos'] = $productos;
}

require_once __DIR__ . '/../../app/Security/MfaService.php';

// ---------------------------------------------------------------
// MFA - Segundo paso del login: valida el codigo TOTP/respaldo del
// login que quedo pendiente y solo entonces crea la sesion.
// ---------------------------------------------------------------
if ($accion === 'mfa_verificar') {
    $resultadoMfa = (new MfaService($conn))->completarPendiente((string) ($_POST['codigo'] ?? ''));
    if ($resultadoMfa['status'] !== 'success') {
        http_response_code($resultadoMfa['reiniciar'] ? 401 : 422);
        echo json_encode($resultadoMfa);
        $conn->close();
        exit();
    }

    $respuesta = $controller->startSession(
        ['status' => 'success', 'usuario' => $resultadoMfa['usuario']],
        $_SESSION
    );
    $_SESSION['usuario']['mfa'] = true;
    if ($resultadoMfa['recordar'] && !empty($_SESSION['usuario']['id'])) {
        (new RememberMe())->emitir((int) $_SESSION['usuario']['id']);
    }
    if (!empty($_SESSION['usuario']['id'])) {
        SecuritySession::registrarLoginNuevoDispositivo(
            (int) $_SESSION['usuario']['id'],
            (string) $_SESSION['usuario']['correo']
        );
    }
    echo json_encode($respuesta);
    $conn->close();
    exit();
}

if ($accion === 'login') {
    if ($errorCaptcha !== null) {
        $conn->close();
        echo json_encode($errorCaptcha);
        exit();
    }

    // Fase 2 - Proteccion de login: bloqueo/captcha antes de gastar trabajo.
    $previo = (new LoginProtector())->revisarAntes(trim($_POST['correo'] ?? ''));
    if (!$previo['permitido']) {
        $conn->close();
        echo json_encode([
            'status' => 'error',
            'message' => $previo['message'],
            'captcha' => true,
            'retry_after' => $previo['retry_after'],
        ]);
        exit();
    }

    $respuesta = $controller->handle($_POST);
    $respuesta = (new LoginProtector())->procesarResultado($respuesta, trim($_POST['correo'] ?? ''));
    if (!empty($previo['captcha'])) {
        $respuesta['captcha'] = true;
    }

    // MFA: con la contrasena correcta, si el usuario tiene el segundo
    // factor activo NO se crea la sesion todavia.
    $idLogin = (int) ($respuesta['usuario']['id'] ?? 0);
    if (($respuesta['status'] ?? '') === 'success' && $idLogin > 0
        && (new MfaService($conn))->estaHabilitado($idLogin)) {
        MfaService::iniciarPendiente($respuesta['usuario'], !empty($_POST['recordar']), 'password');
        echo json_encode([
            'status' => 'mfa',
            'message' => 'Ingresa el codigo de 6 digitos de tu app autenticadora.',
        ]);
        $conn->close();
        exit();
    }
} else {
    if ($errorCaptcha !== null) {
        $conn->close();
        echo json_encode($errorCaptcha);
        exit();
    }
    $respuesta = $controller->handle($_POST);
}

if (in_array($accion, ['login', 'registro', 'registro_productor'], true)) {
    $respuesta = $controller->startSession($respuesta, $_SESSION);
    if (($respuesta['status'] ?? '') === 'success' && !empty($_SESSION['usuario'])) {
        $_SESSION['usuario']['mfa'] = false;
        // Roles con MFA obligatorio van primero a activarlo.
        if (MfaService::rolObligatorio((string) ($_SESSION['usuario']['nom_rol'] ?? ''))) {
            $respuesta['redirect'] = 'public/seguridad.php?obligatorio=1';
        }
    }

    // Fase 3 - "Recordarme": tras autenticación exitosa con la casilla marcada.
    if (($respuesta['status'] ?? '') === 'success'
        && !empty($_POST['recordar'])
        && !empty($_SESSION['usuario']['id'])) {
        (new RememberMe())->emitir((int) $_SESSION['usuario']['id']);
    }

    // Fase 5 - Dispositivo nuevo: registrar IP/navegador y notificar (solo login).
    if ($accion === 'login'
        && ($respuesta['status'] ?? '') === 'success'
        && !empty($_SESSION['usuario']['id'])) {
        SecuritySession::registrarLoginNuevoDispositivo(
            (int) $_SESSION['usuario']['id'],
            (string) $_SESSION['usuario']['correo']
        );
    }
}

// Fase 5 - Cambio de contrasena via recuperación: revoca sesiones/tokens,
// marca el cambio, audita y notifica al usuario.
if ($accion === 'recuperar_confirmacion' && ($respuesta['status'] ?? '') === 'success') {
    $correoRecuperado = trim((string) ($_POST['correo'] ?? ''));
    $idRecuperado = (new SecurityRepository())->usuarioIdPorCorreo($correoRecuperado);
    if ($idRecuperado !== null) {
        SecuritySession::despuesCambioContrasena($idRecuperado, $correoRecuperado);
    }
}

echo json_encode($respuesta);
$conn->close();
exit();