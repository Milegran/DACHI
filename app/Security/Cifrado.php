<?php

/**
 * Cifrado en reposo de campos sensibles (AES-256-GCM, autenticado).
 *
 * Formato almacenado: "v1:" . base64(iv[12] | tag[16] | texto_cifrado)
 *
 * La clave (32 bytes) NUNCA vive en el repositorio ni dentro de htdocs:
 *   1) Variable de entorno DACHI_ENC_KEY (base64 de 32 bytes), o
 *   2) Archivo fuera de la raiz web: <xampp>/dachi-secrets/dachi.key
 *      (se crea automaticamente la primera vez en desarrollo).
 *
 * Los valores heredados sin prefijo "v1:" se devuelven tal cual al
 * descifrar, para poder migrar datos existentes sin cortar el servicio.
 */
final class Cifrado
{
    private const PREFIJO = 'v1:';
    private const ALGORITMO = 'aes-256-gcm';
    private static ?string $clave = null;

    public static function cifrar(?string $texto): ?string
    {
        if ($texto === null || $texto === '') {
            return $texto;
        }
        if (self::estaCifrado($texto)) {
            return $texto;
        }
        $iv = random_bytes(12);
        $tag = '';
        $cifrado = openssl_encrypt($texto, self::ALGORITMO, self::clave(), OPENSSL_RAW_DATA, $iv, $tag, 'dachi', 16);
        if ($cifrado === false) {
            throw new RuntimeException('No se pudo cifrar el dato');
        }
        return self::PREFIJO . base64_encode($iv . $tag . $cifrado);
    }

    public static function descifrar(?string $valor): ?string
    {
        if ($valor === null || $valor === '' || !self::estaCifrado($valor)) {
            return $valor;
        }
        $binario = base64_decode(substr($valor, strlen(self::PREFIJO)), true);
        if ($binario === false || strlen($binario) < 29) {
            return null;
        }
        $iv = substr($binario, 0, 12);
        $tag = substr($binario, 12, 16);
        $datos = substr($binario, 28);
        $texto = openssl_decrypt($datos, self::ALGORITMO, self::clave(), OPENSSL_RAW_DATA, $iv, $tag, 'dachi');
        return $texto === false ? null : $texto;
    }

    public static function estaCifrado(string $valor): bool
    {
        return str_starts_with($valor, self::PREFIJO);
    }

    private static function clave(): string
    {
        if (self::$clave !== null) {
            return self::$clave;
        }

        $env = getenv('DACHI_ENC_KEY');
        if (is_string($env) && $env !== '') {
            $clave = base64_decode($env, true);
            if ($clave === false || strlen($clave) !== 32) {
                throw new RuntimeException('DACHI_ENC_KEY debe ser base64 de 32 bytes');
            }
            return self::$clave = $clave;
        }

        $archivo = self::rutaArchivoClave();
        if (!is_file($archivo)) {
            $directorio = dirname($archivo);
            if (!is_dir($directorio) && !mkdir($directorio, 0700, true) && !is_dir($directorio)) {
                throw new RuntimeException('No se pudo crear el directorio de secretos');
            }
            $nueva = base64_encode(random_bytes(32));
            if (file_put_contents($archivo, $nueva, LOCK_EX) === false) {
                throw new RuntimeException('No se pudo crear la clave de cifrado');
            }
            @chmod($archivo, 0600);
        }

        $clave = base64_decode(trim((string) file_get_contents($archivo)), true);
        if ($clave === false || strlen($clave) !== 32) {
            throw new RuntimeException('Clave de cifrado invalida');
        }
        return self::$clave = $clave;
    }

    /**
     * Ruta de la clave: DACHI_ENC_KEY_FILE o <dos niveles sobre el proyecto>/dachi-secrets.
     * Con XAMPP queda en C:\xampp\dachi-secrets\dachi.key (fuera de htdocs).
     */
    public static function rutaArchivoClave(): string
    {
        $ruta = getenv('DACHI_ENC_KEY_FILE');
        if (is_string($ruta) && $ruta !== '') {
            return $ruta;
        }
        return dirname(__DIR__, 4) . DIRECTORY_SEPARATOR . 'dachi-secrets' . DIRECTORY_SEPARATOR . 'dachi.key';
    }
}
