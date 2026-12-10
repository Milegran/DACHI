<?php
// ============================================================
// API de cuenta (JSON) para el modal de Configuracion.
// Sirve a cualquier rol autenticado; panel.php (consumidor/productor/
// logistico) expone las mismas acciones, pero el administrador no puede
// entrar alli, por eso existe este punto de entrada comun.
//
// POST accion=guardar_perfil | reauth | cambiar_contrasena |
//                mfa_estado | listar_sesiones | cerrar_sesion_dispositivos
//
// El token CSRF y la re-verificacion de acciones sensibles los aplica
// SecurityBootstrap::sessionStart() (js/dachi-csrf.js adjunta el token).
// ============================================================

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function cuentaResponder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    cuentaResponder(405, ['status' => 'error', 'message' => 'Metodo no permitido']);
}
if (!isset($_SESSION['usuario']['id'])) {
    cuentaResponder(401, ['status' => 'error', 'message' => 'Sesion requerida']);
}

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Repositories/SecurityRepository.php';
require_once __DIR__ . '/../../app/Security/Notificador.php';
require_once __DIR__ . '/../../app/Security/MfaService.php';
require_once __DIR__ . '/../../app/Security/Totp.php';
require_once __DIR__ . '/../../app/Validators/AuthValidator.php';

$usuario = $_SESSION['usuario'];
$idUsuario = (int) $usuario['id'];
$rol = strtolower(trim((string) ($usuario['nom_rol'] ?? '')));
$rol = $rol === 'administrador' ? 'admin' : $rol;
$accion = (string) ($_POST['accion'] ?? '');

$hashContrasena = static function () use ($conn, $idUsuario): string {
    $stmt = $conn->prepare('SELECT `contraseña` FROM usuarios WHERE id = ?');
    $stmt->bind_param('i', $idUsuario);
    $stmt->execute();
    $hash = (string) ($stmt->get_result()->fetch_column() ?? '');
    $stmt->close();
    return $hash;
};

switch ($accion) {
    case 'guardar_perfil':
        $perfil = Validador::perfil($_POST);
        if (!$perfil['ok']) {
            cuentaResponder(422, ['status' => 'error', 'message' => $perfil['error']]);
        }
        ['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono] = $perfil['datos'];
        $stmt = $conn->prepare('UPDATE usuarios SET nombre=?, apellido=?, telefono=? WHERE id=?');
        $stmt->bind_param('sssi', $nombre, $apellido, $telefono, $idUsuario);
        $stmt->execute();
        $stmt->close();
        $_SESSION['usuario']['nombre'] = $nombre;
        $_SESSION['usuario']['apellido'] = $apellido;
        $_SESSION['usuario']['telefono'] = $telefono;
        cuentaResponder(200, ['status' => 'success', 'message' => 'ok']);

    case 'reauth':
        $hash = $hashContrasena();
        if ($hash !== '' && password_verify((string) ($_POST['contrasena'] ?? ''), $hash)) {
            SecuritySession::marcarReautenticado();
            cuentaResponder(200, ['status' => 'success']);
        }
        cuentaResponder(401, ['status' => 'error', 'message' => 'Contraseña incorrecta']);

    case 'cambiar_contrasena':
        $actual = (string) ($_POST['actual'] ?? '');
        $nueva = (string) ($_POST['nueva'] ?? '');
        $hashActual = $hashContrasena();
        if ($hashActual === '' || !password_verify($actual, $hashActual)) {
            cuentaResponder(422, ['status' => 'error', 'message' => 'La contraseña actual no es correcta']);
        }
        if (!(new AuthValidator())->contrasenaValida($nueva)) {
            cuentaResponder(422, ['status' => 'error', 'message' => 'La nueva contraseña debe tener 8 caracteres o más, mayúscula, minúscula, número y un símbolo (!@#$%&*_-)']);
        }
        if (password_verify($nueva, $hashActual)) {
            cuentaResponder(422, ['status' => 'error', 'message' => 'La nueva contraseña debe ser distinta a la actual']);
        }
        $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE usuarios SET `contraseña` = ?, contrasena_cambiada_en = NOW() WHERE id = ?');
        $stmt->bind_param('si', $nuevoHash, $idUsuario);
        $stmt->execute();
        $stmt->close();
        SecuritySession::cerrarOtrasSesiones();
        try {
            (new SecurityRepository())->eventoRegistrar($idUsuario, 'contrasena_cambiada', 'Cambio desde Configuracion | ' . SecuritySession::detectarDispositivo());
            Notificador::notificarCambioContrasena((string) ($usuario['correo'] ?? ''), (string) ($_SERVER['REMOTE_ADDR'] ?? ''), SecuritySession::detectarDispositivo());
        } catch (\Throwable $e) {
            // El aviso por correo es best-effort.
        }
        cuentaResponder(200, ['status' => 'success', 'message' => 'Contraseña actualizada. Cerramos tu sesión en los demás dispositivos.']);

    case 'mfa_estado':
        $mfa = new MfaService();
        $activo = $mfa->estaHabilitado($idUsuario);
        $resp = [
            'status' => 'success',
            'habilitado' => $activo,
            'obligatorio' => MfaService::rolObligatorio($rol),
            'restantes' => $activo ? $mfa->codigosRestantes($idUsuario) : 0,
        ];
        if (!$activo) {
            $secreto = $mfa->secretoEnrolamiento();
            $resp['secreto'] = $secreto;
            $resp['uri'] = Totp::uri($secreto, (string) ($usuario['correo'] ?? 'usuario'));
        }
        cuentaResponder(200, $resp);

    case 'listar_sesiones':
        $sesiones = [];
        try {
            $repo = new SecurityRepository();
            $filaActual = $repo->sesionActivaBuscar(hash('sha256', session_id()));
            $idActual = $filaActual !== null ? (int) $filaActual['id'] : 0;
            foreach ($repo->sesionesActivasPorUsuario($idUsuario) as $fila) {
                if ((int) $fila['revocada'] === 1 || strtotime((string) $fila['expira_en']) < time()) {
                    continue;
                }
                $sesiones[] = [
                    'dispositivo' => (string) $fila['dispositivo'],
                    // IP parcial: basta para reconocer la conexion sin exponerla completa.
                    'ip' => preg_replace('/\.\d+$/', '.***', (string) $fila['ip']) ?? '',
                    'ultima' => (string) $fila['ultima_actividad'],
                    'actual' => (int) $fila['id'] === $idActual,
                ];
            }
        } catch (\Throwable $e) {
            $sesiones = [];
        }
        cuentaResponder(200, ['status' => 'success', 'sesiones' => array_slice($sesiones, 0, 10)]);

    case 'cerrar_sesion_dispositivos':
        SecuritySession::cerrarOtrasSesiones();
        cuentaResponder(200, ['status' => 'success']);

    default:
        cuentaResponder(400, ['status' => 'error', 'message' => 'Accion no reconocida']);
}
