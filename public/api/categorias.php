<?php
// ============================================================
// API de categorias para la tienda (JSON, solo lectura).
// Devuelve las categorias ACTIVAS con la imagen que el admin
// configura en Admin > Categorias y cuantos productos visibles
// tiene cada una (mismos filtros que el catalogo del consumidor).
// ============================================================

require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, max-age=60');

if (!isset($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Sesion requerida']);
    exit();
}

require_once __DIR__ . '/../../conexion.php';

$sql = "SELECT c.id, c.nombre, c.imagen,
               COUNT(p.id) AS total
        FROM categorias c
        LEFT JOIN productos p
               ON p.id_categoria = c.id
              AND p.estado = 1
              AND p.estado_aprobacion = 'aprobado'
        WHERE c.estado = 'activo'
        GROUP BY c.id, c.nombre, c.imagen
        ORDER BY total DESC, c.nombre ASC";

$categorias = [];
$resultado = $conn->query($sql);
while ($resultado && ($fila = $resultado->fetch_assoc())) {
    $imagen = (string) ($fila['imagen'] ?? '');
    // Solo rutas locales de img/ (nunca URLs externas ni rutas con "..").
    if ($imagen === '' || !preg_match('#^img/[A-Za-z0-9_./-]+$#', $imagen) || str_contains($imagen, '..')) {
        $imagen = 'img/categorias/otros.svg';
    }
    $categorias[] = [
        'id' => (int) $fila['id'],
        'nombre' => (string) $fila['nombre'],
        'imagen' => $imagen,
        'total' => (int) $fila['total'],
    ];
}
$conn->close();

echo json_encode(['status' => 'success', 'categorias' => $categorias], JSON_UNESCAPED_UNICODE);
