<?php
/**
 * 025 - Foto propia y correcta para cada producto.
 *
 * Antes varios productos compartian una imagen generica de su categoria
 * (cuatro tomates distintos con la misma foto, etc.) y algunos tenian una
 * imagen equivocada o inexistente. Aqui cada producto recibe una foto que
 * corresponde a lo que vende (img/products/<archivo>.jpg).
 *
 * Fotos: Pexels (licencia libre, https://www.pexels.com/license/).
 *
 * Para cada producto:
 *   - productos.imagen            = ruta del archivo (respaldo)
 *   - imagenes_prod_productores   = BLOB principal (lo que sirve la tienda):
 *     se actualizan todas las filas principales del producto o se crea una
 *     y se enlaza en productos.imagen_id.
 * Se identifica el producto por id Y nombre, para no tocar otra fila si la
 * base de otra maquina tiene ids distintos. Es repetible (idempotente).
 * Productos que ya tenian foto propia correcta (49 Naranja Criolla,
 * 50 Mandarina Amarilla) no se modifican.
 *
 * Uso:  php docs/migraciones/025_fotos_productos.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Solo por linea de comandos.');
}

require_once __DIR__ . '/../../conexion.php';

$raiz = realpath(__DIR__ . '/../..');
// id => [nombre actual del producto, archivo en img/products/]
$fotos = [
    1  => ['Tomate perita', 'tomate-perita.jpg'],
    2  => ['Lechuga criolla', 'lechuga-criolla.jpg'],
    3  => ['Miel artesanal', 'miel.jpg'],
    4  => ['Cafe especial', 'cafe-especial.jpg'],
    5  => ['Piña perolera', 'pina.jpg'],
    6  => ['Café Geisha', 'cafe-geisha.jpg'],
    7  => ['Chocolate artesanal', 'cacao.jpg'],
    8  => ['Plátano amarillo', 'platano-amarillo.jpg'],
    9  => ['Aguacate criollo', 'aguacate-criollo.jpg'],
    10 => ['Tomate cherry', 'tomate-cherry.jpg'],
    11 => ['Tomate amarillo', 'tomate-amarillo.jpg'],
    12 => ['Lechuga romana', 'lechuga-romana.jpg'],
    13 => ['Mix de hojas verdes', 'mix-hojas-verdes.jpg'],
    14 => ['Miel de montaña', 'miel-de-montana.jpg'],
    15 => ['Miel con canela', 'miel-con-canela.jpg'],
    16 => ['Piña golden', 'pina-golden.jpg'],
    17 => ['Piña organica', 'pina-organica.jpg'],
    18 => ['Cafe Caturra', 'cafe-caturra.jpg'],
    19 => ['Cafe Pacamara', 'cafe-pacamara.jpg'],
    20 => ['Chocolate 70%', 'chocolate-70.jpg'],
    21 => ['Chocolate con cafe', 'chocolate-con-cafe.jpg'],
    22 => ['Cacao tostado', 'cacao-tostado.jpg'],
    23 => ['Platano verde', 'platano-verde.jpg'],
    24 => ['Banano bocadillo', 'banano-bocadillo.jpg'],
    25 => ['Aguacate Hass', 'aguacate-hass.jpg'],
    26 => ['Aguacate mantequilla', 'aguacate-mantequilla.jpg'],
    27 => ['Tomate reliquia', 'tomate-reliquia.jpg'],
    28 => ['Tomate Cherry Orgánico', 'tomate-cherry-organico.jpg'],
    29 => ['Lechuga Crespa Verde', 'lechuga-crespa-verde.jpg'],
    30 => ['Café Geisha Premium', 'cafe-geisha-premium.jpg'],
    31 => ['Mango Tommy Maduro', 'mango-tommy-maduro.jpg'],
    32 => ['Chile Chombo Seco', 'chile-chombo-seco.jpg'],
    34 => ['Cafe organico en grano', 'cafe-organico-grano.jpg'],
    36 => ['Leche de Cabra', 'leche-de-cabra.jpg'],
    37 => ['Mango Verde de Chorrera', 'mango-verde-chorrera.jpg'],
    39 => ['Tomate Test', 'tomate-test.jpg'],
    40 => ['Tomate de Chorrera', 'tomate-de-chorrera.jpg'],
    41 => ['Tomate Gal', 'tomate-gal.jpg'],
    48 => ['Tomate Cherry', 'tomate-cherry-rama.jpg'],
    54 => ['Café molido Boquete', 'cafe-molido-boquete.jpg'],
    55 => ['Café tostado Volcán', 'cafe-tostado-volcan.jpg'],
    56 => ['Café proceso honey', 'cafe-proceso-honey.jpg'],
    57 => ['Nibs de cacao', 'nibs-de-cacao.jpg'],
    58 => ['Cacao en polvo puro', 'cacao-en-polvo.jpg'],
    59 => ['Bombones de cacao', 'bombones-de-cacao.jpg'],
    60 => ['Miel de flor de café', 'miel-flor-de-cafe.jpg'],
    61 => ['Panal de miel natural', 'panal-de-miel.jpg'],
    62 => ['Miel cremada', 'miel-cremada.jpg'],
    63 => ['Banano orgánico', 'banano-organico.jpg'],
    64 => ['Plátano maduro', 'platano-maduro.jpg'],
    65 => ['Piña MD2 extra dulce', 'pina-md2.jpg'],
    66 => ['Aguacate Choquette', 'aguacate-choquette.jpg'],
    67 => ['Tomate pera Chiriquí', 'tomate-pera-chiriqui.jpg'],
    68 => ['Tomate en rama', 'tomate-en-rama.jpg'],
    69 => ['Lechuga hidropónica', 'lechuga-hidroponica.jpg'],
];
// Segunda foto de galeria (fila es_principal = 0) que quedaba con la imagen generica.
$galeria = [48 => 'tomate-cherry-rama-2.jpg'];

$conn->set_charset('utf8mb4');
$ok = 0;
$omitidos = [];

foreach ($fotos as $id => [$nombre, $archivo]) {
    $ruta = $raiz . '/img/products/' . $archivo;
    if (!is_file($ruta)) {
        $omitidos[] = "#$id $nombre: falta img/products/$archivo";
        continue;
    }
    $stmt = $conn->prepare('SELECT id, id_usuario, imagen_id FROM productos WHERE id = ? AND nombre = ?');
    $stmt->bind_param('is', $id, $nombre);
    $stmt->execute();
    $prod = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$prod) {
        $omitidos[] = "#$id $nombre: no existe con ese id y nombre";
        continue;
    }

    $bytes = file_get_contents($ruta);
    $tam = strlen($bytes);
    $mime = 'image/jpeg';
    $rel = 'img/products/' . $archivo;

    $upd = $conn->prepare('UPDATE imagenes_prod_productores SET imagen = ?, tipo_mime = ?, nombre_original = ?, tamano_bytes = ? WHERE id_producto = ? AND es_principal = 1');
    $null = null;
    $upd->bind_param('bssii', $null, $mime, $archivo, $tam, $id);
    $upd->send_long_data(0, $bytes);
    $upd->execute();
    $filas = $upd->affected_rows;
    $upd->close();

    $existe = $conn->prepare('SELECT id FROM imagenes_prod_productores WHERE id_producto = ? AND es_principal = 1 ORDER BY id DESC LIMIT 1');
    $existe->bind_param('i', $id);
    $existe->execute();
    $principal = $existe->get_result()->fetch_assoc();
    $existe->close();

    if (!$principal) {
        $ins = $conn->prepare('INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden) VALUES (?, ?, ?, ?, ?, 1, ?, 0)');
        $idUsuario = (int) ($prod['id_usuario'] ?? 0);
        $ins->bind_param('ibssii', $idUsuario, $null, $mime, $archivo, $tam, $id);
        $ins->send_long_data(1, $bytes);
        $ins->execute();
        $principalId = (int) $conn->insert_id;
        $ins->close();
    } else {
        $principalId = (int) $principal['id'];
    }

    $vinc = $conn->prepare('UPDATE productos SET imagen = ?, imagen_id = ? WHERE id = ?');
    $vinc->bind_param('sii', $rel, $principalId, $id);
    $vinc->execute();
    $vinc->close();
    $ok++;
}

foreach ($galeria as $id => $archivo) {
    $ruta = $raiz . '/img/products/' . $archivo;
    if (!is_file($ruta)) {
        $omitidos[] = "galeria #$id: falta img/products/$archivo";
        continue;
    }
    $bytes = file_get_contents($ruta);
    $tam = strlen($bytes);
    $mime = 'image/jpeg';
    $upd = $conn->prepare('UPDATE imagenes_prod_productores SET imagen = ?, tipo_mime = ?, nombre_original = ?, tamano_bytes = ? WHERE id_producto = ? AND es_principal = 0');
    $null = null;
    $upd->bind_param('bssii', $null, $mime, $archivo, $tam, $id);
    $upd->send_long_data(0, $bytes);
    $upd->execute();
    $upd->close();
}

echo "Productos actualizados: $ok de " . count($fotos) . PHP_EOL;
foreach ($omitidos as $linea) {
    echo "  Omitido - $linea" . PHP_EOL;
}
