<?php

/**
 * Distancia entre la provincia del productor y la del consumidor.
 * Define el minimo de compra y los dias extra de transito del pedido.
 *
 * Niveles: 0 misma provincia · 1 misma zona · 2 zonas distintas · 3 extremos (occidente-oriente).
 */
final class DistanciaEntrega
{
    private const ZONAS = [
        'bocas del toro' => 'occidente',
        'chiriqui' => 'occidente',
        'veraguas' => 'occidente',
        'cocle' => 'centro',
        'herrera' => 'centro',
        'los santos' => 'centro',
        'colon' => 'centro',
        'panama oeste' => 'centro',
        'panama' => 'centro',
        'darien' => 'oriente',
    ];

    /** Minimo de compra (B/.) por nivel de distancia, por productor. */
    private const MINIMOS = [0 => 0.0, 1 => 3.0, 2 => 8.0, 3 => 15.0];

    /** Dias extra de transito despues de la recogida. */
    private const DIAS = [0 => 0, 1 => 1, 2 => 2, 3 => 3];

    private const ETIQUETAS = [0 => 'misma provincia', 1 => 'provincias cercanas', 2 => 'provincias lejanas', 3 => 'extremos del pais'];

    public static function normalizar(?string $provincia): string
    {
        return strtr(mb_strtolower(trim((string) $provincia), 'UTF-8'), [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
        ]);
    }

    /** Devuelve null si falta alguna provincia (no se puede calcular). */
    public static function nivel(?string $origen, ?string $destino): ?int
    {
        $o = self::normalizar($origen);
        $d = self::normalizar($destino);
        if ($o === '' || $d === '' || !isset(self::ZONAS[$o], self::ZONAS[$d])) {
            return null;
        }
        if ($o === $d) {
            return 0;
        }
        $zo = self::ZONAS[$o];
        $zd = self::ZONAS[$d];
        if ($zo === $zd) {
            return 1;
        }
        return ($zo === 'occidente' && $zd === 'oriente') || ($zo === 'oriente' && $zd === 'occidente') ? 3 : 2;
    }

    public static function minimo(?int $nivel): float
    {
        return self::MINIMOS[$nivel ?? 0] ?? 0.0;
    }

    public static function diasTransito(?int $nivel): int
    {
        return self::DIAS[$nivel ?? 0] ?? 0;
    }

    public static function etiqueta(?int $nivel): string
    {
        return self::ETIQUETAS[$nivel ?? 0] ?? '';
    }
}
