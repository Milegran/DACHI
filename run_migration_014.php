<?php

require_once __DIR__ . '/conexion.php';

header('Content-Type: text/html; charset=UTF-8');
echo "<!DOCTYPE html><html lang='es'><head><title>Migración 014</title></head><body>";
echo "<style>body{font-family:sans-serif;padding:40px;background:#f7faf8;color:#121a17}";
echo ".ok{color:#157145}.err{color:#ba1a1a}hr{margin:20px 0}</style>";
echo "<h1>Ejecutando migración 014 — Campo descuento (%) en productos...</h1><hr>";

try {
    $conn->query("ALTER TABLE `productos` ADD COLUMN `descuento` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `precio`");
    echo "<p class='ok'>✓ Columna descuento agregada a productos</p>";
} catch (\mysqli_sql_exception $e) {
    if (str_contains($e->getMessage(), 'Duplicate column')) {
        echo "<p class='ok'>✓ Columna descuento ya existía</p>";
    } else {
        echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

$conn->close();
echo "<hr><p><a href='../views/producer/productor_prod_nuevo.php'>Volver al panel</a></p></body></html>";
