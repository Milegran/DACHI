-- =====================================================================
-- 024 - Fotos reales por categoria.
-- Reemplaza las ilustraciones SVG por defecto (023) por fotos JPG en
-- img/categorias/*.jpg. Solo cambia las categorias que siguen con su
-- SVG por defecto: si el admin ya subio otra foto, se respeta.
-- Fotos nuevas: Pexels (licencia libre, https://www.pexels.com/license/).
-- Cafe, Cacao, Miel, Verduras, Vegetales y Frutas reutilizan las fotos
-- de img/products/.
-- Para revertir: cambiar '.jpg' por '.svg' con el mismo UPDATE.
-- =====================================================================

UPDATE categorias
SET imagen = REPLACE(imagen, '.svg', '.jpg')
WHERE imagen LIKE 'img/categorias/%.svg';
