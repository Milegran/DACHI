<?php

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/app/Services/Producto/CodigoProductoUtil.php';

header('Content-Type: text/html; charset=UTF-8');
echo "<!DOCTYPE html><html lang='es'><head><title>Migración 013</title></head><body>";
echo "<style>body{font-family:sans-serif;padding:40px;background:#f7faf8;color:#121a17}";
echo ".ok{color:#157145}.err{color:#ba1a1a}hr{margin:20px 0}</style>";
echo "<h1>Ejecutando migración 013 — Código único con significado en productos...</h1><hr>";

// 1) Agregar columna codigo (NULL) + UNIQUE
$lineas = file(__DIR__ . '/docs/migraciones/013_productos_codigo.sql', FILE_IGNORE_NEW_LINES);
$sqlLimpio = [];
foreach ($lineas as $linea) {
    $t = ltrim($linea);
    if ($t === '' || str_starts_with($t, '--')) {
        continue;
    }
    $sqlLimpio[] = $linea;
}
$sql = implode("\n", $sqlLimpio);
foreach (explode(';', $sql) as $q) {
    $q = trim($q);
    if (empty($q)) {
        continue;
    }
    try {
        if ($conn->query($q) === TRUE) {
            echo "<p class='ok'>✓ OK: " . htmlspecialchars(substr($q, 0, 80)) . "...</p>";
        } else {
            echo "<p class='err'>✗ Error: " . htmlspecialchars($conn->error) . "</p>";
        }
    } catch (\mysqli_sql_exception $e) {
        echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// 2) Backfill: productos sin código
$stmt = $conn->prepare(
    "SELECT p.id, p.id_categoria, p.nombre,
            COALESCE(pe.nombre, p.nombre) AS referencia
     FROM productos p
     LEFT JOIN productos_estandarizados pe ON pe.id = p.id_producto_estandar
     WHERE p.codigo IS NULL OR p.codigo = ''"
);
$stmt->execute();
$result = $stmt->get_result();
$pendientes = [];
while ($f = $result->fetch_assoc()) {
    $pendientes[] = $f;
}
$stmt->close();

$backfilled = 0;
$errores = 0;
foreach ($pendientes as $p) {
    $codigo = CodigoProductoUtil::generarCodigo($conn, $p['id_categoria'], $p['referencia']);
    $upd = $conn->prepare("UPDATE productos SET codigo = ? WHERE id = ?");
    $upd->bind_param('si', $codigo, $p['id']);
    if ($upd->execute()) {
        echo "<p class='ok'>✓ " . htmlspecialchars($codigo) . " ← #" . (int)$p['id'] . " ("
            . htmlspecialchars($p['referencia']) . ")</p>";
        $backfilled++;
    } else {
        echo "<p class='err'>✗ #" . (int)$p['id'] . ": " . htmlspecialchars($upd->error) . "</p>";
        $errores++;
    }
    $upd->close();
}
echo "<p>Productos con código generado: <strong>$backfilled</strong> (errores: $errores)</p><hr>";

// 3) Forzar NOT NULL
try {
    $conn->query("ALTER TABLE productos MODIFY codigo VARCHAR(16) NOT NULL");
    echo "<p class='ok'>✓ Columna codigo marcada como NOT NULL</p>";
} catch (\mysqli_sql_exception $e) {
    echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
}

// 4) Verificación
$total = $conn->query("SELECT COUNT(*) AS n FROM productos")->fetch_assoc()['n'];
$sinCodigo = $conn->query("SELECT COUNT(*) AS n FROM productos WHERE codigo IS NULL OR codigo = ''")->fetch_assoc()['n'];
$dups = $conn->query(
    "SELECT COUNT(*) AS n FROM (SELECT codigo FROM productos GROUP BY codigo HAVING COUNT(*) > 1) d"
)->fetch_assoc()['n'];
echo "<hr><h2>Verificación</h2>";
echo "<p>Total productos: <strong>$total</strong> — Sin código: <strong>$sinCodigo</strong> — Duplicados: <strong>$dups</strong></p>";

$conn->close();