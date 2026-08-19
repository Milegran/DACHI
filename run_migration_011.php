<?php

require_once __DIR__ . '/conexion.php';

header('Content-Type: text/html; charset=UTF-8');
echo "<!DOCTYPE html><html lang='es'><head><title>Migración 011</title>";
echo "<style>body{font-family:sans-serif;padding:40px;background:#f7faf8;color:#121a17}";
echo ".ok{color:#157145}.err{color:#ba1a1a}hr{margin:20px 0}small{color:#56615c}</style></head><body>";
echo "<h1>Ejecutando migración 011 — Catálogo estandarizado de productos...</h1><hr>";

// ---------------------------------------------------------------
// 1) DDL (crear tabla + columna/índice en productos)
// ---------------------------------------------------------------
$lineas = file(__DIR__ . '/docs/migraciones/011_productos_estandarizados.sql', FILE_IGNORE_NEW_LINES);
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
            echo "<p class='ok'>✓ OK: " . htmlspecialchars(substr($q, 0, 90)) . "...</p>";
            $count++;
        } else {
            echo "<p class='err'>✗ Error: " . htmlspecialchars($conn->error) . "</p>";
        }
    } catch (\mysqli_sql_exception $e) {
        echo "<p class='err'>✗ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
}

// ---------------------------------------------------------------
// 2) Siembra del catálogo estandarizado (deduplicada por categoría).
// Cada nombre aparece UNA sola vez; los que estaban en varias
// categorías quedan en la más apropiada.
// ---------------------------------------------------------------
$catId = [];
$r = $conn->query("SELECT id, nombre FROM categorias");
while ($f = $r->fetch_assoc()) {
    $catId[mb_strtolower(trim($f['nombre']))] = (int)$f['id'];
}
$idVerduras = $catId['verduras'] ?? 1;
$idFrutas   = $catId['frutas'] ?? 2;
$idCafe     = $catId['café'] ?? 3;
$idMiel     = $catId['miel y derivados'] ?? 4;
$idLacteos  = $catId['lácteos'] ?? 5;
$idCarnes   = $catId['carnes y embutidos'] ?? 6;
$idGranos   = $catId['granos'] ?? 7;
$idTuber    = $catId['tubérculos y raíces'] ?? 8;
$idHierbas  = $catId['hierbas'] ?? 9;
$idHortal   = $catId['hortalizas'] ?? 19;
$idSemillas = $catId['semillas'] ?? 20;
$idLeche    = $catId['leche'] ?? 21;
$idHuevos   = $catId['huevos'] ?? 22;
$idCacao    = $catId['cacao'] ?? 23;
$idEspecias = $catId['especias'] ?? 24;

$semilla = [
    $idVerduras => [
        'Plátano verde', 'Guineo verde', 'Berro', 'Verdolaga', 'Kale',
        'Mostaza verde', 'Hojas de yuca', 'Hojas de ñame', 'Hojas de plátano',
        'Maíz nuevo', 'Guisantes', 'Habichuelas verdes', 'Arvejas', 'Frijol verde',
    ],
    $idFrutas => [
        'Banano', 'Plátano', 'Piña', 'Mango', 'Papaya', 'Sandía', 'Melón',
        'Naranja', 'Mandarina', 'Limón', 'Aguacate', 'Maracuyá', 'Guayaba',
        'Coco', 'Fresa', 'Mamón chino', 'Mamón nacional', 'Nance', 'Pitahaya',
        'Guanábana', 'Guaba', 'Caimito', 'Marañón', 'Tamarindo', 'Toronja',
        'Granadilla', 'Granada', 'Níspero', 'Mamey', 'Zapote', 'Chirimoya',
        'Ciruelo', 'Durazno', 'Manzana', 'Pera', 'Uva', 'Kiwi', 'Papaya verde',
        'Mangostán', 'Mangotín', 'Pixbae (pifá)', 'Naranjilla', 'Acerola',
        'Jocote', 'Tuna', 'Carambola (fruta china)', 'Fruta de pan',
    ],
    $idCafe => [
        'Café en grano', 'Café tostado', 'Café molido', 'Café artesanal',
    ],
    $idMiel => [
        'Miel natural', 'Propóleo', 'Polen de abeja', 'Jalea real',
    ],
    $idLacteos => [
        'Queso fresco', 'Queso madurado', 'Yogurt', 'Mantequilla', 'Crema de leche', 'Kéfir',
    ],
    $idCarnes => [
        'Carne de res', 'Carne de cerdo', 'Carne de pollo', 'Chorizo', 'Jamón', 'Salchicha',
    ],
    $idGranos => [
        'Arroz', 'Maíz', 'Frijol chiricano', 'Frijol rojo', 'Frijol blanco',
        'Frijol negro', 'Frijol de palo', 'Frijol guandú', 'Poroto', 'Frijol Vigna',
        'Lentejas', 'Garbanzos', 'Guisantes secos', 'Habas', 'Soya', 'Maní',
        'Ajonjolí', 'Sorgo', 'Trigo',
    ],
    $idTuber => [
        'Yuca', 'Ñame', 'Otoe', 'Yampí', 'Ñampí', 'Camote', 'Malanga',
        'Papa', 'Jengibre', 'Arracacha',
    ],
    $idHierbas => [
        'Culantro', 'Albahaca', 'Orégano fresco', 'Romero', 'Tomillo',
        'Hierbabuena', 'Perejil', 'Cilantro', 'Cebollina', 'Mejorana',
        'Salvia', 'Estragón', 'Eneldo', 'Laurel fresco', 'Toronjil',
        'Hierba Luisa', 'Menta', 'Ruda', 'Epazote', 'Orégano brujo',
    ],
    $idHortal => [
        'Lechuga', 'Repollo', 'Coliflor', 'Brócoli', 'Espinaca', 'Acelga',
        'Apio', 'Alcachofa', 'Espárragos', 'Puerro', 'Cebolla', 'Ajo',
        'Remolacha', 'Zanahoria', 'Rábano', 'Nabo', 'Pepino', 'Calabacín',
        'Berenjena', 'Pimentón', 'Ají', 'Tomate', 'Chayote', 'Zapallo',
    ],
    $idSemillas => [
        'Semilla de maíz', 'Semilla de arroz', 'Semilla de frijol',
        'Semilla de guandú', 'Semilla de ajonjolí', 'Semilla de maní',
        'Semilla de soya', 'Semilla de sorgo', 'Semilla de tomate',
        'Semilla de pimentón', 'Semilla de ají', 'Semilla de pepino',
        'Semilla de calabaza', 'Semilla de zapallo', 'Semilla de sandía',
        'Semilla de melón', 'Semilla de papaya', 'Semilla de maracuyá',
        'Semilla de guayaba', 'Semilla de culantro', 'Semilla de cilantro',
        'Semilla de lechuga', 'Semilla de repollo', 'Semilla de zanahoria',
        'Semilla de rábano', 'Semilla de cebolla', 'Semilla de espinaca',
        'Semilla de acelga', 'Semilla de berenjena', 'Semilla de brócoli',
        'Semilla de coliflor', 'Semilla de albahaca', 'Semilla de perejil',
        'Semilla de cilantro criollo', 'Semilla de achiote', 'Semilla de cacao',
        'Semilla de café', 'Semilla de coco', 'Semilla de marañón', 'Semilla de nance',
    ],
    $idLeche => [
        'Leche de vaca', 'Leche de vaca pasteurizada', 'Leche de vaca fresca',
        'Leche de cabra', 'Leche de cabra pasteurizada', 'Leche de oveja',
        'Leche de búfala', 'Leche entera', 'Leche descremada',
        'Leche semidescremada', 'Leche deslactosada', 'Leche UHT',
        'Leche evaporada', 'Leche en polvo', 'Leche de coco',
        'Leche de almendra', 'Leche de soya', 'Leche de avena',
    ],
    $idHuevos => [
        'Huevo de gallina', 'Huevo de codorniz', 'Huevo de pato',
    ],
    $idCacao => [
        'Cacao', 'Cacao en grano', 'Cacao seco', 'Cacao artesanal', 'Semillas de cacao',
    ],
    $idEspecias => [
        'Pimienta', 'Canela', 'Clavo de olor', 'Cúrcuma', 'Comino', 'Anís',
        'Achiote', 'Jengibre seco', 'Vainilla', 'Cardamomo', 'Nuez moscada',
        'Hinojo', 'Mostaza en grano', 'Pimienta de Jamaica', 'Ají seco', 'Chile seco',
    ],
];

// Reiniciar tabla para re-ejecución limpia
$conn->query("DELETE FROM `productos_estandarizados`");
$conn->query("ALTER TABLE `productos_estandarizados` AUTO_INCREMENT = 1");

function normalizaNombre(string $nombre): string
{
    $sinAcentos = str_replace(
        ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ', 'ç', 'Á', 'É', 'Í', 'Ó', 'Ú', 'Ü', 'Ñ'],
        ['a', 'e', 'i', 'o', 'u', 'u', 'n', 'c', 'A', 'E', 'I', 'O', 'U', 'U', 'N'],
        $nombre
    );
    return mb_strtolower(trim(preg_replace('/\s+/', ' ', $sinAcentos)));
}

$insertados = 0;
$omisos = [];
$stmt = $conn->prepare(
    "INSERT INTO productos_estandarizados (id_categoria, nombre, nombre_norm, estado) VALUES (?, ?, ?, 'activo')"
);
foreach ($semilla as $idCat => $nombres) {
    foreach ($nombres as $nombre) {
        $nombre = trim(preg_replace('/\s+/', ' ', $nombre) ?? $nombre);
        if ($nombre === '') {
            continue;
        }
        // deduplicación defensiva (insensible a acentos/caja) por si el dato
        // fuente repetía un nombre entre categorías
        $norm = normalizaNombre($nombre);
        $chk = $conn->prepare("SELECT id FROM productos_estandarizados WHERE nombre_norm = ?");
        $chk->bind_param('s', $norm);
        $chk->execute();
        $tmp = $chk->get_result()->fetch_assoc();
        $chk->close();
        if ($tmp) {
            $omisos[] = $nombre;
            continue;
        }
        $stmt->bind_param('iss', $idCat, $nombre, $norm);
        if ($stmt->execute()) {
            $insertados++;
        }
    }
}
$stmt->close();

echo "<hr><h2>Siembra del catálogo: $insertados productos insertados.</h2>";
echo "<p>Tabla: <strong>productos_estandarizados</strong> + columna <strong>productos.id_producto_estandar</strong>.</p>";
if (count($omisos) > 0) {
    echo "<p>Duplicados omitidos: " . htmlspecialchars(implode(', ', $omisos)) . "</p>";
}

// ---------------------------------------------------------------
// 3) Generar imagen placeholder (SVG) para cada producto estandarizado
// ---------------------------------------------------------------
function escXml(string $s): string
{
    return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function svgPlaceholder(string $nombre, int $idCat): string
{
    $palette = [
        1  => ['#C8E6C9', '#2E7D32'],  // verduras
        2  => ['#FFE0B2', '#E65100'],  // frutas
        3  => ['#D7CCC8', '#3E2723'],  // café
        4  => ['#FFF9C4', '#F9A825'],  // miel
        5  => ['#BBDEFB', '#1565C0'],  // lácteos
        6  => ['#FFCDD2', '#C62828'],  // carnes
        7  => ['#DCEDC8', '#558B2F'],  // granos
        8  => ['#F8BBD0', '#AD1457'],  // tubérculos
        9  => ['#C8E6C9', '#33691E'],  // hierbas
        19 => ['#B2DFDB', '#00695C'],  // hortalizas
        20 => ['#D1C4E9', '#4527A0'],  // semillas
        21 => ['#E3F2FD', '#0277BD'],  // leche
        22 => ['#FFF9C4', '#F57F17'],  // huevos
        23 => ['#D7CCC8', '#4E342E'],  // cacao
        24 => ['#FFCCBC', '#BF360C'],  // especias
    ];
    [$c1, $c2] = $palette[$idCat] ?? ['#E0E0E0', '#616161'];

    $maxW = 380;
    $fontSize = 34;
    $words = preg_split('/\s+/', trim($nombre));
    $lines = [];
    $line = '';
    foreach ($words as $w) {
        $try = $line === '' ? $w : $line . ' ' . $w;
        if (mb_strlen($try) * $fontSize * 0.62 <= $maxW) {
            $line = $try;
        } else {
            if ($line !== '') {
                $lines[] = $line;
            }
            $line = $w;
        }
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    // si una sola palabra es demasiado larga, reducir fuente
    $long = max(array_map('mb_strlen', $lines));
    if ($long * $fontSize * 0.62 > $maxW) {
        $fontSize = (int)floor($maxW / ($long * 0.62));
    }

    $lh = $fontSize * 1.4;
    $totalH = count($lines) * $lh;
    $y = 230 - $totalH / 2 + $lh / 2;

    $textos = '';
    foreach ($lines as $idx => $ln) {
        $ty = $y + $idx * $lh;
        $textos .= sprintf(
            '<text x="230" y="%.1f" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="%d" font-weight="bold" fill="#ffffff" style="paint-order:stroke" stroke="rgba(0,0,0,0.35)" stroke-width="2">%s</text>',
            $ty, $fontSize, escXml($ln)
        );
    }

    $etiqueta = 'CATALOGO ESTANDARIZADO';
    return '<svg xmlns="http://www.w3.org/2000/svg" width="460" height="460" viewBox="0 0 460 460">'
        . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0" stop-color="' . $c1 . '"/>'
        . '<stop offset="1" stop-color="' . $c2 . '"/>'
        . '</linearGradient></defs>'
        . '<rect width="460" height="460" fill="url(#g)"/>'
        . '<circle cx="400" cy="60" r="140" fill="#ffffff" opacity="0.12"/>'
        . '<circle cx="50" cy="420" r="110" fill="#000000" opacity="0.07"/>'
        . '<rect x="60" y="52" width="340" height="34" rx="17" fill="#ffffff" opacity="0.22"/>'
        . '<text x="230" y="75" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="15" letter-spacing="2.5" font-weight="600" fill="#ffffff" opacity="0.95">' . $etiqueta . '</text>'
        . $textos
        . '</svg>';
}

$dirImgSVG = __DIR__ . '/img/estandarizados';
if (!is_dir($dirImgSVG)) {
    @mkdir($dirImgSVG, 0775, true);
}

$r2 = $conn->query("SELECT id, id_categoria, nombre, imagen FROM productos_estandarizados");
$generadas = 0;
while ($f = $r2->fetch_assoc()) {
    $svg = svgPlaceholder($f['nombre'], (int)$f['id_categoria']);
    $archivo = $dirImgSVG . '/est_' . (int)$f['id'] . '.svg';
    if (file_put_contents($archivo, $svg) !== false) {
        $ruta = 'img/estandarizados/est_' . (int)$f['id'] . '.svg';
        if ($ruta !== ($f['imagen'] ?? '')) {
            $upd = $conn->prepare("UPDATE productos_estandarizados SET imagen = ? WHERE id = ?");
            $upd->bind_param('si', $ruta, $f['id']);
            $upd->execute();
            $upd->close();
        }
        $generadas++;
    }
}

echo "<p class='ok'>✓ Imágenes placeholder (SVG) generadas: $generadas en /img/estandarizados/.</p>";
echo "<hr><h2>Migración completada. DDL: $count consultas; Siembra: $insertados productos; Imágenes: $generadas.</h2>";
echo "<p><a href='../admin.php?accion=listar_productos' style='color:#157145;font-weight:bold'>Ir a Gestión de Productos</a> · ";
echo "<a href='../admin.php?accion=listar_categorias' style='color:#157145;font-weight:bold'>Ir a Categorías</a></p>";
echo "</body></html>";

$conn->close();