-- Observación de mercado aportada por el usuario: 4–5 plátanos por B/. 1.
CREATE TABLE IF NOT EXISTS referencias_precio_mercado (
  id INT NOT NULL AUTO_INCREMENT,
  termino_producto VARCHAR(100) NOT NULL,
  unidad_vendida VARCHAR(30) NOT NULL,
  precio_minimo DECIMAL(10,2) NOT NULL,
  precio_maximo DECIMAL(10,2) NOT NULL,
  fuente VARCHAR(180) NOT NULL,
  fecha_referencia DATE NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_referencia_termino_unidad_fecha (termino_producto, unidad_vendida, fecha_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO referencias_precio_mercado
  (termino_producto, unidad_vendida, precio_minimo, precio_maximo, fuente, fecha_referencia, activo)
VALUES
  ('platano', 'Unidad', 0.20, 0.25, 'Observación del usuario: 4 a 5 unidades por B/. 1.00', '2026-12-09', 1)
ON DUPLICATE KEY UPDATE
  precio_minimo = VALUES(precio_minimo),
  precio_maximo = VALUES(precio_maximo),
  fuente = VALUES(fuente),
  activo = VALUES(activo);
