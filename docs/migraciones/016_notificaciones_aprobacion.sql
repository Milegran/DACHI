-- 016: Tabla de notificaciones para el flujo de aprobacion de productos.
-- Eventos notificables: producto creado (pendiente, SLA 3 dias), aprobado,
-- rechazado, aprobado automaticamente por vencimiento del plazo.

CREATE TABLE IF NOT EXISTS `notificaciones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_usuario` int(11) NOT NULL,
  `tipo` varchar(30) NOT NULL DEFAULT 'info',
  `titulo` varchar(150) NOT NULL,
  `mensaje` varchar(500) NOT NULL DEFAULT '',
  `destino` varchar(255) NOT NULL DEFAULT '',
  `id_producto` int(11) DEFAULT NULL,
  `id_productor` int(11) DEFAULT NULL,
  `leida` tinyint(1) NOT NULL DEFAULT 0,
  `creada_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_usuario` (`id_usuario`, `leida`),
  KEY `idx_notif_producto` (`id_producto`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;