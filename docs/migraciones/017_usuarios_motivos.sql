-- 017: Motivos de desactivación/reactivación de usuarios
-- Ejecutar una sola vez contra la base dachitos.
ALTER TABLE usuarios
    ADD COLUMN motivo_desactivacion TEXT NULL COMMENT 'Motivo por el cual el usuario fue desactivado' AFTER estado,
    ADD COLUMN motivo_reactivacion TEXT NULL COMMENT 'Motivo por el cual el usuario fue reactivado' AFTER motivo_desactivacion;
