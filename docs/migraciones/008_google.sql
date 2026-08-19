-- Fase 7 - OAuth 2.0 de Google: vinculo de identidad en usuarios.
-- Ejecutar una sola vez sobre la base dachitos.

-- ============================================================
-- 1. Identificador estable de Google (sub) para vincular o crear
--    la cuenta. NULL permite cuentas sin Google. Índice único
--    (los NULL no colisionan en MySQL/MariaDB).
-- ============================================================
ALTER TABLE usuarios
  ADD COLUMN google_id VARCHAR(191) NULL DEFAULT NULL AFTER correo,
  ADD UNIQUE KEY uq_usuarios_google_id (google_id);

-- ============================================================
-- ROLLBACK (deshace la migracion):
--   ALTER TABLE usuarios
--     DROP KEY uq_usuarios_google_id,
--     DROP COLUMN google_id;
-- ============================================================