<?php
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/Facades/SistemaDachiFacade.php';
require_once __DIR__ . '/../../app/Security/Validador.php';
require_once __DIR__ . '/../../app/Controllers/LogisticaDecorators.php';

// BLOQUE 1.2. PRUEBAS AUTOMATIZADAS DE ALDHAIR RODRÍGUEZ (TC-013 AL TC-024)
// CU-31 Gestionar entrega de pedidos, segun el plan de pruebas de logistica:
//  - Clases de equivalencia: CE-R1 a CE-R6 y CE-R8
//  - Tabla de decision: R3 (pedido que no existe)
//  - Valor limite del perfil logistico: nombre de 60 y 61 letras, telefono de 9 digitos
//  - Seguridad: solicitud sin datos
// Los 12 casos se corren dos veces, una por ciclo:
//  - Ciclo 1 (Ciclo1/): el codigo antes de corregir; fallan auditoria, direccion e identificador.
//  - Ciclo 2 (Ciclo2/): el codigo corregido; pasan los 12.
// Cada caso corre dentro de una transaccion que se revierte, asi que no deja datos en la base.
abstract class GestionarEntregaCasos extends TestCase
{
    private const TOTAL_ESPERADO = 12;

    private static mysqli $db;
    private static int $rolConsumidor = 0;
    private static int $rolLogistico = 0;
    private static int $metodoPago = 0;

    /** Conteo por ciclo: [clase => ['ejecutadas' => n, 'aprobadas' => n]] */
    private static array $conteo = [];

    private array $logistico = [];
    private int $consConDireccion = 0;
    private int $consSinDireccion = 0;

    /** Numero de ciclo que se imprime en el resumen. */
    abstract protected static function ciclo(): int;

    /** Controlador de logistica que se prueba en el ciclo (ya envuelto en sus decoradores). */
    abstract protected function crearControlador(mysqli $db): LogisticaControllerInterface;

    // BLOQUE 1.2.1. CONEXION Y DATOS DE PRUEBA
    public static function setUpBeforeClass(): void
    {
        self::$conteo[static::class] = ['ejecutadas' => 0, 'aprobadas' => 0];
        register_shutdown_function([static::class, 'imprimirResumen']);

        mysqli_report(MYSQLI_REPORT_OFF);
        self::$db = new mysqli(
            getenv('DB_HOST') ?: '127.0.0.1',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'dachitos',
            (int)(getenv('DB_PORT') ?: 3306)
        );
        self::$db->set_charset('utf8mb4');

        // La tabla de auditoria esta en dachitos.sql pero puede faltar en bases viejas.
        self::$db->query((string) file_get_contents(__DIR__ . '/../../docs/migraciones/028_logistica_auditoria.sql'));

        self::$rolConsumidor = (int) self::$db->query("SELECT id FROM rol WHERE nom_rol = 'consumidor' LIMIT 1")->fetch_row()[0];
        self::$rolLogistico = (int) self::$db->query("SELECT id FROM rol WHERE nom_rol = 'logistico' LIMIT 1")->fetch_row()[0];
        self::$metodoPago = (int) self::$db->query('SELECT id FROM metodos LIMIT 1')->fetch_row()[0];
    }

    protected function setUp(): void
    {
        self::$db->begin_transaction();
        $idLogistico = $this->crearUsuario(self::$rolLogistico, 'ce.aldhair.log@test.local');
        $this->logistico = ['id' => $idLogistico, 'nom_rol' => 'logistico'];
        $this->consConDireccion = $this->crearUsuario(self::$rolConsumidor, 'ce.aldhair.con@test.local');
        $this->consSinDireccion = $this->crearUsuario(self::$rolConsumidor, 'ce.aldhair.sin@test.local');
        $this->crearDireccion($this->consConDireccion);
    }

    private function crearUsuario(int $idRol, string $correo): int
    {
        $stmt = self::$db->prepare(
            "INSERT INTO usuarios (id_rol, nombre, apellido, correo, `contraseña`, telefono)
             VALUES (?, 'CE Aldhair', 'Prueba', ?, ?, '60000001')"
        );
        $clave = password_hash('Temporal123', PASSWORD_DEFAULT);
        $stmt->bind_param('iss', $idRol, $correo, $clave);
        $stmt->execute();
        $id = (int) self::$db->insert_id;
        $stmt->close();
        return $id;
    }

    private function crearDireccion(int $idUsuario): void
    {
        $stmt = self::$db->prepare(
            "INSERT INTO direccion (id_usuario, provincia, distrito, corregimiento, detalle, referencia)
             VALUES (?, 'Panamá Oeste', 'Arraiján', 'Juan Demóstenes Arosemena', 'CE Aldhair calle y casa', 'Prueba automatizada')"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    private function crearPedido(int $idConsumidor, string $estado): int
    {
        $stmt = self::$db->prepare(
            "INSERT INTO pedidos (id_consumer, fecha, total_compra, metodo_pago, estado, estado_detallado)
             VALUES (?, CURDATE(), 10.00, ?, 1, ?)"
        );
        $stmt->bind_param('iis', $idConsumidor, self::$metodoPago, $estado);
        $stmt->execute();
        $id = (int) self::$db->insert_id;
        $stmt->close();
        return $id;
    }

    // BLOQUE 1.2.2. CONTEO, RESUMEN Y LIMPIEZA
    protected function tearDown(): void
    {
        self::$db->rollback();
        self::$conteo[static::class]['ejecutadas']++;
        parent::tearDown();
    }

    protected function assertPostConditions(): void
    {
        self::$conteo[static::class]['aprobadas']++;
        parent::assertPostConditions();
    }

    public static function imprimirResumen(): void
    {
        $ejecutadas = self::$conteo[static::class]['ejecutadas'] ?? 0;
        $aprobadas = self::$conteo[static::class]['aprobadas'] ?? 0;
        $porcentaje = $ejecutadas > 0 ? round(($aprobadas / $ejecutadas) * 100, 2) : 0;
        $estado = ($aprobadas === self::TOTAL_ESPERADO && $ejecutadas === self::TOTAL_ESPERADO) ? 'APROBADO' : 'CON FALLAS';

        $linea = str_repeat('-', 60);
        echo "\n$linea\n";
        echo 'CICLO ' . static::ciclo() . "\n";
        echo "CU-31 GESTIONAR ENTREGA DE PEDIDOS - PRUEBAS TC-013 AL TC-024\n";
        echo "EJECUTADAS: $ejecutadas DE " . self::TOTAL_ESPERADO . "\n";
        echo "APROBADAS: $aprobadas\n";
        echo "RESULTADO: $porcentaje% $estado\n";
        echo "$linea\n";
    }

    // BLOQUE 1.2.3. CLASES DE EQUIVALENCIA (CAMBIO DE ESTADO)

    // PRUEBA TC-013: CE-R1 CAMBIO A EN PREPARACIÓN Y REGISTRO EN LA AUDITORÍA
    #[TestDox('TC-013 · CE-R1 Cambio a en preparación → cambia el estado y queda en la auditoría con el logístico')]
    public function testTc013CambioAEnPreparacionQuedaAuditado(): void
    {
        $id = $this->crearPedido($this->consConDireccion, 'pendiente');

        $salida = $this->registrar($id, 'en_preparacion');

        $this->assertSame('ok', $salida);
        $this->assertSame('en_preparacion', $this->estadoDe($id));
        $auditoria = self::$db->query("SELECT estado_anterior, estado_nuevo, id_usuario FROM logistica_auditoria WHERE id_pedido = $id ORDER BY id DESC LIMIT 1")->fetch_assoc();
        $this->assertNotNull($auditoria, 'NO QUEDÓ REGISTRO EN logistica_auditoria');
        $this->assertSame('pendiente', $auditoria['estado_anterior']);
        $this->assertSame('en_preparacion', $auditoria['estado_nuevo']);
        $this->assertSame($this->logistico['id'], (int) $auditoria['id_usuario'], 'LA AUDITORÍA NO GUARDÓ QUIÉN HIZO EL CAMBIO');
    }

    // PRUEBA TC-014: CE-R2 CAMBIO A EN TRÁNSITO CON DIRECCIÓN
    #[TestDox('TC-014 · CE-R2 Cambio a en tránsito con dirección → entrega en curso con el repartidor logístico')]
    public function testTc014CambioAEnTransitoConDireccion(): void
    {
        $id = $this->crearPedido($this->consConDireccion, 'en_preparacion');

        $this->assertSame('ok', $this->registrar($id, 'en_transito'));
        $this->assertSame('en_transito', $this->estadoDe($id));
        $entrega = $this->entregaDe($id);
        $this->assertNotNull($entrega);
        $this->assertSame(0, (int) $entrega['estado']);
        $this->assertSame($this->logistico['id'], (int) $entrega['id_repartidor']);
    }

    // PRUEBA TC-015: CE-R3 MARCAR COMO ENTREGADO
    #[TestDox('TC-015 · CE-R3 Marcar como entregado → fecha de entrega registrada y entrega en estado 1')]
    public function testTc015MarcarComoEntregado(): void
    {
        $id = $this->crearPedido($this->consConDireccion, 'en_transito');

        $this->assertSame('ok', $this->registrar($id, 'entregado'));
        $this->assertSame('entregado', $this->estadoDe($id));
        $this->assertNotNull(self::$db->query("SELECT fecha_entrega FROM pedidos WHERE id = $id")->fetch_row()[0]);
        $this->assertSame(1, (int) $this->entregaDe($id)['estado']);
    }

    // PRUEBA TC-016: CE-R4 CANCELAR PEDIDO
    #[TestDox('TC-016 · CE-R4 Cancelar pedido → estado cancelado y entrega en estado 2')]
    public function testTc016CancelarPedido(): void
    {
        $id = $this->crearPedido($this->consConDireccion, 'en_transito');

        $this->assertSame('ok', $this->registrar($id, 'cancelado'));
        $this->assertSame('cancelado', $this->estadoDe($id));
        $this->assertSame(2, (int) $this->entregaDe($id)['estado']);
    }

    // PRUEBA TC-017: CE-R5 TRÁNSITO SIN DIRECCIÓN
    #[TestDox('TC-017 · CE-R5 Tránsito sin dirección del consumidor → se rechaza y el estado no cambia')]
    public function testTc017TransitoSinDireccionSeRechaza(): void
    {
        $id = $this->crearPedido($this->consSinDireccion, 'en_preparacion');

        $salida = $this->registrar($id, 'en_transito');

        $this->assertStringContainsString('direccion', $salida, 'SE ENVIÓ UN PEDIDO SIN DIRECCIÓN');
        $this->assertSame('en_preparacion', $this->estadoDe($id), 'EL ESTADO CAMBIÓ');
        $this->assertNull($this->entregaDe($id));
    }

    // PRUEBA TC-018: CE-R6 ESTADO NO PERMITIDO
    #[TestDox('TC-018 · CE-R6 Estado no permitido (archivado) → Datos inválidos y el estado no cambia')]
    public function testTc018EstadoNoPermitido(): void
    {
        $id = $this->crearPedido($this->consConDireccion, 'pendiente');

        $this->assertSame('Datos invalidos', $this->registrar($id, 'archivado'));
        $this->assertSame('pendiente', $this->estadoDe($id));
    }

    // PRUEBA TC-019: CE-R8 CONSUMIDOR CAMBIA EL ESTADO
    #[TestDox('TC-019 · CE-R8 Un consumidor intenta marcar entregado → acceso denegado y el estado no cambia')]
    public function testTc019ConsumidorNoPuedeCambiarEstado(): void
    {
        $id = $this->crearPedido($this->consConDireccion, 'en_transito');
        $consumidor = ['id' => $this->consConDireccion, 'nom_rol' => 'consumidor'];

        $salida = $this->registrar($id, 'entregado', $consumidor);

        $this->assertStringContainsString('Acceso denegado', $salida);
        $this->assertSame('en_transito', $this->estadoDe($id));
    }

    // BLOQUE 1.2.4. TABLA DE DECISIÓN

    // PRUEBA TC-020: R3 ROL AUTORIZADO, PEDIDO QUE NO EXISTE, ESTADO VÁLIDO
    #[TestDox('TC-020 · Tabla de decisión R3: pedido que no existe → Pedido no encontrado')]
    public function testTc020PedidoInexistente(): void
    {
        $idInexistente = (int) self::$db->query('SELECT COALESCE(MAX(id), 0) + 1000 FROM pedidos')->fetch_row()[0];

        $salida = $this->registrar($idInexistente, 'entregado');

        $this->assertSame('Pedido no encontrado', $salida, 'RESPONDIÓ COMO SI EL PEDIDO EXISTIERA');
    }

    // BLOQUE 1.2.5. VALOR LÍMITE DEL PERFIL LOGÍSTICO

    // PRUEBA TC-021: NOMBRE DE 60 LETRAS (LÍMITE SUPERIOR)
    #[TestDox('TC-021 · Perfil con nombre de 60 letras (máx) → se guarda')]
    public function testTc021NombreDe60LetrasSeAcepta(): void
    {
        $r = Validador::perfil(['nombre' => str_repeat('a', 60), 'apellido' => 'Rodriguez', 'telefono' => '60000001']);
        $this->assertTrue($r['ok'], $r['error']);
    }

    // PRUEBA TC-022: NOMBRE DE 61 LETRAS (SOBRE EL LÍMITE)
    #[TestDox('TC-022 · Perfil con nombre de 61 letras (máx+) → error de nombre')]
    public function testTc022NombreDe61LetrasSeRechaza(): void
    {
        $r = Validador::perfil(['nombre' => str_repeat('a', 61), 'apellido' => 'Rodriguez', 'telefono' => '60000001']);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Nombre invalido', $r['error']);
    }

    // PRUEBA TC-023: TELÉFONO DE 9 DÍGITOS (SOBRE EL LÍMITE)
    #[TestDox('TC-023 · Perfil con teléfono de 9 dígitos (máx+) → error de teléfono')]
    public function testTc023TelefonoDe9DigitosSeRechaza(): void
    {
        $r = Validador::perfil(['nombre' => 'Aldhair', 'apellido' => 'Rodriguez', 'telefono' => '600000001']);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('Telefono invalido', $r['error']);
    }

    // BLOQUE 1.2.6. SEGURIDAD

    // PRUEBA TC-024: SOLICITUD SIN DATOS
    #[TestDox('TC-024 · Seguridad: solicitud sin pedido ni estado → Datos inválidos')]
    public function testTc024SolicitudSinDatos(): void
    {
        $salida = $this->ejecutar(['accion' => 'registrar_entrega'], $this->logistico);
        $this->assertSame('Datos invalidos', $salida);
    }

    // BLOQUE 1.2.7. FUNCIONES AUXILIARES

    /** Pide el cambio de estado como lo hace el panel logistico. */
    private function registrar(int $idPedido, string $estado, ?array $usuario = null): string
    {
        return $this->ejecutar(
            ['accion' => 'registrar_entrega', 'id_pedido' => (string) $idPedido, 'estado' => $estado],
            $usuario ?? $this->logistico
        );
    }

    /** Ejecuta la accion y devuelve lo que el controlador respondio (o el mensaje de la excepcion). */
    private function ejecutar(array $datos, array $usuario): string
    {
        ob_start();
        try {
            $this->crearControlador(self::$db)->manejarAccion($datos, $usuario);
        } catch (Exception $e) {
            echo $e->getMessage();
        } finally {
            $salida = (string) ob_get_clean();
        }
        return trim($salida);
    }

    private function estadoDe(int $idPedido): ?string
    {
        $fila = self::$db->query("SELECT estado_detallado FROM pedidos WHERE id = $idPedido")->fetch_row();
        return $fila[0] ?? null;
    }

    private function entregaDe(int $idPedido): ?array
    {
        return self::$db->query("SELECT estado, id_repartidor FROM entregas WHERE id_pedidos = $idPedido")->fetch_assoc();
    }
}
