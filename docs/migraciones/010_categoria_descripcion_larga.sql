-- Fase Categorías - Descripción sin límite de longitud.
-- Convierte categorias.descripcion de VARCHAR(50) a TEXT para que el
-- panel lateral de detalles muestre la descripción completa.
-- Ejecutar una sola vez sobre la base dachitos.

ALTER TABLE categorias
  MODIFY descripcion TEXT NOT NULL;

-- ============================================================
-- ROLLBACK (deshace la migracion):
--   ALTER TABLE categorias
--     MODIFY descripcion VARCHAR(50) NOT NULL;
-- ============================================================