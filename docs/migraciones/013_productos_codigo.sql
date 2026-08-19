-- Migración 013: Código único con significado para productos de productores
-- Formato: {PREF}-{SLUG}-{NNN}  (ej. FRU-MANGO-001)
-- El backfill de los códigos de productos existentes se hace en run_migration_013.php

ALTER TABLE `productos`
  ADD COLUMN `codigo` VARCHAR(16) NULL AFTER `id`,
  ADD UNIQUE KEY `uq_productos_codigo` (`codigo`);