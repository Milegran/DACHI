<?php
/**
 * Ejecuta las pruebas sin PHPUnit:  php tests/run.php [ruta_a_archivo_de_pruebas]
 * Imprime el resultado de cada escenario y el % de aprobacion del ciclo.
 */
require_once __DIR__ . '/bootstrap.php';

$archivos = $argv[1] ?? null ? [$argv[1]] : glob(__DIR__ . '/CU06/*Test.php');
$total = 0;
$aprobadas = 0;
foreach ($archivos as $archivo) {
    require_once $archivo;
    $clase = basename($archivo, '.php');
    $metodos = array_filter(get_class_methods($clase), fn($m) => str_starts_with($m, 'test'));
    sort($metodos);
    foreach ($metodos as $metodo) {
        $total++;
        $obj = new $clase();
        try {
            if (method_exists($obj, 'ejecutar')) {
                $obj->ejecutar($metodo);
            } else {
                $obj->$metodo();
            }
            $aprobadas++;
            echo "  [OK]    $metodo\n";
        } catch (Throwable $e) {
            echo "  [FALLA] $metodo -> " . $e->getMessage() . "\n";
        }
    }
}
$pct = $total > 0 ? round($aprobadas * 100 / $total, 1) : 0;
echo "\nAprobadas: $aprobadas de $total  =>  $pct % de aprobacion\n";
exit($aprobadas === $total ? 0 : 1);
