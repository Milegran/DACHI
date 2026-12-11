<?php
/**
 * Mini marco de pruebas con los mismos nombres de metodos que PHPUnit
 * (assertSame, assertTrue, assertStringContainsString...). Se usa solo cuando
 * PHPUnit no esta instalado; si lo esta, bootstrap.php usa el TestCase real.
 */
class DachiTestCaseShim
{
    protected function assertSame($esperado, $real, string $msg = ''): void
    {
        if ($esperado !== $real) {
            throw new AssertionError(($msg !== '' ? $msg . ' ' : '') . 'Esperado ' . var_export($esperado, true) . ' pero fue ' . var_export($real, true));
        }
    }

    protected function assertTrue($valor, string $msg = ''): void
    {
        $this->assertSame(true, $valor, $msg);
    }

    protected function assertStringContainsString(string $aguja, string $pajar, string $msg = ''): void
    {
        if (mb_stripos($pajar, $aguja) === false) {
            throw new AssertionError(($msg !== '' ? $msg . ' ' : '') . 'El texto "' . $pajar . '" no contiene "' . $aguja . '"');
        }
    }

    protected function setUp(): void {}
    protected function tearDown(): void {}

    public function ejecutar(string $metodo): void
    {
        $this->setUp();
        try {
            $this->$metodo();
        } finally {
            $this->tearDown();
        }
    }
}
