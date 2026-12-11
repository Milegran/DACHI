<?php
require_once __DIR__ . '/../PublicarProductoCasos.php';
require_once __DIR__ . '/ProductorProductoServiceCiclo1.php';

/**
 * Ciclo 1 - CU-06 Publicar producto, antes de corregir el defecto D-3.
 * Usa la copia del servicio sin la correccion, asi que TC-032 (cantidad decimal) falla:
 * el producto con cantidad 2.5 se registra en vez de rechazarse. Los otros 11 casos pasan.
 */
final class PublicarProductoCiclo1Test extends PublicarProductoCasos
{
    protected function crearServicio(mysqli $db): object
    {
        return new ProductorProductoServiceCiclo1($db);
    }
}
