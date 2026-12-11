-- Aviso de pocas unidades: cada producto guarda cuántas unidades deben quedar
-- para que DACHI avise al productor. Por defecto 10 (el valor que ya usaba el tablero).
ALTER TABLE productos
  ADD COLUMN aviso_cantidad INT NOT NULL DEFAULT 10 AFTER cantidad;

-- ROLLBACK:
-- ALTER TABLE productos DROP COLUMN aviso_cantidad;
