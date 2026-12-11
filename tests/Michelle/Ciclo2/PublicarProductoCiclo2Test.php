<?php
require_once __DIR__ . '/../PublicarProductoCasos.php';
require_once __DIR__ . '/../../../app/Services/Producer/ProductorProductoService.php';

/**
 * Ciclo 2 - CU-06 Publicar producto, con el defecto D-3 corregido (commit a9b0c70).
 * Usa el servicio real de la aplicacion; los 12 casos pasan.
 */
final class PublicarProductoCiclo2Test extends PublicarProductoCasos
{
    protected function crearServicio(mysqli $db): object
    {
        return new ProductorProductoService($db);
    }
}
