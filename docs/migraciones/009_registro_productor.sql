-- Fase Registro rediseñado - Datos del productor, referencia de dirección
-- y unidad de venta. Ejecutar una sola vez sobre la base dachitos.

-- ============================================================
-- 1. Perfil del productor sobre usuarios.
-- ============================================================
ALTER TABLE usuarios
  ADD COLUMN cedula VARCHAR(50) NULL DEFAULT NULL AFTER apellido,
  ADD COLUMN tipos_producto VARCHAR(255) NULL DEFAULT NULL AFTER google_id,
  ADD COLUMN nombre_negocio VARCHAR(120) NULL DEFAULT NULL AFTER tipos_producto,
  ADD COLUMN tipo_productor VARCHAR(60) NULL DEFAULT NULL AFTER nombre_negocio,
  ADD COLUMN descripcion_negocio TEXT NULL AFTER tipo_productor,
  ADD COLUMN finca_provincia VARCHAR(50) NULL DEFAULT NULL AFTER descripcion_negocio,
  ADD COLUMN finca_distrito VARCHAR(50) NULL DEFAULT NULL AFTER finca_provincia,
  ADD COLUMN finca_corregimiento VARCHAR(50) NULL DEFAULT NULL AFTER finca_distrito,
  ADD COLUMN finca_direccion VARCHAR(250) NULL DEFAULT NULL AFTER finca_corregimiento,
  ADD COLUMN finca_latitud DECIMAL(10,8) NULL DEFAULT NULL AFTER finca_direccion,
  ADD COLUMN finca_longitud DECIMAL(11,8) NULL DEFAULT NULL AFTER finca_latitud,
  ADD COLUMN despacho_direccion VARCHAR(250) NULL DEFAULT NULL AFTER finca_longitud,
  ADD COLUMN despacho_latitud DECIMAL(10,8) NULL DEFAULT NULL AFTER despacho_direccion,
  ADD COLUMN despacho_longitud DECIMAL(11,8) NULL DEFAULT NULL AFTER despacho_latitud;

-- ============================================================
-- 2. Referencia de ubicación para la dirección de entrega
--    del consumidor (ej. "frente a la panadería").
-- ============================================================
ALTER TABLE direccion
  ADD COLUMN referencia VARCHAR(250) NULL DEFAULT NULL AFTER detalle;

-- ============================================================
-- 3. Unidad de venta del producto (kg, unidad, docena...).
-- ============================================================
ALTER TABLE productos
  ADD COLUMN unidad_vendida VARCHAR(30) NULL DEFAULT NULL AFTER cantidad;

-- ============================================================
-- ROLLBACK (deshace la migracion):
--   ALTER TABLE productos DROP COLUMN unidad_vendida;
--   ALTER TABLE direccion DROP COLUMN referencia;
--   ALTER TABLE usuarios
--     DROP COLUMN despacho_longitud,
--     DROP COLUMN despacho_latitud,
--     DROP COLUMN despacho_direccion,
--     DROP COLUMN finca_longitud,
--     DROP COLUMN finca_latitud,
--     DROP COLUMN finca_direccion,
--     DROP COLUMN finca_corregimiento,
--     DROP COLUMN finca_distrito,
--     DROP COLUMN finca_provincia,
--     DROP COLUMN descripcion_negocio,
--     DROP COLUMN tipo_productor,
--     DROP COLUMN nombre_negocio,
--     DROP COLUMN tipos_producto,
--     DROP COLUMN cedula;
-- ============================================================