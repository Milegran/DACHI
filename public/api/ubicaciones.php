<?php
// Catalogo geografico en cascada (JSON). Lee las tablas provincia, distrito y corregimiento.
//   nivel=provincias
//   nivel=distritos&provincia=NOMBRE
//   nivel=corregimientos&provincia=NOMBRE&distrito=NOMBRE
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
header('Content-Type: application/json; charset=utf-8');
if (!isset($_SESSION['usuario']['id'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Sesión requerida']);
    exit;
}
require_once __DIR__ . '/../../conexion.php';
$p = $_POST + $_GET;
$nivel = (string) ($p['nivel'] ?? '');
$provincia = trim((string) ($p['provincia'] ?? ''));
$distrito = trim((string) ($p['distrito'] ?? ''));
$items = [];
if ($nivel === 'provincias') {
    $r = $conn->query("SELECT TRIM(nombre_provincia) AS n FROM provincia ORDER BY nombre_provincia");
    while ($f = $r->fetch_assoc()) { $items[] = $f['n']; }
} elseif ($nivel === 'distritos' && $provincia !== '') {
    $s = $conn->prepare("SELECT TRIM(d.nombre_distrito) AS n FROM distrito d JOIN provincia p ON p.codigo_provincia = d.codigo_provincia WHERE p.nombre_provincia = ? ORDER BY n");
    $s->bind_param('s', $provincia);
    $s->execute();
    foreach ($s->get_result() as $f) { $items[] = $f['n']; }
} elseif ($nivel === 'corregimientos' && $provincia !== '' && $distrito !== '') {
    $s = $conn->prepare("SELECT TRIM(c.nombre_corregimiento) AS n FROM corregimiento c JOIN provincia p ON p.codigo_provincia = c.codigo_provincia JOIN distrito d ON d.codigo_provincia = c.codigo_provincia AND d.codigo_distrito = c.codigo_distrito WHERE p.nombre_provincia = ? AND d.nombre_distrito = ? ORDER BY n");
    $s->bind_param('ss', $provincia, $distrito);
    $s->execute();
    foreach ($s->get_result() as $f) { $items[] = $f['n']; }
}
$conn->close();
echo json_encode(['status' => 'success', 'items' => $items], JSON_UNESCAPED_UNICODE);
