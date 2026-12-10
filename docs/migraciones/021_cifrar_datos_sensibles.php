<?php
/**
 * 021 - Cifra en reposo los datos sensibles ya existentes.
 *
 * Uso (solo consola):  php docs/migraciones/021_cifrar_datos_sensibles.php
 * Idempotente: los valores que ya tienen el prefijo "v1:" se omiten.
 * Requiere haber aplicado antes 020_mfa_cifrado.sql.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../app/Core/Database.php';
require_once __DIR__ . '/../../app/Security/Cifrado.php';

$conn = Database::getInstance()->connection();
$campos = ['cedula', 'datos_bancarios'];
$total = 0;

foreach ($campos as $campo) {
    $resultado = $conn->query("SELECT id, `$campo` AS valor FROM usuarios WHERE `$campo` IS NOT NULL AND `$campo` <> '' AND `$campo` NOT LIKE 'v1:%'");
    $stmt = $conn->prepare("UPDATE usuarios SET `$campo` = ? WHERE id = ?");
    while ($fila = $resultado->fetch_assoc()) {
        $cifrado = Cifrado::cifrar((string) $fila['valor']);
        $id = (int) $fila['id'];
        $stmt->bind_param('si', $cifrado, $id);
        $stmt->execute();
        $total++;
    }
    $stmt->close();
}

echo "Registros cifrados: {$total}" . PHP_EOL;
echo 'Clave: ' . (getenv('DACHI_ENC_KEY') ? 'variable DACHI_ENC_KEY' : Cifrado::rutaArchivoClave()) . PHP_EOL;
