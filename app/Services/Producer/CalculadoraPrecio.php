<?php

/**
 * Recomienda el precio de venta a partir de lo que le costo producir al productor,
 * la cantidad que tiene, las horas de trabajo y el esfuerzo.
 *
 *   mano de obra   = horas x tarifa por hora x factor de esfuerzo
 *   costo total    = costo por unidad x cantidad + mano de obra
 *   costo real     = costo total / cantidad
 *   precio minimo  = costo real / (1 - comision)                 (no pierde dinero)
 *   precio recomendado = costo real / ((1 - comision) x (1 - margen)), redondeado hacia arriba a 0.05
 */
class CalculadoraPrecio
{
    public const TARIFA_HORA = 2.50;
    public const MARGEN = 0.20;
    public const ESFUERZO = ['poco' => 1.0, 'normal' => 1.25, 'mucho' => 1.5];

    /**
     * @return array<string,mixed>
     */
    public static function calcular(float $costoUnitario, int $cantidad, float $horas, string $esfuerzo, float $comisionPorcentaje): array
    {
        if ($cantidad < 1 || $cantidad > 99999) {
            return ['ok' => false, 'message' => 'Escribe primero cuántas unidades tienes para vender.'];
        }
        if ($costoUnitario < 0 || $costoUnitario > 9999.99 || $horas < 0 || $horas > 9999) {
            return ['ok' => false, 'message' => 'Revisa el costo y las horas de trabajo.'];
        }
        if ($costoUnitario <= 0 && $horas <= 0) {
            return ['ok' => false, 'message' => 'Escribe lo que te cuesta producirlo o las horas que le dedicaste.'];
        }
        $factor = self::ESFUERZO[$esfuerzo] ?? self::ESFUERZO['normal'];
        $comision = max(0.0, min(30.0, $comisionPorcentaje)) / 100;

        $manoDeObra = $horas * self::TARIFA_HORA * $factor;
        $costoTotal = $costoUnitario * $cantidad + $manoDeObra;
        $costoReal = $costoTotal / $cantidad;
        $precioMinimo = $costoReal / (1 - $comision);
        $precioRecomendado = $costoReal / ((1 - $comision) * (1 - self::MARGEN));
        $precioRecomendado = ceil($precioRecomendado * 20 - 0.000001) / 20;
        $precioMinimo = ceil($precioMinimo * 100 - 0.000001) / 100;
        $gananciaUnidad = $precioRecomendado * (1 - $comision) - $costoReal;

        return [
            'ok' => true,
            'mano_de_obra' => round($manoDeObra, 2),
            'costo_total' => round($costoTotal, 2),
            'costo_real_unidad' => round($costoReal, 2),
            'precio_minimo' => round($precioMinimo, 2),
            'precio_recomendado' => round($precioRecomendado, 2),
            'ganancia_unidad' => round($gananciaUnidad, 2),
            'ganancia_total' => round($gananciaUnidad * $cantidad, 2),
            'comision_porcentaje' => round($comision * 100, 2),
        ];
    }
}
