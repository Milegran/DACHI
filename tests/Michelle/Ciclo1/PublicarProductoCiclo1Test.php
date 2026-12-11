<?php
require_once __DIR__ . '/../PublicarProductoCasos.php';
require_once __DIR__ . '/ProductorProductoServiceCiclo1.php';

/**
 * Ciclo 1 - CU-06 Publicar producto, antes de corregir el defecto D-3.
 * Usa la copia del servicio sin la correccion, asi que TC-032 (cantidad decimal) falla:
 * el producto con cantidad 2.5 se registra en vez de rechazarse. Los otros 11 casos pasan.
 * Cada caso corre la prueba escrita en PublicarProductoCasos.php.
 */
final class PublicarProductoCiclo1Test extends PublicarProductoCasos
{
    protected function crearServicio(mysqli $db): object
    {
        return new ProductorProductoServiceCiclo1($db);
    }

    /** TC-025 Flujo principal: todos los datos válidos */
    public function testTC025_FlujoPrincipalQuedaPendiente(): void
    {
        parent::testTC025_FlujoPrincipalQuedaPendiente();
    }

    /** TC-026 Nombre: 2 letras (mín-) */
    public function testTC026_Nombre2LetrasSeRechaza(): void
    {
        parent::testTC026_Nombre2LetrasSeRechaza();
    }

    /** TC-027 Nombre: 31 letras (máx+) */
    public function testTC027_Nombre31LetrasSeRechaza(): void
    {
        parent::testTC027_Nombre31LetrasSeRechaza();
    }

    /** TC-028 Nombre con números */
    public function testTC028_NombreConNumerosSeRechaza(): void
    {
        parent::testTC028_NombreConNumerosSeRechaza();
    }

    /** TC-029 Precio: 0 (mín-) */
    public function testTC029_Precio0SeRechaza(): void
    {
        parent::testTC029_Precio0SeRechaza();
    }

    /** TC-030 Precio en notación científica */
    public function testTC030_PrecioNotacionCientificaSeRechaza(): void
    {
        parent::testTC030_PrecioNotacionCientificaSeRechaza();
    }

    /** TC-031 Cantidad: 0 (mín-) */
    public function testTC031_Cantidad0SeRechaza(): void
    {
        parent::testTC031_Cantidad0SeRechaza();
    }

    /** TC-032 Cantidad decimal */
    public function testTC032_CantidadDecimalSeRechaza(): void
    {
        parent::testTC032_CantidadDecimalSeRechaza();
    }

    /** TC-033 Descripción: 39 palabras (mín-) */
    public function testTC033_Descripcion39PalabrasSeRechaza(): void
    {
        parent::testTC033_Descripcion39PalabrasSeRechaza();
    }

    /** TC-034 Fotos: 1 foto (mín-) */
    public function testTC034_Fotos1SeRechaza(): void
    {
        parent::testTC034_Fotos1SeRechaza();
    }

    /** TC-035 Foto con formato no permitido */
    public function testTC035_FotoFormatoNoPermitidoSeRechaza(): void
    {
        parent::testTC035_FotoFormatoNoPermitidoSeRechaza();
    }

    /** TC-036 Todos los datos inválidos a la vez */
    public function testTC036_TodosLosDatosInvalidosMuestraElPrimerError(): void
    {
        parent::testTC036_TodosLosDatosInvalidosMuestraElPrimerError();
    }
}
