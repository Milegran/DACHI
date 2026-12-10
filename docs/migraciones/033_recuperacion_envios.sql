-- Limite de envios de correos de recuperacion (anti abuso), por correo (hash) e IP.
CREATE TABLE IF NOT EXISTS recuperacion_envios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    correo_hash CHAR(64) NOT NULL,
    ip VARCHAR(45) NOT NULL DEFAULT '',
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rec_env_correo (correo_hash, creado_en),
    KEY idx_rec_env_ip (ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
