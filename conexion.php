<?php

/**
 * Punto unico de infraestructura.
 *
 * Todas las paginas incluyen este archivo y reciben la misma instancia de
 * Database::getInstance() durante la peticion. Esto aplica el Singleton de
 * forma uniforme a login, panel, catalogo, carrito y seguimiento.
 *
 * Tambien arranca el bootstrap de seguridad: cabeceras, HTTPS y configuracion
 * de sesion con cookies endurecidas (HttpOnly, Secure, SameSite).
 */
require_once __DIR__ . '/app/Security/Bootstrap.php';
SecurityBootstrap::init();

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Helpers/ImagenHelper.php';

try {
    $conn = Database::getInstance()->connection();
} catch (RuntimeException $exception) {
    http_response_code(500);
    die(json_encode(["status" => "error", "message" => $exception->getMessage()]));
}
?>
