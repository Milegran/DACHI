-- Entregas programadas: fecha limite de entrega, minimo por productor y ventanas de despacho.
-- Ejecutar una sola vez sobre la base dachitos.

ALTER TABLE `pedidos`
  ADD COLUMN `fecha_limite_entrega` DATE DEFAULT NULL AFTER `estado`;

ALTER TABLE `usuarios`
  ADD COLUMN `pedido_minimo` DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER `practicas_produccion`;

CREATE TABLE IF NOT EXISTS `ventanas_despacho` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dia_semana` tinyint(1) NOT NULL COMMENT '1=Lunes, 2=Martes, ..., 7=Domingo',
  `hora_corte` time NOT NULL COMMENT 'Corte (cutoff) de pedidos para la ventana',
  `dias_preparacion` tinyint(2) NOT NULL DEFAULT 1 COMMENT 'Holgura del productor antes del recojo',
  `zona` varchar(80) DEFAULT NULL COMMENT 'Opcional: zona geografica de cobertura',
  `activa` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Ventanas por defecto: Martes y Viernes 10:00 con 1 dia de preparacion.
INSERT INTO `ventanas_despacho` (`dia_semana`, `hora_corte`, `dias_preparacion`, `zona`, `activa`) VALUES
  (2, '10:00:00', 1, NULL, 1),
  (5, '10:00:00', 1, NULL, 1);
