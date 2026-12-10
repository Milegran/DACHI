<?php

/**
 * Validacion centralizada de entradas de usuario (lista blanca).
 *
 * Todas las reglas rechazan en lugar de "limpiar": si un dato no cumple el
 * formato esperado se devuelve un error y no se procesa. Las consultas a la
 * base de datos siguen usando sentencias preparadas; esta capa evita que
 * datos malformados lleguen a la logica de negocio o se almacenen.
 */
final class Validador
{
    /** Letras (con acentos), espacios, apostrofo, punto y guion. */
    private const PATRON_NOMBRE = '/^[\p{L}][\p{L}\p{M} .\'\-]{0,59}$/u';
    /** Telefono de Panama: 7 u 8 digitos, opcionalmente con un guion. */
    private const PATRON_TELEFONO = '/^\d{3,4}-?\d{4}$/';
    /** Busqueda: letras, numeros, espacios y puntuacion basica. */
    private const PATRON_BUSQUEDA = '/^[\p{L}\p{M}\p{N} .,\'\-&]*$/u';

    /**
     * Valida nombre/apellido. Devuelve el valor normalizado o null.
     */
    public static function nombre(mixed $valor): ?string
    {
        $texto = self::texto($valor, 60);
        if ($texto === null || !preg_match(self::PATRON_NOMBRE, $texto)) {
            return null;
        }
        return $texto;
    }

    /**
     * Telefono: devuelve solo digitos (7-8) o null. Coincide con varchar(9).
     */
    public static function telefono(mixed $valor): ?string
    {
        $texto = self::texto($valor, 9);
        if ($texto === null || !preg_match(self::PATRON_TELEFONO, $texto)) {
            return null;
        }
        return str_replace('-', '', $texto);
    }

    /**
     * Termino de busqueda (puede ser vacio). Devuelve null si no es valido.
     */
    public static function busqueda(mixed $valor, int $max = 60): ?string
    {
        if (!is_string($valor)) {
            return $valor === null ? '' : null;
        }
        $texto = trim(preg_replace('/\s+/u', ' ', $valor) ?? '');
        if (mb_strlen($texto, 'UTF-8') > $max || !preg_match(self::PATRON_BUSQUEDA, $texto)) {
            return null;
        }
        return $texto;
    }

    /**
     * Entero positivo dentro de un rango, o null.
     */
    public static function entero(mixed $valor, int $min = 1, int $max = PHP_INT_MAX): ?int
    {
        if (is_int($valor)) {
            $numero = $valor;
        } elseif (is_string($valor) && preg_match('/^\d{1,10}$/', trim($valor))) {
            $numero = (int) trim($valor);
        } else {
            return null;
        }
        return ($numero >= $min && $numero <= $max) ? $numero : null;
    }

    /**
     * Valor perteneciente a una lista blanca, o null.
     */
    public static function enLista(mixed $valor, array $permitidos): mixed
    {
        return in_array($valor, $permitidos, true) ? $valor : null;
    }

    /**
     * Valida el perfil basico (nombre, apellido, telefono).
     * Devuelve ['ok' => bool, 'datos' => [...], 'error' => string].
     */
    public static function perfil(array $entrada): array
    {
        $nombre = self::nombre($entrada['nombre'] ?? null);
        $apellido = self::nombre($entrada['apellido'] ?? null);
        $telefono = self::telefono($entrada['telefono'] ?? null);

        $error = match (true) {
            $nombre === null => 'Nombre invalido: usa solo letras (maximo 60).',
            $apellido === null => 'Apellido invalido: usa solo letras (maximo 60).',
            $telefono === null => 'Telefono invalido: usa 7 u 8 digitos (ej. 6000-0000).',
            default => '',
        };

        return [
            'ok' => $error === '',
            'error' => $error,
            'datos' => ['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono],
        ];
    }

    private static function texto(mixed $valor, int $max): ?string
    {
        if (!is_string($valor)) {
            return null;
        }
        $texto = trim($valor);
        if ($texto === '' || mb_strlen($texto, 'UTF-8') > $max || preg_match('/[\x00-\x1F\x7F]/', $texto)) {
            return null;
        }
        return $texto;
    }
}
