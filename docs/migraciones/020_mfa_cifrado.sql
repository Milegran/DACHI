-- ============================================================
-- 020 - Autenticacion multifactor (TOTP) y cifrado en reposo
--
-- * mfa_secret      : secreto TOTP cifrado con AES-256-GCM (app/Security/Cifrado.php)
-- * mfa_habilitado  : 1 cuando el usuario confirmo su app autenticadora
-- * mfa_recovery    : JSON con hashes (password_hash) de codigos de respaldo
-- * mfa_ultimo_paso : ultimo paso TOTP aceptado (anti-reutilizacion)
-- * cedula / datos_bancarios se amplian para guardar el texto cifrado
--   (formato "v1:<base64>"). Tras esta migracion ejecutar:
--     php docs/migraciones/021_cifrar_datos_sensibles.php
-- ============================================================

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS mfa_secret VARCHAR(255) NULL AFTER pedido_minimo,
    ADD COLUMN IF NOT EXISTS mfa_habilitado TINYINT(1) NOT NULL DEFAULT 0 AFTER mfa_secret,
    ADD COLUMN IF NOT EXISTS mfa_recovery TEXT NULL AFTER mfa_habilitado,
    ADD COLUMN IF NOT EXISTS mfa_ultimo_paso BIGINT NULL AFTER mfa_recovery,
    ADD COLUMN IF NOT EXISTS mfa_activado_en DATETIME NULL AFTER mfa_ultimo_paso,
    MODIFY COLUMN cedula VARCHAR(255) NULL;
