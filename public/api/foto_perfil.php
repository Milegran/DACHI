<?php
// ============================================================
// API de foto de perfil (JSON). Sirve a consumidor, productor y
// demas roles autenticados.
//
// POST accion=subir   + archivo "foto" (JPG, PNG o WebP, max 2 MB)
// POST accion=quitar  (borra la foto y vuelve a la inicial)
//
// El token CSRF lo valida SecurityBootstrap::sessionStart() en
// cada POST (js/dachi-csrf.js lo adjunta a fetch automaticamente).
// ============================================================

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function fotoPerfilResponder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    fotoPerfilResponder(405, ['status' => 'error', 'message' => 'Metodo no permitido']);
}
if (!isset($_SESSION['usuario']['id'])) {
    fotoPerfilResponder(401, ['status' => 'error', 'message' => 'Sesion requerida']);
}

require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Helpers/FotoPerfilHelper.php';

$idUsuario = (int) $_SESSION['usuario']['id'];
$accion = (string) ($_POST['accion'] ?? '');
$carpeta = __DIR__ . '/../../' . FotoPerfilHelper::CARPETA;

$rutaActual = '';
$stmt = $conn->prepare('SELECT foto_perfil FROM usuarios WHERE id = ?');
$stmt->bind_param('i', $idUsuario);
$stmt->execute();
$fila = $stmt->get_result()->fetch_assoc();
$stmt->close();
if ($fila === null) {
    fotoPerfilResponder(404, ['status' => 'error', 'message' => 'Usuario no encontrado']);
}
$rutaActual = FotoPerfilHelper::sanear((string) ($fila['foto_perfil'] ?? ''));

function fotoPerfilBorrarArchivo(string $ruta): void
{
    if ($ruta === '') {
        return;
    }
    $archivo = __DIR__ . '/../../' . $ruta;
    if (is_file($archivo)) {
        @unlink($archivo);
    }
}

function fotoPerfilGuardar(mysqli $conn, int $idUsuario, ?string $ruta): void
{
    $stmt = $conn->prepare('UPDATE usuarios SET foto_perfil = ? WHERE id = ?');
    $stmt->bind_param('si', $ruta, $idUsuario);
    $stmt->execute();
    $stmt->close();
    $_SESSION['usuario']['foto_perfil'] = $ruta ?? '';
}

if ($accion === 'quitar') {
    fotoPerfilGuardar($conn, $idUsuario, null);
    fotoPerfilBorrarArchivo($rutaActual);
    fotoPerfilResponder(200, ['status' => 'success', 'url' => '', 'message' => 'Foto eliminada']);
}

if ($accion !== 'subir') {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'Accion no valida']);
}

$archivo = $_FILES['foto'] ?? null;
if (!$archivo || ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'Selecciona una imagen']);
}
if (($archivo['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_INI_SIZE || ($archivo['error'] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_FORM_SIZE) {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'La imagen no puede superar los 2 MB']);
}
if ($archivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($archivo['tmp_name'])) {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'No se pudo recibir la imagen']);
}
if ($archivo['size'] > 2 * 1024 * 1024) {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'La imagen no puede superar los 2 MB']);
}

// Se comprueba el contenido real, no la extension. SVG no se acepta.
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
$extensiones = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
if (!isset($extensiones[$mime])) {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'Formato no valido. Usa JPG, PNG o WebP']);
}
$info = @getimagesize($archivo['tmp_name']);
if ($info === false || $info[0] < 64 || $info[1] < 64 || $info[0] > 6000 || $info[1] > 6000) {
    fotoPerfilResponder(422, ['status' => 'error', 'message' => 'La imagen debe medir entre 64 px y 6000 px por lado']);
}

if (!is_dir($carpeta) && !@mkdir($carpeta, 0755, true)) {
    fotoPerfilResponder(500, ['status' => 'error', 'message' => 'No se pudo guardar la imagen']);
}

$nombre = 'u' . $idUsuario . '_' . bin2hex(random_bytes(6)) . '.' . $extensiones[$mime];
if (!move_uploaded_file($archivo['tmp_name'], $carpeta . $nombre)) {
    fotoPerfilResponder(500, ['status' => 'error', 'message' => 'No se pudo guardar la imagen']);
}

$nuevaRuta = FotoPerfilHelper::CARPETA . $nombre;
fotoPerfilGuardar($conn, $idUsuario, $nuevaRuta);
fotoPerfilBorrarArchivo($rutaActual);

fotoPerfilResponder(200, ['status' => 'success', 'ruta' => $nuevaRuta, 'message' => 'Foto actualizada']);
