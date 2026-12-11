<?php
/**
 * Arranque de las pruebas automatizadas de DACHI.
 * Usa PHPUnit si esta disponible (vendor/autoload.php); si no, el mini marco local.
 */
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}
if (class_exists('PHPUnit\Framework\TestCase')) {
    class_alias('PHPUnit\Framework\TestCase', 'DachiTestCase');
} else {
    require_once __DIR__ . '/TestCaseShim.php';
    class_alias('DachiTestCaseShim', 'DachiTestCase');
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli('127.0.0.1', 'root', '', 'dachitos', 3306);
if ($conn->connect_errno) {
    fwrite(STDERR, "No se pudo conectar a la base de datos dachitos: {$conn->connect_error}\n");
    exit(2);
}
$conn->set_charset('utf8mb4');
$GLOBALS['conn'] = $conn;

require_once __DIR__ . '/../app/Services/Producer/ProductorProductoService.php';
