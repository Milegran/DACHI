<?php

require_once __DIR__ . '/conexion.php';

header('Content-Type: text/html; charset=UTF-8');
echo "<!DOCTYPE html><html lang='es'><head><title>Migración 012</title>";
echo "<style>body{font-family:sans-serif;padding:40px;background:#f7faf8;color:#121a17}";
echo ".ok{color:#157145}.err{color:#ba1a1a}hr{margin:20px 0}</style></head><body>";
echo "<h1>Ejecutando migración 012 — Galería múltiple en productos...</h1><hr>";

$lineas = file(__DIR__ . '/docs/migraciones/012_imagenes_multiple.sql', FILE_IGNORE_NEW_LINES);
$sqlLimpio = [];
foreach ($lineas as $linea) {
    $t = ltrim($linea);
    if ($t === '' || str_starts_with($t, '--')) {
        continue;
    }
    $sqlLimpio[] = $linea;
}
$sql = implode("\n", $sqlLimpio);

$count = 0;
foreach (explode(';', $sql) as $q) {
    $q = trim($q);
    if (empty($q)) {
        continue;
    }
    try {
        if ($conn->query($q) === TRUE) {
            echo "<p class='ok'>✓ OK: " . htmlspecialchars(substr($q, 0, 90)) . "...</p>";
            $count++;
        } else {
            echo "<p class='err'>✗ Error: " . htmlspecialchars($conn->error) . "</p>";
        }
    } catch (\mysqli_sql_exception $e) {
        echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// Verificar estructura final
$r = $conn->query("SHOW COLUMNS FROM imagenes");
echo "<hr><h2>" . htmlspecialchars($conn->error === '' ? 'Migración completada' : 'Completada con errores') . "</h2>";
while ($f = $r->fetch_assoc()) {
    echo "<p>" . htmlspecialchars($f['Field']) . " — " . htmlspecialchars($f['Type']) . "</p>";
}

$conn->close();