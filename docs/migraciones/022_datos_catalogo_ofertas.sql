-- =====================================================================
-- 022 - Datos de demostracion para el catalogo y las ofertas.
--  * Asigna categoria a productos sin categoria (salian como "Otros").
--  * Corrige rutas de imagen que apuntaban a archivos inexistentes.
--  * Activa descuentos reales (columna productos.descuento): las ofertas
--    del inicio se calculan con ella y el carrito/pedido cobran ese precio.
--  * Agrega productos nuevos de los productores existentes (18-25).
-- Idempotente: los INSERT usan codigos unicos con INSERT IGNORE.
-- =====================================================================

START TRANSACTION;

-- 1) Categorias (1 Verduras, 2 Frutas, 3 Cafe, 4 Miel, 19 Vegetales, 23 Cacao)
UPDATE productos SET id_categoria = 19 WHERE id IN (2, 10, 11, 12) AND id_categoria IS NULL;
UPDATE productos SET id_categoria = 4  WHERE id IN (3, 15)         AND id_categoria IS NULL;
UPDATE productos SET id_categoria = 2  WHERE id IN (5, 8, 9)       AND id_categoria IS NULL;
UPDATE productos SET id_categoria = 3  WHERE id IN (6, 34)         AND id_categoria IS NULL;
UPDATE productos SET id_categoria = 23 WHERE id IN (7, 20, 21, 22);

-- 2) Imagenes que no existen en img/products
UPDATE productos SET imagen = 'img/products/tomate.jpg'  WHERE id = 28 AND imagen_id IS NULL;
UPDATE productos SET imagen = 'img/products/lechuga.jpg' WHERE id = 29 AND imagen_id IS NULL;
UPDATE productos SET imagen = 'img/products/cafe.jpg'    WHERE id IN (30, 34) AND imagen_id IS NULL;

-- 3) Descuentos de temporada
UPDATE productos SET descuento = 15 WHERE id = 1;
UPDATE productos SET descuento = 10 WHERE id = 2;
UPDATE productos SET descuento = 18 WHERE id = 5;
UPDATE productos SET descuento = 12 WHERE id = 7;
UPDATE productos SET descuento = 20 WHERE id = 9;
UPDATE productos SET descuento = 15 WHERE id = 14;
UPDATE productos SET descuento = 10 WHERE id = 18;
UPDATE productos SET descuento = 25 WHERE id = 24;
UPDATE productos SET descuento = 10 WHERE id = 29;
UPDATE productos SET descuento = 15 WHERE id = 49;

-- 4) Productos nuevos
INSERT IGNORE INTO productos
    (codigo, id_usuario, id_categoria, nombre, descripcion, precio, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, created_at)
VALUES
    ('CAF-MOLIDOBQ-001', 22, 3, 'Café molido Boquete', 'Café de altura de Boquete, tostado medio y molido para colador o prensa francesa. Notas a chocolate y frutos rojos.', 9.50, 0, 'img/products/cafe.jpg', 'Café Boquete Dorado', 30, 'Bolsa 454 g', 1, 'aprobado', NOW()),
    ('CAF-TOSTVOLC-001', 18, 3, 'Café tostado Volcán', 'Grano entero de las faldas del Volcán Barú, tostado artesanal en pequeños lotes.', 11.25, 12, 'img/products/cafe.jpg', 'Finca El Roble', 22, 'Bolsa 454 g', 1, 'aprobado', NOW()),
    ('CAF-HONEYPRO-001', 22, 3, 'Café proceso honey', 'Secado con parte del mucílago para un perfil dulce y acaramelado. Edición de temporada.', 14.80, 0, 'img/products/cafe.jpg', 'Café Boquete Dorado', 12, 'Bolsa 340 g', 1, 'aprobado', NOW()),
    ('CAC-NIBSCACA-001', 23, 23, 'Nibs de cacao', 'Trocitos de cacao tostado del Darién, ideales para granola, batidos y repostería.', 4.95, 0, 'img/products/cacao.jpg', 'Cacao Darién Orgánico', 26, 'Bolsa 250 g', 1, 'aprobado', NOW()),
    ('CAC-POLVOCAC-001', 23, 23, 'Cacao en polvo puro', 'Cacao 100% sin azúcar, molido en piedra. Perfecto para bebidas calientes.', 5.60, 15, 'img/products/cacao.jpg', 'Cacao Darién Orgánico', 18, 'Bolsa 300 g', 1, 'aprobado', NOW()),
    ('CAC-BOMBONES-001', 23, 23, 'Bombones de cacao', 'Caja de 12 bombones rellenos de maracuyá, café y nance, hechos a mano.', 8.90, 0, 'img/products/cacao.jpg', 'Cacao Darién Orgánico', 14, 'Caja 12 u', 1, 'aprobado', NOW()),
    ('MIE-FLORCAFE-001', 20, 4, 'Miel de flor de café', 'Miel monofloral cosechada durante la floración del café en Chiriquí.', 6.40, 10, 'img/products/miel.jpg', 'Apiario Valle Verde', 16, 'Frasco 500 g', 1, 'aprobado', NOW()),
    ('MIE-PANALNAT-001', 20, 4, 'Panal de miel natural', 'Trozo de panal sin procesar, directo de la colmena.', 7.80, 0, 'img/products/miel.jpg', 'Apiario Valle Verde', 9, 'Bandeja 350 g', 1, 'aprobado', NOW()),
    ('MIE-CREMADA-001',  20, 4, 'Miel cremada', 'Miel batida de textura suave y untable, ideal para el desayuno.', 5.95, 0, 'img/products/miel.jpg', 'Apiario Valle Verde', 20, 'Frasco 300 g', 1, 'aprobado', NOW()),
    ('FRU-BANANORG-001', 24, 2, 'Banano orgánico', 'Racimo de banano cultivado sin agroquímicos en Bocas del Toro.', 1.95, 0, 'img/products/platano.jpg', 'Hacienda El Valle', 35, 'Mano', 1, 'aprobado', NOW()),
    ('FRU-PLATMADU-001', 24, 2, 'Plátano maduro', 'Plátano en su punto para tajadas y plátano en tentación.', 1.70, 20, 'img/products/platano.jpg', 'Hacienda El Valle', 40, 'Unidad x3', 1, 'aprobado', NOW()),
    ('FRU-PINAMD2-001',  21, 2, 'Piña MD2 extra dulce', 'Piña de pulpa dorada y baja acidez, cosechada en Chorrera.', 2.95, 0, 'img/products/pina.jpg', 'Finca Los Robles', 24, 'Unidad', 1, 'aprobado', NOW()),
    ('FRU-AGUACHOQ-001', 25, 2, 'Aguacate Choquette', 'Aguacate grande y cremoso, de cáscara verde brillante.', 3.40, 10, 'img/products/aguacate.jpg', 'Finca Cerro Azul', 18, 'Unidad', 1, 'aprobado', NOW()),
    ('VEG-TOMPERCH-001', 18, 19, 'Tomate pera Chiriquí', 'Tomate firme y carnoso, ideal para salsas y ensaladas.', 1.45, 0, 'img/products/tomate.jpg', 'Finca El Roble', 32, 'Libra', 1, 'aprobado', NOW()),
    ('VEG-TOMRAMA-001',  18, 19, 'Tomate en rama', 'Tomates madurados en la planta, vendidos en racimo.', 2.20, 0, 'img/products/tomate.jpg', 'Finca El Roble', 20, 'Libra', 1, 'aprobado', NOW()),
    ('VEG-LECHHIDR-001', 19, 19, 'Lechuga hidropónica', 'Lechuga crujiente cultivada en sistema hidropónico, con raíz para mayor frescura.', 1.35, 0, 'img/products/lechuga.jpg', 'Huerto Santa Maria', 28, 'Unidad', 1, 'aprobado', NOW());

COMMIT;
