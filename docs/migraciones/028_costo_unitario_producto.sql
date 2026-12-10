-- Guarda el costo del productor por la misma presentacion que vende.
-- Los productos existentes quedan en NULL hasta que cada productor registre
-- su costo; asi no inventamos costos ni prometemos una rentabilidad falsa.
ALTER TABLE productos
  ADD COLUMN costo_unitario DECIMAL(10,2) NULL DEFAULT NULL AFTER precio;

-- ROLLBACK:
-- ALTER TABLE productos DROP COLUMN costo_unitario;
