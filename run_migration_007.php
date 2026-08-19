<?php

require_once __DIR__ . '/conexion.php';

$sql = file_get_contents(__DIR__ . '/docs/migraciones/007_seguridad.sql');

echo "<!DOCTYPE html><html lang='es'><head><title>Migración 007</title>";
echo "<style>body{font-family:sans-serif;padding:40px;background:#f7faf8;color:#121a17}";
echo ".ok{color:#157145}.err{color:#ba1a1a}hr{margin:20px 0}</style></head><body>";
echo "<h1>Ejecutando migración 007 — Seguridad (sesiones, rate limiting, auditoría)...</h1><hr>";

// Quita las lineas de comentario ("--") y las vacias ANTES de dividir por ";",
// asi las sentencias no quedan pegadas a los comentarios que las anteceden.
$lineas = file(__DIR__ . '/docs/migraciones/007_seguridad.sql', FILE_IGNORE_NEW_LINES);
$sqlLimpio = [];
foreach ($lineas as $linea) {
    $t = ltrim($linea);
    if ($t === '' || str_starts_with($t, '--')) {
        continue;
    }
    $sqlLimpio[] = $linea;
}
$sql = implode("\n", $sqlLimpio);

$queries = explode(';', $sql);
$count = 0;
foreach ($queries as $q) {
    $q = trim($q);
    if (empty($q)) {
        continue;
    }

    try {
        if ($conn->query($q) === TRUE) {
            echo "<p class='ok'>✓ OK: " . htmlspecialchars(substr($q, 0, 100)) . "...</p>";
            $count++;
        } else {
            echo "<p class='err'>✗ Error: " . htmlspecialchars($conn->error) . "</p>";
        }
    } catch (\mysqli_sql_exception $e) {
        echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

echo "<hr><h2>Migración completada. $count consultas ejecutadas.</h2>";
echo "<p><a href='index.php' style='color:#157145;font-weight:bold'>Ir al inicio</a></p>";
echo "</body></html>";

$conn->close();