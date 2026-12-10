-- Fecha estimada de llegada al consumidor (recogida + dias de transito segun la distancia entre provincias).
ALTER TABLE pedidos ADD COLUMN IF NOT EXISTS fecha_estimada_entrega DATE NULL AFTER fecha_limite_entrega;
