<?php
// Direccion de entrega y datos de pago guardados del consumidor (Configuracion).
// POST accion=obtener | guardar_direccion | datos_pago (op=guardar_cuenta|quitar_cuenta|guardar_yappy|quitar_yappy)
// CSRF y re-verificacion de acciones sensibles los aplica SecurityBootstrap.
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function cdResponder(int $c, array $d): void { http_response_code($c); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') cdResponder(405, ['status' => 'error', 'message' => 'Metodo no permitido']);
if (!isset($_SESSION['usuario']['id'])) cdResponder(401, ['status' => 'error', 'message' => 'Sesion requerida']);
if (strtolower((string) ($_SESSION['usuario']['nom_rol'] ?? '')) !== 'consumidor') cdResponder(403, ['status' => 'error', 'message' => 'Solo para consumidores']);

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Security/Cifrado.php';
require_once __DIR__ . '/../../app/Facades/SistemaDachiFacade.php';

$id = (int) $_SESSION['usuario']['id'];
$accion = (string) ($_POST['accion'] ?? '');
const CD_BANCOS = ['Banco Nacional de Panamá', 'Banistmo', 'Banco General', 'BAC Credomatic', 'Global Bank', 'Caja de Ahorros', 'Multibank', 'Scotiabank', 'Banesco', 'Credicorp Bank', 'St. Georges Bank', 'Otro'];
const CD_TIPOS = ['Ahorros', 'Corriente'];

function cdEstado(mysqli $conn, int $id): array
{
    $d = $conn->prepare('SELECT provincia, distrito, corregimiento, detalle, referencia FROM direccion WHERE id_usuario = ?');
    $d->bind_param('i', $id); $d->execute();
    $dir = $d->get_result()->fetch_assoc() ?: null; $d->close();
    $b = $conn->prepare('SELECT banco, tipo_cuenta, titular, cuenta_ultimos, yappy, tarjeta_titular, tarjeta_marca, tarjeta_ultimos, tarjeta_vence FROM datos_bancarios WHERE id_usuario = ?');
    $b->bind_param('i', $id); $b->execute();
    $ban = $b->get_result()->fetch_assoc() ?: []; $b->close();
    return [
        'status' => 'success',
        'direccion' => $dir,
        'cuenta' => !empty($ban['cuenta_ultimos']) ? ['banco' => $ban['banco'], 'tipo' => $ban['tipo_cuenta'], 'titular' => $ban['titular'], 'ultimos' => $ban['cuenta_ultimos']] : null,
        'yappy' => $ban['yappy'] ?? null,
        'tarjeta' => !empty($ban['tarjeta_ultimos']) ? ['titular' => $ban['tarjeta_titular'], 'marca' => $ban['tarjeta_marca'], 'ultimos' => $ban['tarjeta_ultimos'], 'vence' => $ban['tarjeta_vence']] : null,
        'bancos' => CD_BANCOS,
    ];
}

switch ($accion) {
    case 'obtener':
        cdResponder(200, cdEstado($conn, $id));

    case 'guardar_direccion':
        $p = trim((string) ($_POST['provincia'] ?? ''));
        $dt = trim((string) ($_POST['distrito'] ?? ''));
        $c = trim((string) ($_POST['corregimiento'] ?? ''));
        $detalle = trim((string) ($_POST['detalle'] ?? ''));
        $ref = trim((string) ($_POST['referencia'] ?? ''));
        $g = $conn->prepare('SELECT 1 FROM corregimiento c JOIN provincia p ON p.codigo_provincia = c.codigo_provincia JOIN distrito d ON d.codigo_provincia = c.codigo_provincia AND d.codigo_distrito = c.codigo_distrito WHERE p.nombre_provincia = ? AND d.nombre_distrito = ? AND c.nombre_corregimiento = ? LIMIT 1');
        $g->bind_param('sss', $p, $dt, $c); $g->execute();
        $ok = $g->get_result()->num_rows > 0; $g->close();
        if (!$ok) cdResponder(422, ['status' => 'error', 'message' => 'Elige la provincia, el distrito y el corregimiento de las listas.']);
        $r = (new SistemaDachiFacade($conn))->guardarDireccionEntrega($id, $p, $dt, $c, $detalle, $ref);
        if (($r['status'] ?? '') !== 'success') cdResponder(422, ['status' => 'error', 'message' => $r['message'] ?? 'No pudimos guardar la direccion.']);
        cdResponder(200, cdEstado($conn, $id) + ['message' => 'Dirección guardada.']);

    case 'datos_pago':
        $op = (string) ($_POST['op'] ?? '');
        $conn->query('INSERT IGNORE INTO datos_bancarios (id_usuario) VALUES (' . $id . ')');
        if ($op === 'guardar_cuenta') {
            $banco = trim((string) ($_POST['banco'] ?? ''));
            $tipo = trim((string) ($_POST['tipo'] ?? ''));
            $titular = trim((string) ($_POST['titular'] ?? ''));
            $num = preg_replace('/[\s-]/', '', (string) ($_POST['cuenta'] ?? ''));
            if (!in_array($banco, CD_BANCOS, true)) cdResponder(422, ['status' => 'error', 'message' => 'Elige un banco de la lista.']);
            if (!in_array($tipo, CD_TIPOS, true)) cdResponder(422, ['status' => 'error', 'message' => 'Elige el tipo de cuenta.']);
            if (!preg_match('/^[\p{L}][\p{L} .\'-]{2,79}$/u', $titular)) cdResponder(422, ['status' => 'error', 'message' => 'Escribe el nombre del titular (solo letras, mínimo 3).']);
            if (!preg_match('/^\d{6,20}$/', $num)) cdResponder(422, ['status' => 'error', 'message' => 'El número de cuenta debe tener entre 6 y 20 dígitos.']);
            $cif = Cifrado::cifrar($num); $ult = substr($num, -4);
            $s = $conn->prepare('UPDATE datos_bancarios SET banco=?, tipo_cuenta=?, titular=?, cuenta_cifrada=?, cuenta_ultimos=? WHERE id_usuario=?');
            $s->bind_param('sssssi', $banco, $tipo, $titular, $cif, $ult, $id); $s->execute(); $s->close();
            $msg = 'Cuenta bancaria guardada.';
        } elseif ($op === 'quitar_cuenta') {
            $conn->query('UPDATE datos_bancarios SET banco=NULL, tipo_cuenta=NULL, titular=NULL, cuenta_cifrada=NULL, cuenta_ultimos=NULL WHERE id_usuario=' . $id);
            $msg = 'Cuenta bancaria eliminada.';
        } elseif ($op === 'guardar_yappy') {
            $tel = preg_replace('/\D/', '', (string) ($_POST['yappy'] ?? ''));
            if (!preg_match('/^[67]\d{7}$/', $tel)) cdResponder(422, ['status' => 'error', 'message' => 'Escribe un número Yappy de 8 dígitos que empiece con 6 o 7.']);
            $s = $conn->prepare('UPDATE datos_bancarios SET yappy=? WHERE id_usuario=?');
            $s->bind_param('si', $tel, $id); $s->execute(); $s->close();
            $msg = 'Número Yappy guardado.';
        } elseif ($op === 'guardar_tarjeta') {
            // Solo se guarda titular, marca, ultimos 4 y vencimiento. El numero completo y el CVV se descartan.
            $titular = mb_strtoupper(trim((string) ($_POST['titular'] ?? '')));
            $num = preg_replace('/\D/', '', (string) ($_POST['numero'] ?? ''));
            $venc = trim((string) ($_POST['vence'] ?? ''));
            if (!preg_match('/^[\p{L}][\p{L} .\'-]{2,79}$/u', $titular)) cdResponder(422, ['status' => 'error', 'message' => 'Escribe el nombre del titular como aparece en la tarjeta.']);
            $marca = preg_match('/^4/', $num) ? 'Visa' : (preg_match('/^(5[1-5]|2(2[2-9][1-9]|2[3-9]|[3-6]|7[01]|720))/', $num) ? 'Mastercard' : '');
            if ($marca === '') cdResponder(422, ['status' => 'error', 'message' => 'Solo aceptamos tarjetas Visa o Mastercard.']);
            $suma = 0; $alt = false;
            for ($i = strlen($num) - 1; $i >= 0; $i--) { $d = (int) $num[$i]; if ($alt) { $d *= 2; if ($d > 9) $d -= 9; } $suma += $d; $alt = !$alt; }
            if (strlen($num) !== 16 || $suma % 10 !== 0) cdResponder(422, ['status' => 'error', 'message' => 'El número de tarjeta no es válido.']);
            if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $venc, $mv) || (2000 + (int) $mv[2]) * 12 + (int) $mv[1] < (int) date('Y') * 12 + (int) date('n')) cdResponder(422, ['status' => 'error', 'message' => 'La fecha de vencimiento no es válida o la tarjeta está vencida.']);
            $ult = substr($num, -4);
            $s = $conn->prepare('UPDATE datos_bancarios SET tarjeta_titular=?, tarjeta_marca=?, tarjeta_ultimos=?, tarjeta_vence=? WHERE id_usuario=?');
            $s->bind_param('ssssi', $titular, $marca, $ult, $venc, $id); $s->execute(); $s->close();
            $msg = 'Tarjeta guardada.';
        } elseif ($op === 'quitar_tarjeta') {
            $conn->query('UPDATE datos_bancarios SET tarjeta_titular=NULL, tarjeta_marca=NULL, tarjeta_ultimos=NULL, tarjeta_vence=NULL WHERE id_usuario=' . $id);
            $msg = 'Tarjeta eliminada.';
        } elseif ($op === 'quitar_yappy') {
            $conn->query('UPDATE datos_bancarios SET yappy=NULL WHERE id_usuario=' . $id);
            $msg = 'Número Yappy eliminado.';
        } else {
            cdResponder(400, ['status' => 'error', 'message' => 'Operacion no valida']);
        }
        cdResponder(200, cdEstado($conn, $id) + ['message' => $msg]);

    default:
        cdResponder(400, ['status' => 'error', 'message' => 'Accion no valida']);
}
