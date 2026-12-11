<?php

/**
 * Recomienda como vender un producto (kilo, libra, litro, docena, unidad o caja)
 * segun el nombre del producto y su categoria. Es una ayuda: el productor
 * siempre puede elegir otra unidad (excepto el tomate, que solo va por peso).
 *
 * Reglas, de la mas especifica a la mas general:
 *   1. Palabras del nombre del producto (leche -> Litro, huevos -> Docena...).
 *   2. Categoria del producto (Lacteos -> Litro, Carnes -> lb...).
 *   3. Si no hay regla, no se recomienda nada.
 */
class RecomendadorUnidad
{
    public const UNIDADES = ['Kg', 'lb', 'Docena', 'Unidad', 'Litro', 'Caja'];

    /** palabra del nombre => [recomendada, alternativas, motivo] */
    private const POR_PRODUCTO = [
        ['leche', 'Litro', ['Caja', 'Unidad'], 'La leche se vende por litro.'],
        ['yogur', 'Litro', ['Unidad'], 'El yogur se vende por litro o por envase.'],
        ['jugo', 'Litro', ['Unidad', 'Caja'], 'Los jugos se venden por litro.'],
        ['aceite', 'Litro', ['Unidad'], 'El aceite se vende por litro.'],
        ['vinagre', 'Litro', ['Unidad'], 'El vinagre se vende por litro.'],
        ['huevo', 'Docena', ['Unidad', 'Caja'], 'Los huevos se venden por docena.'],
        ['queso', 'lb', ['Kg', 'Unidad'], 'El queso se vende por peso.'],
        ['mantequilla', 'lb', ['Kg', 'Unidad'], 'La mantequilla se vende por peso.'],
        ['carne', 'lb', ['Kg'], 'La carne se vende por peso.'],
        ['pollo', 'lb', ['Kg', 'Unidad'], 'El pollo se vende por peso.'],
        ['cerdo', 'lb', ['Kg'], 'El cerdo se vende por peso.'],
        ['pescado', 'lb', ['Kg'], 'El pescado se vende por peso.'],
        ['camaron', 'lb', ['Kg'], 'Los camarones se venden por peso.'],
        ['chorizo', 'lb', ['Kg', 'Unidad'], 'Los embutidos se venden por peso.'],
        ['tomat', 'lb', ['Kg'], 'El tomate se vende por peso (libra o kilo).'],
        ['uva', 'lb', ['Kg'], 'Las uvas se venden por peso (libra o kilo).'],
        ['platano', 'Docena', ['Unidad', 'lb'], 'El plátano se vende por docena o por unidad.'],
        ['banano', 'Docena', ['Unidad', 'lb'], 'El banano se vende por docena o por unidad.'],
        ['guineo', 'Docena', ['Unidad', 'lb'], 'El guineo se vende por docena o por unidad.'],
        ['aguacate', 'Unidad', ['lb', 'Docena'], 'El aguacate se vende por unidad o por peso.'],
        ['pina', 'Unidad', ['Docena'], 'La piña se vende por unidad.'],
        ['sandia', 'Unidad', ['Kg'], 'La sandía se vende por unidad.'],
        ['melon', 'Unidad', ['Kg'], 'El melón se vende por unidad.'],
        ['papaya', 'Unidad', ['lb'], 'La papaya se vende por unidad o por peso.'],
        ['limon', 'Docena', ['lb', 'Unidad'], 'Los limones se venden por docena o por peso.'],
        ['naranja', 'Docena', ['lb', 'Unidad'], 'Las naranjas se venden por docena o por peso.'],
        ['lechuga', 'Unidad', ['lb'], 'La lechuga se vende por unidad.'],
        ['repollo', 'Unidad', ['lb'], 'El repollo se vende por unidad.'],
        ['culantro', 'Unidad', ['Docena'], 'Las hierbas se venden por manojo (unidad).'],
        ['cilantro', 'Unidad', ['Docena'], 'Las hierbas se venden por manojo (unidad).'],
        ['albahaca', 'Unidad', ['Docena'], 'Las hierbas se venden por manojo (unidad).'],
        ['miel', 'Unidad', ['Litro', 'Caja'], 'La miel se vende por frasco (unidad).'],
        ['cafe', 'lb', ['Kg', 'Unidad'], 'El café se vende por peso o por bolsa.'],
        ['cacao', 'lb', ['Kg'], 'El cacao se vende por peso.'],
        ['arroz', 'lb', ['Kg'], 'El arroz se vende por peso.'],
        ['frijol', 'lb', ['Kg'], 'Los frijoles se venden por peso.'],
        ['maiz', 'lb', ['Kg'], 'El maíz se vende por peso.'],
    ];

    /** Productos que solo pueden venderse por peso (libra o kilo): no tiene sentido venderlos por unidad, docena, litro o caja. */
    private const SOLO_POR_PESO = ['tomat', 'uva', 'carne', 'cerdo', 'pescado', 'camaron', 'arroz', 'frijol', 'cacao'];

    /** palabra del nombre de la categoria => [recomendada, alternativas, motivo] */
    private const POR_CATEGORIA = [
        ['lacteo', 'Litro', ['Unidad', 'lb'], 'Los lácteos suelen venderse por litro.'],
        ['leche', 'Litro', ['Caja', 'Unidad'], 'La leche se vende por litro.'],
        ['huevo', 'Docena', ['Unidad', 'Caja'], 'Los huevos se venden por docena.'],
        ['carne', 'lb', ['Kg'], 'Las carnes y embutidos se venden por peso.'],
        ['fruta', 'Unidad', ['Docena', 'lb'], 'Las frutas se venden por unidad, docena o peso.'],
        ['verdura', 'lb', ['Kg', 'Unidad'], 'Las verduras se venden por peso.'],
        ['vegetal', 'lb', ['Kg', 'Unidad'], 'Los vegetales se venden por peso.'],
        ['tuberculo', 'lb', ['Kg'], 'Los tubérculos y raíces se venden por peso.'],
        ['hierba', 'Unidad', ['Docena'], 'Las hierbas se venden por manojo (unidad).'],
        ['grano', 'lb', ['Kg'], 'Los granos se venden por peso.'],
        ['cafe', 'lb', ['Kg', 'Unidad'], 'El café se vende por peso o por bolsa.'],
        ['cacao', 'lb', ['Kg'], 'El cacao se vende por peso.'],
        ['semilla', 'lb', ['Kg', 'Unidad'], 'Las semillas se venden por peso o por bolsa.'],
        ['miel', 'Unidad', ['Litro', 'Caja'], 'La miel y sus derivados se venden por frasco (unidad).'],
        ['especia', 'Unidad', ['lb'], 'Las especias se venden por bolsa o frasco (unidad).'],
    ];

    /** Reglas para que la pantalla calcule la sugerencia al instante (misma fuente que recomendar()). */
    public static function reglas(): array
    {
        return ['producto' => self::POR_PRODUCTO, 'categoria' => self::POR_CATEGORIA, 'solo_peso' => self::SOLO_POR_PESO];
    }

    /** true si el nombre corresponde a un producto que solo se vende por libra o kilo. */
    public static function soloPorPeso(string $nombre): bool
    {
        $normalizado = self::normalizar($nombre);
        foreach (self::SOLO_POR_PESO as $palabra) {
            if ($normalizado !== '' && preg_match('/(^| )' . preg_quote($palabra, '/') . '/', $normalizado)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{recomendada:?string, alternativas:array<int,string>, motivo:string, fuente:string}
     */
    public static function recomendar(string $nombreProducto, string $nombreCategoria = ''): array
    {
        $nombre = self::normalizar($nombreProducto);
        $categoria = self::normalizar($nombreCategoria);

        foreach (self::POR_PRODUCTO as [$palabra, $unidad, $alternativas, $motivo]) {
            if ($nombre !== '' && str_contains($nombre, $palabra)) {
                return self::resultado($unidad, $alternativas, $motivo, 'producto');
            }
        }
        foreach (self::POR_CATEGORIA as [$palabra, $unidad, $alternativas, $motivo]) {
            if ($categoria !== '' && str_contains($categoria, $palabra)) {
                return self::resultado($unidad, $alternativas, $motivo, 'categoria');
            }
        }
        return ['recomendada' => null, 'alternativas' => [], 'motivo' => '', 'fuente' => 'ninguna'];
    }

    private static function resultado(string $unidad, array $alternativas, string $motivo, string $fuente): array
    {
        return ['recomendada' => $unidad, 'alternativas' => $alternativas, 'motivo' => $motivo, 'fuente' => $fuente];
    }

    private static function normalizar(string $texto): string
    {
        $texto = mb_strtolower(trim($texto));
        $sinTildes = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = $sinTildes !== false && $sinTildes !== '' ? $sinTildes : $texto;
        return preg_replace('/[^a-z0-9 ]/', '', $texto) ?? '';
    }
}
