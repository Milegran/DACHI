-- =====================================================================
-- 023 - Imagen por categoria (administrable desde Admin > Categorias).
-- La tienda del consumidor la usa en el menu "Categorias" y en los
-- circulos del inicio. Se cargan ilustraciones SVG por defecto
-- (img/categorias/*.svg); el admin puede reemplazarlas por una foto.
-- =====================================================================

ALTER TABLE categorias ADD COLUMN IF NOT EXISTS imagen VARCHAR(255) NULL AFTER descripcion;

UPDATE categorias SET imagen = 'img/categorias/verduras.svg'            WHERE id = 1  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/frutas.svg'              WHERE id = 2  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/cafe.svg'                WHERE id = 3  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/miel-y-derivados.svg'    WHERE id = 4  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/lacteos.svg'             WHERE id = 5  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/otros.svg'               WHERE id = 6  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/granos.svg'              WHERE id = 7  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/tuberculos-y-raices.svg' WHERE id = 8  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/hierbas.svg'             WHERE id = 9  AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/vegetales.svg'           WHERE id = 19 AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/semillas.svg'            WHERE id = 20 AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/leche.svg'               WHERE id = 21 AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/huevos.svg'              WHERE id = 22 AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/cacao.svg'               WHERE id = 23 AND (imagen IS NULL OR imagen = '');
UPDATE categorias SET imagen = 'img/categorias/especias.svg'            WHERE id = 24 AND (imagen IS NULL OR imagen = '');
