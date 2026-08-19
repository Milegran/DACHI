-- Fase 7 - Seguridad: sesiones, autenticacion y proteccion de cuentas.
-- Ejecutar una sola vez sobre la base dachitos.

-- ============================================================
-- 1. Registro de sesiones activas por dispositivo.
--    Habilita: cerrar sesion en todos los dispositivos, timeouts
--    idle/absoluto y deteccion de nuevos dispositivos.
-- ============================================================
CREATE TABLE IF NOT EXISTS auth_sessions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_hash CHAR(64) NOT NULL COMMENT 'SHA-256 del sid real de PHP',
  id_usuario INT NOT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  dispositivo VARCHAR(60) NOT NULL DEFAULT '',
  creada_en DATETIME NOT NULL,
  ultima_actividad DATETIME NOT NULL,
  expira_en DATETIME NOT NULL,
  revocada TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_auth_sessions_token (token_hash),
  KEY idx_auth_sessions_usuario (id_usuario),
  KEY idx_auth_sessions_expira (expira_en),
  CONSTRAINT fk_auth_sessions_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- 2. Contador de intentos de login (rate limiting de doble bucket:
--    una fila por cuenta y otra por IP).
-- ============================================================
CREATE TABLE IF NOT EXISTS login_attempts (
  bucket VARCHAR(191) NOT NULL COMMENT 'clave: cuenta|correo o ip|direccion',
  contador INT UNSIGNED NOT NULL DEFAULT 1,
  ventana_desde DATETIME NOT NULL,
  PRIMARY KEY (bucket)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- 3. Tokens persistentes "Recordarme" (selector + hash, rotacion).
-- ============================================================
CREATE TABLE IF NOT EXISTS remember_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT NOT NULL,
  selector CHAR(20) NOT NULL,
  token_hash CHAR(64) NOT NULL COMMENT 'SHA-256 de la mitad secreta del token',
  creado_en DATETIME NOT NULL,
  usado_en DATETIME NOT NULL DEFAULT '1970-01-01 00:00:00',
  expira_en DATETIME NOT NULL,
  revocado TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_remember_selector (selector),
  KEY idx_remember_usuario (id_usuario),
  CONSTRAINT fk_remember_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- 4. Auditoria de eventos de seguridad (cambios de contrasena,
--    lockouts, inicios desde nuevos dispositivos, re-verificacion).
-- ============================================================
CREATE TABLE IF NOT EXISTS security_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario INT NULL,
  evento VARCHAR(40) NOT NULL,
  detalle VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  user_agent VARCHAR(255) NOT NULL DEFAULT '',
  creado_en DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_security_events_usuario (id_usuario),
  KEY idx_security_events_evento (evento),
  CONSTRAINT fk_security_events_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- 5. Endurecimiento de la cuenta en usuarios.
-- ============================================================
ALTER TABLE usuarios
  ADD COLUMN fallos_login INT UNSIGNED NOT NULL DEFAULT 0 AFTER telefono,
  ADD COLUMN bloqueado_hasta DATETIME NULL AFTER fallos_login,
  ADD COLUMN contrasena_cambiada_en DATETIME NULL AFTER bloqueado_hasta;

-- ============================================================
-- ROLLBACK (deshace la migracion):
--   DROP TABLE IF EXISTS security_events;
--   DROP TABLE IF EXISTS remember_tokens;
--   DROP TABLE IF EXISTS login_attempts;
--   DROP TABLE IF EXISTS auth_sessions;
--   ALTER TABLE usuarios
--     DROP COLUMN contrasena_cambiada_en,
--     DROP COLUMN bloqueado_hasta,
--     DROP COLUMN fallos_login;
-- ============================================================