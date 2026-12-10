<?php

/**
 * TOTP (RFC 6238) compatible con Google Authenticator, Microsoft
 * Authenticator, Authy, 1Password, etc. SHA-1, 6 digitos, 30 segundos.
 * Implementacion nativa: sin dependencias externas.
 */
final class Totp
{
    private const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const PERIODO = 30;
    private const DIGITOS = 6;

    /** Secreto aleatorio de 160 bits en base32. */
    public static function generarSecreto(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function pasoActual(?int $ahora = null): int
    {
        return intdiv($ahora ?? time(), self::PERIODO);
    }

    public static function codigo(string $secreto, int $paso): string
    {
        $clave = self::base32Decode($secreto);
        $contador = pack('N*', 0, $paso);
        $hash = hash_hmac('sha1', $contador, $clave, true);
        $offset = ord($hash[19]) & 0x0F;
        $binario = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string) ($binario % (10 ** self::DIGITOS)), self::DIGITOS, '0', STR_PAD_LEFT);
    }

    /**
     * Verifica un codigo con tolerancia de +-1 paso (reloj desfasado).
     * Devuelve el paso aceptado o null. Rechaza pasos <= $ultimoPaso
     * para impedir reutilizar un codigo ya usado (replay).
     */
    public static function verificar(string $secreto, string $codigo, ?int $ultimoPaso = null): ?int
    {
        $codigo = preg_replace('/\s+/', '', $codigo) ?? '';
        if (!preg_match('/^\d{6}$/', $codigo)) {
            return null;
        }
        $actual = self::pasoActual();
        for ($desfase = -1; $desfase <= 1; $desfase++) {
            $paso = $actual + $desfase;
            if ($ultimoPaso !== null && $paso <= $ultimoPaso) {
                continue;
            }
            if (hash_equals(self::codigo($secreto, $paso), $codigo)) {
                return $paso;
            }
        }
        return null;
    }

    public static function uri(string $secreto, string $cuenta, string $emisor = 'DACHI'): string
    {
        return 'otpauth://totp/' . rawurlencode($emisor . ':' . $cuenta)
            . '?secret=' . $secreto
            . '&issuer=' . rawurlencode($emisor)
            . '&algorithm=SHA1&digits=' . self::DIGITOS . '&period=' . self::PERIODO;
    }

    public static function base32Encode(string $datos): string
    {
        $bits = '';
        foreach (str_split($datos) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $salida = '';
        foreach (str_split($bits, 5) as $grupo) {
            $salida .= self::ALFABETO[bindec(str_pad($grupo, 5, '0'))];
        }
        return $salida;
    }

    public static function base32Decode(string $texto): string
    {
        $texto = strtoupper(preg_replace('/[\s=]/', '', $texto) ?? '');
        $bits = '';
        foreach (str_split($texto) as $caracter) {
            $valor = strpos(self::ALFABETO, $caracter);
            if ($valor === false) {
                return '';
            }
            $bits .= str_pad(decbin($valor), 5, '0', STR_PAD_LEFT);
        }
        $salida = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $salida .= chr(bindec($byte));
            }
        }
        return $salida;
    }
}
