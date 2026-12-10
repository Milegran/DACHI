<?php
/**
 * Endpoint para servir imagenes de productos de productores (BLOB desde MySQL).
 *
 * Uso:
 *   imagen_productor.php?id=123        → imagen principal
 *   imagen_productor.php?pid=45&o=0    → imagen por producto + orden
 *
 * Cache-Control: 5 min + revalidacion. ETag basado en id y contenido.
 */

require_once __DIR__ . '/../conexion.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$productoId = isset($_GET['pid']) ? (int) $_GET['pid'] : 0;
$orden = isset($_GET['o']) ? (int) $_GET['o'] : 0;

if ($id > 0) {
    $stmt = $conn->prepare("SELECT imagen, tipo_mime FROM imagenes_prod_productores WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $fila = $res->fetch_assoc();
    $stmt->close();

    if ($fila === null || empty($fila['imagen'])) {
        http_response_code(404);
        exit;
    }
} elseif ($productoId > 0) {
    $stmt = $conn->prepare(
        "SELECT imagen, tipo_mime
         FROM imagenes_prod_productores
         WHERE id_producto = ? AND es_principal = 1
         LIMIT 1"
    );
    $stmt->bind_param('i', $productoId);
    $stmt->execute();
    $res = $stmt->get_result();
    $fila = $res->fetch_assoc();
    $stmt->close();

    if ($fila === null || empty($fila['imagen'])) {
        http_response_code(404);
        exit;
    }
} else {
    http_response_code(400);
    exit;
}

$mimeType = $fila['tipo_mime'] ?: 'image/jpeg';
// El ETag depende del contenido: si se cambia la foto de un producto, los navegadores
// la revalidan y reciben la nueva en lugar de seguir con la copia anterior.
$etag = '"' . md5(($id > 0 ? $id : $productoId) . ':' . md5($fila['imagen'])) . '"';

header('Content-Type: ' . $mimeType);
// Se revalida siempre (barato gracias al 304); la imagen solo se descarga si cambio.
header('Cache-Control: public, max-age=300, must-revalidate');
header('ETag: ' . $etag);

if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    exit;
}

echo $fila['imagen'];
$conn->close();
