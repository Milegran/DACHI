<?php

class CodigoProductoUtil
{
    private const PREFIJOS = [
        1  => 'VER',   // Verduras
        2  => 'FRU',   // Frutas
        3  => 'CAF',   // Café
        4  => 'MIE',   // Miel y Derivados
        5  => 'LAC',   // Lácteos
        6  => 'CAR',   // Carnes y Embutidos
        7  => 'GRA',   // Granos
        8  => 'TUB',   // Tubérculos y Raíces
        9  => 'HIE',   // Hierbas
        19 => 'HOR',   // Hortalizas
        20 => 'SEM',   // Semillas
        21 => 'LEC',   // Leche
        22 => 'HUE',   // Huevos
        23 => 'CAC',   // Cacao
        24 => 'ESP',   // Especias
    ];

    public static function prefijoCategoria(?int $idCategoria): string
    {
        return self::PREFIJOS[$idCategoria] ?? 'GEN';
    }

    public static function slugify(string $nombre): string
    {
        $s = mb_strtolower(trim($nombre));
        $s = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ', 'à', 'è', 'ì', 'ò', 'ù'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n', 'a', 'e', 'i', 'o', 'u'],
            $s
        );
        $s = preg_replace('/[^a-z0-9]+/', '', $s);
        return mb_substr($s ?? '', 0, 8) ?: 'PROD';
    }

    public static function generarCodigo(
        mysqli $conn,
        ?int $idCategoria,
        string $nombreReferencia
    ): string {
        $pref = self::prefijoCategoria($idCategoria);
        $slug = strtoupper(self::slugify($nombreReferencia));
        $base = $pref . '-' . $slug . '-';

        $stmt = $conn->prepare("SELECT codigo FROM productos WHERE codigo LIKE ?");
        $like = $base . '%';
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $res = $stmt->get_result();
        $max = 0;
        while ($f = $res->fetch_assoc()) {
            $num = (int) substr($f['codigo'], strlen($base));
            if ($num > $max) {
                $max = $num;
            }
        }
        $stmt->close();
        return $base . sprintf('%03d', $max + 1);
    }
}