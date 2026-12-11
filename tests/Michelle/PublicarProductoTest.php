<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/Services/Producer/ProductorProductoService.php';

/**
 * Pruebas automatizadas de caja negra - CU-06 Publicar producto (Michelle Granillo).
 * Cada prueba llama a ProductorProductoService::crear(), la misma funcion que usa el
 * formulario del productor, y compara la respuesta con el resultado esperado del plan.
 * Corren dentro de una transaccion que se revierte, asi que no dejan datos en la base.
 *
 * Configuracion: PRUEBAS UNIT/MICHELLEUNIT.xml
 */
final class PublicarProductoTest extends TestCase
{
    private mysqli $db;
    private ProductorProductoService $servicio;
    private int $idProductor;
    private int $idCategoria;
    private int $idEstandar;
    private array $temporales = [];

    protected function setUp(): void
    {
        mysqli_report(MYSQLI_REPORT_OFF);
        $this->db = new mysqli(
            getenv('DB_HOST') ?: '127.0.0.1',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'dachitos',
            (int) (getenv('DB_PORT') ?: 3306)
        );
        $this->db->set_charset('utf8mb4');
        $this->db->begin_transaction();
        $this->servicio = new ProductorProductoService($this->db);
        $this->idProductor = (int) $this->db->query('SELECT id_usuario FROM productos WHERE id_usuario > 0 LIMIT 1')->fetch_row()[0];
        $fila = $this->db->query('SELECT id, id_categoria FROM productos_estandarizados WHERE id_categoria > 0 LIMIT 1')->fetch_row();
        $this->idEstandar = (int) $fila[0];
        $this->idCategoria = (int) $fila[1];
    }

    protected function tearDown(): void
    {
        $this->db->rollback();
        $this->db->close();
        foreach ($this->temporales as $ruta) {
            @unlink($ruta);
        }
    }

    // ---------- datos de apoyo ----------

    private function descripcion(int $palabras): string
    {
        return trim(str_repeat('palabra ', $palabras));
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'nombre'               => 'Mango dulce',
            'descripcion'          => $this->descripcion(45),
            'precio'               => '0.75',
            'cantidad'             => '20',
            'unidad_vendida'       => 'Unidad',
            'id_categoria'         => (string) $this->idCategoria,
            'id_producto_estandar' => (string) $this->idEstandar,
            'compromiso'           => '1',
        ], $cambios);
    }

    /** Arma $_FILES['imagenes_fotos'] con las extensiones indicadas; $tamanos fuerza el peso de una foto. */
    private function fotos(array $extensiones, array $tamanos = []): array
    {
        $f = ['name' => [], 'tmp_name' => [], 'size' => [], 'error' => [], 'type' => []];
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        foreach ($extensiones as $i => $ext) {
            $ruta = tempnam(sys_get_temp_dir(), 'dachi');
            file_put_contents($ruta, $png);
            $this->temporales[] = $ruta;
            $f['name'][]     = "foto$i.$ext";
            $f['tmp_name'][] = $ruta;
            $f['size'][]     = $tamanos[$i] ?? filesize($ruta);
            $f['error'][]    = UPLOAD_ERR_OK;
            $f['type'][]     = 'image/png';
        }
        return ['imagenes_fotos' => $f];
    }

    private function publicar(array $cambios, array $extFotos, array $tamanos = []): array
    {
        return $this->servicio->crear($this->datos($cambios), $this->fotos($extFotos, $tamanos), $this->idProductor, 'Productor de Prueba');
    }

    private function assertSeAcepta(array $r): void
    {
        $this->assertSame('success', $r['status'], 'Debia registrar el producto. Mensaje: ' . ($r['message'] ?? ''));
    }

    private function assertSeRechaza(array $r, string $fragmento): void
    {
        $this->assertSame('error', $r['status'], 'Debia rechazar el producto pero lo registro.');
        $this->assertStringContainsString($fragmento, (string) ($r['message'] ?? ''));
    }

    // ---------- escenarios del plan (TC-001 a TC-047) ----------

    /** TC-001 Flujo principal: todos los datos válidos */
    public function testTC001_FlujoPrincipalQuedaPendiente(): void
    {
        $r = $this->publicar([], ['png', 'png']);
        $this->assertSeAcepta($r);
        $estado = $this->db->query('SELECT estado_aprobacion FROM productos ORDER BY id DESC LIMIT 1')->fetch_row()[0];
        $this->assertSame('pendiente', $estado);
    }

    /** TC-002 Nombre: 2 letras (mín-) */
    public function testTC002_Nombre2LetrasSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => 'Ñe'], ['png', 'png']);
        $this->assertSeRechaza($r, 'al menos 3 letras');
    }

    /** TC-003 Nombre: 3 letras (mín) */
    public function testTC003_Nombre3LetrasSeAcepta(): void
    {
        $r = $this->publicar(['nombre' => 'Uva', 'unidad_vendida' => 'lb'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-004 Nombre: 4 letras (mín+) */
    public function testTC004_Nombre4LetrasSeAcepta(): void
    {
        $r = $this->publicar(['nombre' => 'Maíz'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-005 Nombre: 29 letras (máx-) */
    public function testTC005_Nombre29LetrasSeAcepta(): void
    {
        $r = $this->publicar(['nombre' => str_repeat('a', 29)], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-006 Nombre: 30 letras (máx) */
    public function testTC006_Nombre30LetrasSeAcepta(): void
    {
        $r = $this->publicar(['nombre' => str_repeat('a', 30)], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-007 Nombre: 31 letras (máx+) */
    public function testTC007_Nombre31LetrasSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => str_repeat('a', 31)], ['png', 'png']);
        $this->assertSeRechaza($r, 'no puede superar los 30');
    }

    /** TC-008 Nombre vacío */
    public function testTC008_NombreVacioSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => ''], ['png', 'png']);
        $this->assertSeRechaza($r, 'obligatorio');
    }

    /** TC-009 Nombre con números */
    public function testTC009_NombreConNumerosSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => 'Mango123'], ['png', 'png']);
        $this->assertSeRechaza($r, 'solo puede contener letras');
    }

    /** TC-010 Nombre con símbolos */
    public function testTC010_NombreConSimbolosSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => 'Mango@!'], ['png', 'png']);
        $this->assertSeRechaza($r, 'solo puede contener letras');
    }

    /** TC-011 Precio: 0 (mín-) */
    public function testTC011_Precio0SeRechaza(): void
    {
        $r = $this->publicar(['precio' => '0'], ['png', 'png']);
        $this->assertSeRechaza($r, 'mayor a 0');
    }

    /** TC-012 Precio: 0.01 (mín) */
    public function testTC012_Precio001SeAcepta(): void
    {
        $r = $this->publicar(['precio' => '0.01'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-013 Precio: 0.02 (mín+) */
    public function testTC013_Precio002SeAcepta(): void
    {
        $r = $this->publicar(['precio' => '0.02'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-014 Precio: 9,999.98 (máx-) */
    public function testTC014_Precio999998SeAcepta(): void
    {
        $r = $this->publicar(['precio' => '9999.98'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-015 Precio: 9,999.99 (máx) */
    public function testTC015_Precio999999SeAcepta(): void
    {
        $r = $this->publicar(['precio' => '9999.99'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-016 Precio: 10,000 (máx+) */
    public function testTC016_Precio10000SeRechaza(): void
    {
        $r = $this->publicar(['precio' => '10000'], ['png', 'png']);
        $this->assertSeRechaza($r, 'máximo 2 decimales');
    }

    /** TC-017 Precio vacío */
    public function testTC017_PrecioVacioSeRechaza(): void
    {
        $r = $this->publicar(['precio' => ''], ['png', 'png']);
        $this->assertSeRechaza($r, 'mayor a 0');
    }

    /** TC-018 Precio negativo */
    public function testTC018_PrecioNegativoSeRechaza(): void
    {
        $r = $this->publicar(['precio' => '-1'], ['png', 'png']);
        $this->assertSeRechaza($r, 'máximo 2 decimales');
    }

    /** TC-019 Precio en notación científica */
    public function testTC019_PrecioNotacionCientificaSeRechaza(): void
    {
        $r = $this->publicar(['precio' => '1e3'], ['png', 'png']);
        $this->assertSeRechaza($r, 'máximo 2 decimales');
    }

    /** TC-020 Precio con letras */
    public function testTC020_PrecioConLetrasSeRechaza(): void
    {
        $r = $this->publicar(['precio' => 'abc'], ['png', 'png']);
        $this->assertSeRechaza($r, 'máximo 2 decimales');
    }

    /** TC-021 Precio con más de 2 decimales */
    public function testTC021_PrecioTresDecimalesSeRechaza(): void
    {
        $r = $this->publicar(['precio' => '2.555'], ['png', 'png']);
        $this->assertSeRechaza($r, 'máximo 2 decimales');
    }

    /** TC-022 Cantidad: 0 (mín-) */
    public function testTC022_Cantidad0SeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => '0'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entre 1 y 99,999');
    }

    /** TC-023 Cantidad: 1 (mín) */
    public function testTC023_Cantidad1SeAcepta(): void
    {
        $r = $this->publicar(['cantidad' => '1'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-024 Cantidad: 2 (mín+) */
    public function testTC024_Cantidad2SeAcepta(): void
    {
        $r = $this->publicar(['cantidad' => '2'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-025 Cantidad: 99,998 (máx-) */
    public function testTC025_Cantidad99998SeAcepta(): void
    {
        $r = $this->publicar(['cantidad' => '99998'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-026 Cantidad: 99,999 (máx) */
    public function testTC026_Cantidad99999SeAcepta(): void
    {
        $r = $this->publicar(['cantidad' => '99999'], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-027 Cantidad: 100,000 (máx+) */
    public function testTC027_Cantidad100000SeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => '100000'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entre 1 y 99,999');
    }

    /** TC-028 Cantidad vacía */
    public function testTC028_CantidadVaciaSeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => ''], ['png', 'png']);
        $this->assertSeRechaza($r, 'entre 1 y 99,999');
    }

    /** TC-029 Cantidad negativa */
    public function testTC029_CantidadNegativaSeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => '-5'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entre 1 y 99,999');
    }

    /** TC-030 Cantidad con letras */
    public function testTC030_CantidadConLetrasSeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => 'abc'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entre 1 y 99,999');
    }

    /** TC-031 Cantidad decimal */
    public function testTC031_CantidadDecimalSeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => '2.5'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entero');
    }

    /** TC-032 Descripción: 39 palabras (mín-) */
    public function testTC032_Descripcion39PalabrasSeRechaza(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(39)], ['png', 'png']);
        $this->assertSeRechaza($r, 'al menos 40 palabras');
    }

    /** TC-033 Descripción: 40 palabras (mín) */
    public function testTC033_Descripcion40PalabrasSeAcepta(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(40)], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-034 Descripción: 41 palabras (mín+) */
    public function testTC034_Descripcion41PalabrasSeAcepta(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(41)], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-035 Descripción: 119 palabras (máx-) */
    public function testTC035_Descripcion119PalabrasSeAcepta(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(119)], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-036 Descripción: 120 palabras (máx) */
    public function testTC036_Descripcion120PalabrasSeAcepta(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(120)], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-037 Descripción: 121 palabras (máx+) */
    public function testTC037_Descripcion121PalabrasSeRechaza(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(121)], ['png', 'png']);
        $this->assertSeRechaza($r, 'no puede superar las 120 palabras');
    }

    /** TC-038 Fotos: 1 foto (mín-) */
    public function testTC038_Fotos1SeRechaza(): void
    {
        $r = $this->publicar([], ['png']);
        $this->assertSeRechaza($r, 'al menos 2 imágenes');
    }

    /** TC-039 Fotos: 2 fotos (mín) */
    public function testTC039_Fotos2SeAceptan(): void
    {
        $r = $this->publicar([], ['png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-040 Fotos: 3 fotos (mín+) */
    public function testTC040_Fotos3SeAceptan(): void
    {
        $r = $this->publicar([], ['png', 'png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-041 Fotos: 4 fotos (máx-) */
    public function testTC041_Fotos4SeAceptan(): void
    {
        $r = $this->publicar([], ['png', 'png', 'png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-042 Fotos: 5 fotos (máx) */
    public function testTC042_Fotos5SeAceptan(): void
    {
        $r = $this->publicar([], ['png', 'png', 'png', 'png', 'png']);
        $this->assertSeAcepta($r);
    }

    /** TC-043 Fotos: 6 fotos (máx+) */
    public function testTC043_Fotos6SeRechazan(): void
    {
        $r = $this->publicar([], ['png', 'png', 'png', 'png', 'png', 'png']);
        $this->assertSeRechaza($r, 'Máximo 5 imágenes');
    }

    /** TC-044 Sin fotos */
    public function testTC044_SinFotosSeRechaza(): void
    {
        $r = $this->publicar([], []);
        $this->assertSeRechaza($r, 'al menos 2 imágenes');
    }

    /** TC-045 Foto con formato no permitido */
    public function testTC045_FotoFormatoNoPermitidoSeRechaza(): void
    {
        $r = $this->publicar([], ['png', 'sql']);
        $this->assertSeRechaza($r, 'JPG, PNG o WEBP');
    }

    /** TC-046 Foto de más de 2 MB */
    public function testTC046_FotoMayorA2MBSeRechaza(): void
    {
        $r = $this->publicar([], ['png', 'png'], [1 => 3 * 1024 * 1024]);
        $this->assertSeRechaza($r, '2 MB');
    }

    /** TC-047 Todos los datos inválidos a la vez */
    public function testTC047_TodosLosDatosInvalidosMuestraElPrimerError(): void
    {
        $r = $this->publicar(['nombre' => 'Ñe', 'precio' => '0', 'cantidad' => '0'], []);
        $this->assertSeRechaza($r, 'al menos 3 letras');
    }
}
