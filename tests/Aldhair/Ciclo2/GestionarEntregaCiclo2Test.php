<?php
require_once __DIR__ . '/../GestionarEntregaCasos.php';
require_once __DIR__ . '/../../../app/Controllers/LogisticaController.php';

/**
 * Ciclo 2 - CU-31 Gestionar entrega de pedidos, con los defectos corregidos.
 * Usa el codigo real de la aplicacion, armado igual que en logistica.php
 * (controlador envuelto en el decorador de rol y el de auditoria). Pasan los 12.
 */
final class GestionarEntregaCiclo2Test extends GestionarEntregaCasos
{
    protected static function ciclo(): int
    {
        return 2;
    }

    protected function crearControlador(mysqli $db): LogisticaControllerInterface
    {
        $base = new LogisticaController($db, new SistemaDachiFacade($db));
        return new LogisticaAuditDecorator(new LogisticaAuthDecorator($base), $db);
    }
}
