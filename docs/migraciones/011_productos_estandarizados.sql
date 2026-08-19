-- Fase Productos - Catálogo estandarizado de productos (2ª tabla de productos).
-- El nombre almacena mayúsculas y acentos originales; la unicidad (sin
-- diferenciar acentos ni mayúsculas/minúsculas) la garantiza la columna
-- nombre_norm (minúsculas sin acentos) con índice UNIQUE.
-- Los datos (siembra) se insertan desde run_migration_011.php junto con
-- la generación de la imagen placeholder por producto.
-- Ejecutar una sola vez sobre la base dachitos.

CREATE TABLE IF NOT EXISTS `productos_estandarizados` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_categoria` int(11) DEFAULT NULL,
  `nombre` varchar(150) NOT NULL,
  `nombre_norm` varchar(150) NOT NULL,
  `imagen` varchar(255) DEFAULT NULL,
  `estado` enum('activo','inactivo') NOT NULL DEFAULT 'activo',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_estandar_nombre_norm` (`nombre_norm`),
  KEY `idx_estandar_categoria` (`id_categoria`),
  CONSTRAINT `estandar_ibfk_categoria` FOREIGN KEY (`id_categoria`)
    REFERENCES `categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `productos`
  ADD COLUMN `id_producto_estandar` int(11) DEFAULT NULL AFTER `id_categoria`,
  ADD KEY `idx_productos_estandar_ref` (`id_producto_estandar`);

-- ============================================================
-- ROLLBACK (deshace la migracion):
--   ALTER TABLE `productos` DROP COLUMN `id_producto_estandar`;
--   DROP TABLE IF EXISTS `productos_estandarizados`;
-- ============================================================