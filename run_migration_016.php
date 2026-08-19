<?php

require_once __DIR__ . '/conexion.php';

header('Content-Type: text/html; charset=UTF-8');
echo "<!DOCTYPE html><html lang='es'><head><title>Migración 016</title>";
echo "<style>body{font-family:sans-serif;padding:40px;background:#f7faf8;color:#121a17}";
echo ".ok{color:#157145}.err{color:#ba1a1a}hr{margin:20px 0}small{color:#56615c}</style></head><body>";
echo "<h1>Ejecutando migración 016 — Notificaciones y aprobación de productos...</h1><hr>";

$lineas = file(__DIR__ . '/docs/migraciones/016_notificaciones_aprobacion.sql', FILE_IGNORE_NEW_LINES);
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
$queries = explode(';', $sql);
foreach ($queries as $q) {
    $q = trim($q);
    if (empty($q)) {
        continue;
    }
    try {
        if ($conn->query($q) === TRUE) {
            echo "<p class='ok'>✓ OK</p>";
            $count++;
        } else {
            echo "<p class='err'>✗ Error: " . htmlspecialchars($conn->error) . "</p>";
        }
    } catch (\mysqli_sql_exception $e) {
        echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

$verif = $conn->query("SHOW TABLES LIKE 'notificaciones'");
echo "<hr><p>Tabla <strong>notificaciones</strong>: " . ($verif && $verif->num_rows > 0 ? "<span class='ok'>creada</span>" : "<span class='err'>NO existe</span>") . "</p>";
echo "<p>DDL: $count consultas.</p>";
echo "</body></html>";

$conn->close();