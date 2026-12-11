<?php
/**
 * Pruebas automatizadas de caja negra - CU-06 Publicar producto.
 * Se invoca ProductorProductoService::crear() como lo hace el formulario del productor,
 * con datos de entrada y se compara el resultado devuelto. Todo corre dentro de una
 * transaccion que se revierte al terminar, asi que no deja datos en la base.
 *
 * Ejecutar:  php tests/run.php     (o  vendor/bin/phpunit  si PHPUnit esta instalado)
 */
require_once __DIR__ . '/../bootstrap.php';

class PublicarProductoTest extends DachiTestCase
{
    private mysqli $conn;
    private ProductorProductoService $servicio;
    private int $idProductor;
    private int $idCategoria;
    private int $idEstandar;
    private array $temporales = [];

    protected function setUp(): void
    {
        $this->conn = $GLOBALS['conn'];
        $this->conn->begin_transaction();
        $this->servicio = new ProductorProductoService($this->conn);
        $this->idProductor = (int) $this->conn->query('SELECT id_usuario FROM productos WHERE id_usuario > 0 LIMIT 1')->fetch_row()[0];
        $fila = $this->conn->query('SELECT id, id_categoria FROM productos_estandarizados WHERE id_categoria > 0 LIMIT 1')->fetch_row();
        $this->idEstandar = (int) $fila[0];
        $this->idCategoria = (int) $fila[1];
    }

    protected function tearDown(): void
    {
        $this->conn->rollback();
        foreach ($this->temporales as $ruta) {
            @unlink($ruta);
        }
    }

    // ---------- datos de apoyo ----------

    private function descripcion(int $palabras = 45): string
    {
        return trim(str_repeat('fresco cultivado localmente ', (int) ceil($palabras / 3)));
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre'         => 'Mango dulce',
            'descripcion'    => $this->descripcion(45),
            'precio'         => '0.75',
            'cantidad'       => '20',
            'unidad_vendida' => 'Unidad',
            'id_categoria'   => (string) $this->idCategoria,
            'id_producto_estandar' => (string) $this->idEstandar,
            'compromiso'     => '1',
        ], $cambios);
    }

    private function archivoTemporal(string $extension): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'dachi');
        // PNG valido de 1x1 pixel
        file_put_contents($ruta, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $this->temporales[] = $ruta;
        return $ruta . '|' . $extension;
    }

    /** Arma $_FILES['imagenes_fotos'] con las extensiones indicadas. */
    private function fotos(array $extensiones): array
    {
        $f = ['name' => [], 'tmp_name' => [], 'size' => [], 'error' => [], 'type' => []];
        foreach ($extensiones as $i => $ext) {
            [$ruta] = explode('|', $this->archivoTemporal($ext));
            $f['name'][]     = "foto$i.$ext";
            $f['tmp_name'][] = $ruta;
            $f['size'][]     = filesize($ruta);
            $f['error'][]    = UPLOAD_ERR_OK;
            $f['type'][]     = 'image/png';
        }
        return ['imagenes_fotos' => $f];
    }

    private function publicar(array $cambios = [], array $extFotos = ['png', 'png']): array
    {
        return $this->servicio->crear($this->datos($cambios), $this->fotos($extFotos), $this->idProductor, 'Productor de Prueba');
    }

    private function assertError(array $r, string $fragmento): void
    {
        $this->assertSame('error', $r['status'], 'Debia rechazar el producto.');
        $this->assertStringContainsString($fragmento, (string) ($r['message'] ?? ''));
    }

    private function estadoDelUltimoProducto(): string
    {
        $r = $this->conn->query('SELECT estado_aprobacion FROM productos ORDER BY id DESC LIMIT 1')->fetch_row();
        return (string) $r[0];
    }

    // ---------- los 12 escenarios ----------

    /** TC-001 Flujo principal: datos validos y 2 fotos -> producto pendiente de aprobacion. */
    public function testTC001_FlujoPrincipalQuedaPendiente(): void
    {
        $r = $this->publicar();
        $this->assertSame('success', $r['status'], $r['message'] ?? '');
        $this->assertSame('pendiente', $this->estadoDelUltimoProducto());
    }

    /** TC-002 Nombre vacio -> error de campo obligatorio. */
    public function testTC002_NombreVacio(): void
    {
        $this->assertError($this->publicar(['nombre' => '']), 'obligatorio');
    }

    /** TC-003 Valor limite: nombre con 3 letras (minimo) -> se acepta. */
    public function testTC003_NombreMinimoTresLetras(): void
    {
        // La uva se vende por peso, por eso la unidad es libra.
        $r = $this->publicar(['nombre' => 'Uva', 'unidad_vendida' => 'lb']);
        $this->assertSame('success', $r['status'], $r['message'] ?? '');
    }

    /** TC-004 Valor limite: nombre con 2 letras (minimo - 1) -> se rechaza. */
    public function testTC004_NombreDosLetrasSeRechaza(): void
    {
        $this->assertError($this->publicar(['nombre' => 'Ñe']), '3');
    }

    /** TC-005 Valor limite: nombre con 30 letras (maximo) -> se acepta. */
    public function testTC005_NombreMaximoTreintaLetras(): void
    {
        $r = $this->publicar(['nombre' => str_repeat('a', 30)]);
        $this->assertSame('success', $r['status'], $r['message'] ?? '');
    }

    /** TC-006 Valor limite: nombre con 31 letras (maximo + 1) -> se rechaza. */
    public function testTC006_NombreTreintaYUnaLetrasSeRechaza(): void
    {
        $this->assertError($this->publicar(['nombre' => str_repeat('a', 31)]), '30');
    }

    /** TC-007 Clase invalida: nombre con numeros o simbolos -> se rechaza. */
    public function testTC007_NombreConNumerosSeRechaza(): void
    {
        $this->assertError($this->publicar(['nombre' => 'Mango123']), 'letras');
    }

    /** TC-008 Valor limite: precio 0 -> se rechaza. */
    public function testTC008_PrecioCeroSeRechaza(): void
    {
        $this->assertError($this->publicar(['precio' => '0']), 'mayor a 0');
    }

    /** TC-009 Clase invalida: precio en notacion cientifica "1e3" -> se rechaza. */
    public function testTC009_PrecioNotacionCientificaSeRechaza(): void
    {
        $r = $this->publicar(['precio' => '1e3']);
        $this->assertSame('error', $r['status'], 'El precio "1e3" no es un numero valido.');
    }

    /** TC-010 Valor limite: cantidad 0 -> se rechaza. */
    public function testTC010_CantidadCeroSeRechaza(): void
    {
        $this->assertError($this->publicar(['cantidad' => '0']), 'cantidad');
    }

    /** TC-011 Regla de negocio: una sola foto -> se rechaza (minimo 2). */
    public function testTC011_UnaSolaFotoSeRechaza(): void
    {
        $this->assertError($this->publicar([], ['png']), '2 imágenes');
    }

    /** TC-012 Clase invalida: foto con formato no permitido (.sql) -> se rechaza. */
    public function testTC012_FotoFormatoNoPermitidoSeRechaza(): void
    {
        $this->assertError($this->publicar([], ['png', 'sql']), 'JPG, PNG o WEBP');
    }
}
