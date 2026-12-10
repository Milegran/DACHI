-- Corrige precios de productos demostrativos con referencias comparables.
-- Ejecutar después de 028, 029 y 030. Es seguro repetirlo.
-- Solo actualiza códigos demostrativos sin costo de productor capturado.
-- El usuario autorizó estimar el stock de tomate por peso; el productor debe
-- confirmar el peso real al revisar su inventario.

START TRANSACTION;

UPDATE productos
SET precio = 0.22
WHERE codigo IN ('GEN-PLATANOA-001', 'VER-PLATANOV-001')
  AND costo_unitario IS NULL;

UPDATE productos
SET precio = 0.75
WHERE codigo = 'FRU-PLATMADU-001'
  AND costo_unitario IS NULL;

UPDATE productos
SET precio = CASE codigo
    WHEN 'GEN-TOMATECH-001' THEN 1.25
    ELSE 1.00
  END,
  unidad_vendida = 'lb',
  cantidad = CASE codigo
    WHEN 'GEN-TOMATEPE-001' THEN ROUND(cantidad * 0.33)
    WHEN 'GEN-TOMATECH-001' THEN IF(cantidad > 0, GREATEST(1, ROUND(cantidad * 0.04)), 0)
    WHEN 'GEN-TOMATEAM-001' THEN ROUND(cantidad * 0.33)
    WHEN 'VER-TOMATERE-001' THEN ROUND(cantidad * 0.45)
  END
WHERE codigo IN ('GEN-TOMATEPE-001', 'GEN-TOMATECH-001', 'GEN-TOMATEAM-001', 'VER-TOMATERE-001')
  AND LOWER(COALESCE(unidad_vendida, 'unidad')) = 'unidad'
  AND costo_unitario IS NULL;

UPDATE productos
SET precio = CASE codigo
    WHEN 'CAF-MOLIDOBQ-001' THEN 7.50
    WHEN 'CAF-TOSTVOLC-001' THEN 8.95
    WHEN 'CAF-HONEYPRO-001' THEN 12.50
    WHEN 'FRU-PINAMD2-001' THEN 1.95
    WHEN 'FRU-AGUACHOQ-001' THEN 1.50
    WHEN 'VEG-TOMPERCH-001' THEN 0.99
    WHEN 'VEG-TOMRAMA-001' THEN 1.05
    WHEN 'VEG-LECHHIDR-001' THEN 0.48
  END,
  unidad_vendida = CASE
    WHEN codigo IN ('VEG-TOMPERCH-001', 'VEG-TOMRAMA-001') THEN 'lb'
    ELSE unidad_vendida
  END
WHERE codigo IN (
    'CAF-MOLIDOBQ-001', 'CAF-TOSTVOLC-001', 'CAF-HONEYPRO-001',
    'FRU-PINAMD2-001', 'FRU-AGUACHOQ-001', 'VEG-TOMPERCH-001',
    'VEG-TOMRAMA-001', 'VEG-LECHHIDR-001'
  )
  AND costo_unitario IS NULL;

COMMIT;
