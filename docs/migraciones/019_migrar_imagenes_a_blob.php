<?php
/**
 * Migracion 019: Convertir imagenes existentes en img/productos/ a BLOB en
 * la tabla imagenes_prod_productores.
 *
 * Ejecutar UNA SOLA VEZ desde la raiz del proyecto:
 *   php docs/migraciones/019_migrar_imagenes_a_blob.php
 *
 * Requiere que la tabla imagenes_prod_productores ya exista (migracion 018).
 */

$baseDir = dirname(__DIR__, 2);
require_once $baseDir . '/app/Core/Database.php';

$conn = Database::getInstance()->connection();

echo "=== Migracion de imagenes a BLOB ===\n\n";

// 1. Obtener todos los productos con imagen no nula y no vacia.
$stmt = $conn->prepare(
    "SELECT p.id, p.imagen, p.id_usuario
     FROM productos p
     WHERE p.imagen IS NOT NULL AND TRIM(p.imagen) <> ''"
);
$stmt->execute();
$res = $stmt->get_result();
$productos = [];
while ($fila = $res->fetch_assoc()) {
    $productos[] = $fila;
}
$stmt->close();

echo "Productos con imagen: " . count($productos) . "\n\n";

$migrados = 0;
$errores = 0;
$omitidos = 0;

foreach ($productos as $prod) {
    $idProducto = (int) $prod['id'];
    $idUsuario = (int) $prod['id_usuario'];
    $rutaRelativa = trim($prod['imagen']);

    // Resolver ruta absoluta
    $rutaAbsoluta = $baseDir . '/' . $rutaRelativa;
    if (!is_file($rutaAbsoluta)) {
        echo "  [SKIP] Producto #$idProducto: archivo no encontrado ($rutaRelativa)\n";
        $omitidos++;
        continue;
    }

    $bytes = file_get_contents($rutaAbsoluta);
    if ($bytes === false) {
        echo "  [ERROR] Producto #$idProducto: no se pudo leer $rutaRelativa\n";
        $errores++;
        continue;
    }

    $tamano = strlen($bytes);
    $mime = mime_content_type($rutaAbsoluta) ?: 'image/jpeg';
    $nombreOriginal = basename($rutaRelativa);

    // Insertar imagen principal en la tabla nueva
    $ins = $conn->prepare(
        "INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
         VALUES (?, ?, ?, ?, ?, 1, ?, 0)"
    );
    $ins->bind_param('isbsii', $idUsuario, $bytes, $mime, $nombreOriginal, $tamano, $idProducto);
    $ins->execute();
    $imagenId = $ins->insert_id;
    $ins->close();

    // Actualizar imagen_id en productos
    $upd = $conn->prepare("UPDATE productos SET imagen_id = ? WHERE id = ?");
    $upd->bind_param('ii', $imagenId, $idProducto);
    $upd->execute();
    $upd->close();

    echo "  [OK] Producto #$idProducto: imagen #$imagenId ($tamano bytes, $mime)\n";
    $migrados++;
}

// 2. Migrar imagenes de galeria (tabla imagenes)
echo "\n--- Galeria ---\n";
$stmtGal = $conn->prepare(
    "SELECT i.id, i.id_producto, i.ruta, i.orden, p.id_usuario
     FROM imagenes i
     INNER JOIN productos p ON p.id = i.id_producto
     WHERE i.ruta IS NOT NULL AND TRIM(i.ruta) <> ''"
);
$stmtGal->execute();
$resGal = $stmtGal->get_result();
$galeria = [];
while ($fila = $resGal->fetch_assoc()) {
    $galeria[] = $fila;
}
$stmtGal->close();

echo "Imagenes de galeria: " . count($galeria) . "\n";

$galMigradas = 0;
foreach ($galeria as $gal) {
    $idProducto = (int) $gal['id_producto'];
    $idUsuario = (int) $gal['id_usuario'];
    $rutaRelativa = trim($gal['ruta']);
    $orden = (int) $gal['orden'];

    $rutaAbsoluta = $baseDir . '/' . $rutaRelativa;
    if (!is_file($rutaAbsoluta)) {
        echo "  [SKIP] Galeria #$idProducto: archivo no encontrado ($rutaRelativa)\n";
        $omitidos++;
        continue;
    }

    $bytes = file_get_contents($rutaAbsoluta);
    if ($bytes === false) {
        echo "  [ERROR] Galeria #$idProducto: no se pudo leer $rutaRelativa\n";
        $errores++;
        continue;
    }

    $tamano = strlen($bytes);
    $mime = mime_content_type($rutaAbsoluta) ?: 'image/jpeg';
    $nombreOriginal = basename($rutaRelativa);

    $ins = $conn->prepare(
        "INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
         VALUES (?, ?, ?, ?, ?, 0, ?, ?)"
    );
    $ins->bind_param('isbsiii', $idUsuario, $bytes, $mime, $nombreOriginal, $tamano, $idProducto, $orden);
    $ins->execute();
    $ins->close();

    $galMigradas++;
}

echo "\n=== Resumen ===\n";
echo "  Migradas (principal): $migrados\n";
echo "  Migradas (galeria):   $galMigradas\n";
echo "  Errores:              $errores\n";
echo "  Omitidas (no found):  $omitidos\n";
echo "\nListo. Los archivos en disco NO fueron eliminados (mantenlos como backup).\n";

$conn->close();
