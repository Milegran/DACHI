-- Referencias de precios minoristas para sugerir precios competitivos en DACHI.
-- Fuentes consultadas en línea el 2026-12-09; precios por presentación comparable.
-- Las sugerencias consideran estos rangos y el costo registrado del productor.
-- Esta migración no reescribe precios publicados ni inventa costos.

INSERT INTO referencias_precio_mercado
  (termino_producto, unidad_vendida, precio_minimo, precio_maximo, fuente, fecha_referencia, activo)
VALUES
  ('platano', 'Unidad', 0.20, 0.25,
   'Observación del usuario: mercado local, 4–5 unidades por B/.1.00', '2026-12-09', 1),
  ('platano verde', 'Kg', 0.97, 1.34,
   'Super Xtra en línea (B/.0.44–0.52/lb) y PriceSmart (B/.3.09/2.3 kg)', '2026-12-09', 1),
  ('platano verde', 'lb', 0.44, 0.61,
   'Super Xtra en línea (B/.0.44–0.52/lb) y PriceSmart (B/.3.09/5 lb)', '2026-12-09', 1),
  ('tomate', 'Kg', 1.72, 2.89,
   'Super Xtra, PriceSmart y El Fuerte; tomate genérico por peso', '2026-12-09', 1),
  ('tomate', 'lb', 0.78, 1.31,
   'Super Xtra, PriceSmart y El Fuerte; tomate genérico por peso', '2026-12-09', 1)
ON DUPLICATE KEY UPDATE
  precio_minimo = VALUES(precio_minimo),
  precio_maximo = VALUES(precio_maximo),
  fuente = VALUES(fuente),
  activo = VALUES(activo);

