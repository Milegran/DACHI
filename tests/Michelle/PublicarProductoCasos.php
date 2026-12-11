<?php
use PHPUnit\Framework\TestCase;

/**
 * Pruebas automatizadas de caja negra - CU-06 Publicar producto (Michelle Granillo).
 * Cada prueba llama a crear() del servicio de productos, la misma funcion que usa el
 * formulario del productor, y compara la respuesta con el resultado esperado del plan.
 * Corren dentro de una transaccion que se revierte, asi que no dejan datos en la base.
 *
 * Los 12 casos (TC-025 a TC-036) se corren dos veces, una por ciclo:
 *  - Ciclo 1 (Ciclo1/): el servicio antes de corregir el defecto D-3; TC-032 falla.
 *  - Ciclo 2 (Ciclo2/): el servicio actual, con D-3 corregido; los 12 pasan.
 * Cada ciclo solo indica en crearServicio() que servicio se prueba.
 *
 * Configuracion: PRUEBAS UNIT/MICHELLEUNIT.xml
 */
abstract class PublicarProductoCasos extends TestCase
{
    private mysqli $db;
    /** @var ProductorProductoService|ProductorProductoServiceCiclo1 */
    private object $servicio;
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
        $this->servicio = $this->crearServicio($this->db);
        $this->idProductor = (int) $this->db->query('SELECT id_usuario FROM productos WHERE id_usuario > 0 LIMIT 1')->fetch_row()[0];
        $fila = $this->db->query('SELECT id, id_categoria FROM productos_estandarizados WHERE id_categoria > 0 LIMIT 1')->fetch_row();
        $this->idEstandar = (int) $fila[0];
        $this->idCategoria = (int) $fila[1];
    }

    /** Servicio que se prueba en el ciclo. */
    abstract protected function crearServicio(mysqli $db): object;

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

    // ---------- escenarios del plan (TC-025 a TC-036) ----------

    /** TC-025 Flujo principal: todos los datos válidos */
    public function testTC025_FlujoPrincipalQuedaPendiente(): void
    {
        $r = $this->publicar([], ['png', 'png']);
        $this->assertSeAcepta($r);
        $estado = $this->db->query('SELECT estado_aprobacion FROM productos ORDER BY id DESC LIMIT 1')->fetch_row()[0];
        $this->assertSame('pendiente', $estado);
    }

    /** TC-026 Nombre: 2 letras (mín-) */
    public function testTC026_Nombre2LetrasSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => 'Ñe'], ['png', 'png']);
        $this->assertSeRechaza($r, 'al menos 3 letras');
    }

    /** TC-027 Nombre: 31 letras (máx+) */
    public function testTC027_Nombre31LetrasSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => str_repeat('a', 31)], ['png', 'png']);
        $this->assertSeRechaza($r, 'no puede superar los 30');
    }

    /** TC-028 Nombre con números */
    public function testTC028_NombreConNumerosSeRechaza(): void
    {
        $r = $this->publicar(['nombre' => 'Mango123'], ['png', 'png']);
        $this->assertSeRechaza($r, 'solo puede contener letras');
    }

    /** TC-029 Precio: 0 (mín-) */
    public function testTC029_Precio0SeRechaza(): void
    {
        $r = $this->publicar(['precio' => '0'], ['png', 'png']);
        $this->assertSeRechaza($r, 'mayor a 0');
    }

    /** TC-030 Precio en notación científica */
    public function testTC030_PrecioNotacionCientificaSeRechaza(): void
    {
        $r = $this->publicar(['precio' => '1e3'], ['png', 'png']);
        $this->assertSeRechaza($r, 'máximo 2 decimales');
    }

    /** TC-031 Cantidad: 0 (mín-) */
    public function testTC031_Cantidad0SeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => '0'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entre 1 y 99,999');
    }

    /** TC-032 Cantidad decimal */
    public function testTC032_CantidadDecimalSeRechaza(): void
    {
        $r = $this->publicar(['cantidad' => '2.5'], ['png', 'png']);
        $this->assertSeRechaza($r, 'entero');
    }

    /** TC-033 Descripción: 39 palabras (mín-) */
    public function testTC033_Descripcion39PalabrasSeRechaza(): void
    {
        $r = $this->publicar(['descripcion' => $this->descripcion(39)], ['png', 'png']);
        $this->assertSeRechaza($r, 'al menos 40 palabras');
    }

    /** TC-034 Fotos: 1 foto (mín-) */
    public function testTC034_Fotos1SeRechaza(): void
    {
        $r = $this->publicar([], ['png']);
        $this->assertSeRechaza($r, 'al menos 2 imágenes');
    }

    /** TC-035 Foto con formato no permitido */
    public function testTC035_FotoFormatoNoPermitidoSeRechaza(): void
    {
        $r = $this->publicar([], ['png', 'sql']);
        $this->assertSeRechaza($r, 'JPG, PNG o WEBP');
    }

    /** TC-036 Todos los datos inválidos a la vez */
    public function testTC036_TodosLosDatosInvalidosMuestraElPrimerError(): void
    {
        $r = $this->publicar(['nombre' => 'Ñe', 'precio' => '0', 'cantidad' => '0'], []);
        $this->assertSeRechaza($r, 'al menos 3 letras');
    }
}
