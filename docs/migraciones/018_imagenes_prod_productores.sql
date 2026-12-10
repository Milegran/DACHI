-- 018: Tabla de imagenes de productos de productores (almacenamiento BLOB)
-- y columna auxiliar en productos para acceso rapido a la imagen principal.

CREATE TABLE IF NOT EXISTS imagenes_prod_productores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    imagen LONGBLOB NOT NULL,
    tipo_mime VARCHAR(20) NOT NULL DEFAULT 'image/jpeg',
    nombre_original VARCHAR(255) DEFAULT NULL,
    tamano_bytes INT UNSIGNED DEFAULT NULL,
    es_principal TINYINT(1) DEFAULT 0,
    id_producto INT DEFAULT NULL,
    orden TINYINT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id) ON DELETE CASCADE,
    INDEX idx_ipp_usuario (id_usuario),
    INDEX idx_ipp_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Columna auxiliar en productos para acceso directo a la imagen principal BLOB
ALTER TABLE productos ADD COLUMN imagen_id INT DEFAULT NULL AFTER imagen;
ALTER TABLE productos ADD FOREIGN KEY (imagen_id) REFERENCES imagenes_prod_productores(id) ON DELETE SET NULL;
