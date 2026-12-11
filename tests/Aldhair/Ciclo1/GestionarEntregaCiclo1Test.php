<?php
require_once __DIR__ . '/../GestionarEntregaCasos.php';
require_once __DIR__ . '/LogisticaCiclo1.php';

/**
 * Ciclo 1 - CU-31 Gestionar entrega de pedidos, antes de corregir los defectos.
 * Usa la copia del codigo de logistica sin corregir, asi que fallan 3 casos:
 *  - TC-013 (auditoria): el cambio queda sin el usuario que lo hizo.
 *  - TC-017 (direccion): el pedido pasa a en_transito sin direccion.
 *  - TC-020 (identificador): un pedido que no existe responde 'ok'.
 * Los otros 9 pasan: 75% de aprobacion.
 */
final class GestionarEntregaCiclo1Test extends GestionarEntregaCasos
{
    protected static function ciclo(): int
    {
        return 1;
    }

    protected function crearControlador(mysqli $db): LogisticaControllerInterface
    {
        $base = new LogisticaControllerCiclo1($db, new SistemaDachiFacade($db));
        return new LogisticaAuditDecoratorCiclo1(new LogisticaAuthDecoratorCiclo1($base), $db);
    }
}
