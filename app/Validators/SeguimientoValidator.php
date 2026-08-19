<?php

class SeguimientoValidator
{
    public function validarDireccion(
        string $provincia,
        string $distrito,
        string $corregimiento,
        string $detalle,
        string $referencia = '',
        string $latitud = '',
        string $longitud = ''
    ): ?string {
        $campos = [
            'provincia' => [$provincia, 2, 50],
            'distrito' => [$distrito, 2, 20],
            'corregimiento' => [$corregimiento, 2, 50]
        ];

        foreach ($campos as $nombre => [$valor, $minimo, $maximo]) {
            $largo = mb_strlen(trim($valor));
            if ($largo < $minimo || $largo > $maximo) {
                return "El campo $nombre no tiene una longitud valida";
            }
        }

        $largoDetalle = mb_strlen(trim($detalle));
        if ($largoDetalle < 5 || $largoDetalle > 250) {
            return "El detalle de la direccion debe tener entre 5 y 250 caracteres";
        }

        if ($referencia !== '' && mb_strlen(trim($referencia)) > 250) {
            return "La referencia de la direccion es demasiado larga";
        }

        if ($latitud !== '' && (!is_numeric($latitud) || (float) $latitud < -90 || (float) $latitud > 90)) {
            return "La latitud no es valida";
        }

        if ($longitud !== '' && (!is_numeric($longitud) || (float) $longitud < -180 || (float) $longitud > 180)) {
            return "La longitud no es valida";
        }

        return null;
    }
}
