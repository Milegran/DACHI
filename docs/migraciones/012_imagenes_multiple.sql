ALTER TABLE `imagenes`
  DROP INDEX `id_producto`,
  ADD COLUMN `orden` int(11) NOT NULL DEFAULT 0 AFTER `ruta`,
  ADD KEY `idx_imagenes_producto` (`id_producto`);
