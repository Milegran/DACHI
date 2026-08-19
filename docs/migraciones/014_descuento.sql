ALTER TABLE `productos`
  ADD COLUMN `descuento` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `precio`;