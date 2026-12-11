-- 028: tabla de auditoria de logistica (CU-31 Gestionar entrega de pedidos).
-- Esta en dachitos.sql pero faltaba en las bases ya creadas, y sin ella
-- LogisticaAuditDecorator no podia registrar los cambios de estado (defecto del ciclo 1).
CREATE TABLE IF NOT EXISTS `logistica_auditoria` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `id_pedido` int(11) NOT NULL,
  `estado_anterior` varchar(50) DEFAULT NULL,
  `estado_nuevo` varchar(50) DEFAULT NULL,
  `accion` varchar(50) NOT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  `fecha_cambio` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_logistica_auditoria_pedido` (`id_pedido`),
  KEY `idx_logistica_auditoria_usuario` (`id_usuario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
