<?php
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/Facades/SistemaDachiFacade.php';

// BLOQUE 1.2. PRUEBAS AUTOMATIZADAS DE ALDHAIR RODRÍGUEZ (TC-013 AL TC-024)
#[TestDox('CU-15 Compras: validaciones del carrito y de la compra Aldhair Rodríguez')]
final class ComprasValidacionesTest extends TestCase
{
    private const OK = 'success';
    private const ERROR = 'error';
    private const TOTAL_ESPERADO = 12;

    private static mysqli $db;
    private static SistemaDachiFacade $app;
    private static ?int $prodStock5 = null;
    private static ?int $prodAgotado = null;
    private static ?int $consConDireccion = null;
    private static ?int $consSinDireccion = null;
    private static ?int $metodoTransferencia = null;

    private static int $ciclo = 0;
    private static int $ejecutadas = 0;
    private static int $aprobadas = 0;

    // BLOQUE 1.2.1. DATOS DE PRUEBA
    public static function setUpBeforeClass(): void
    {
        self::$ciclo = self::siguienteCiclo();
        register_shutdown_function([self::class, 'imprimirResumen']);

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

        self::$db = new mysqli(
            getenv('DB_HOST') ?: '127.0.0.1',
            getenv('DB_USER') ?: 'root',
            getenv('DB_PASS') ?: '',
            getenv('DB_NAME') ?: 'dachitos',
            (int)(getenv('DB_PORT') ?: 3306)
        );
        self::$db->set_charset('utf8mb4');
        self::$app = new SistemaDachiFacade(self::$db);

        self::limpiar();

        self::$prodStock5 = self::crearProducto('CEALD-S5', 'CE Aldhair Stock5', 5);
        self::$prodAgotado = self::crearProducto('CEALD-AG', 'CE Aldhair Agotado', 0);

        self::$consConDireccion = self::crearUsuario('ce.aldhair.con@test.local', '60000001');
        self::$consSinDireccion = self::crearUsuario('ce.aldhair.sin@test.local', '60000002');
        self::crearDireccion((int)self::$consConDireccion);

        $stmt = self::$db->prepare("SELECT id FROM metodos WHERE nombre = 'Transferencia' LIMIT 1");
        $stmt->execute();
        $metodo = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        self::$metodoTransferencia = (int)($metodo['id'] ?? 0);
        self::assertNotSame(0, self::$metodoTransferencia);
    }

    private static function crearProducto(string $codigo, string $nombre, int $cantidad): int
    {
        $stmt = self::$db->prepare(
            "INSERT INTO productos
             (codigo, nombre, descripcion, precio, nom_productor, cantidad, estado, estado_aprobacion)
             VALUES (?, ?, ?, ?, ?, ?, 1, 'aprobado')"
        );
        $descripcion = 'Producto de prueba Aldhair';
        $precio = 1.25;
        $productor = 'CE Aldhair';
        $stmt->bind_param('sssisi', $codigo, $nombre, $descripcion, $precio, $productor, $cantidad);
        $stmt->execute();
        $id = (int)self::$db->insert_id;
        $stmt->close();
        return $id;
    }

    private static function crearUsuario(string $correo, string $telefono): int
    {
        $stmt = self::$db->prepare("SELECT id FROM rol WHERE nom_rol = 'consumidor' LIMIT 1");
        $stmt->execute();
        $rol = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        self::assertNotNull($rol);

        $stmt = self::$db->prepare(
            "INSERT INTO usuarios (id_rol, nombre, apellido, correo, `contraseña`, telefono)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $nombre = 'CE Aldhair';
        $apellido = 'Prueba';
        $contrasena = password_hash('Temporal123', PASSWORD_DEFAULT);
        $idRol = (int)$rol['id'];
        $stmt->bind_param('isssss', $idRol, $nombre, $apellido, $correo, $contrasena, $telefono);
        $stmt->execute();
        $id = (int)self::$db->insert_id;
        $stmt->close();
        return $id;
    }

    private static function crearDireccion(int $idUsuario): void
    {
        $stmt = self::$db->prepare(
            "INSERT INTO direccion
             (id_usuario, provincia, distrito, corregimiento, detalle, referencia, latitud, longitud)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $provincia = 'Panamá Oeste';
        $distrito = 'Arraiján';
        $corregimiento = 'Juan Demóstenes Arosemena';
        $detalle = 'CE Aldhair calle y casa';
        $referencia = 'Prueba automatizada';
        $latitud = 8.98;
        $longitud = -79.52;
        $stmt->bind_param('isssssdd', $idUsuario, $provincia, $distrito, $corregimiento, $detalle, $referencia, $latitud, $longitud);
        $stmt->execute();
        $stmt->close();
    }

    // BLOQUE 1.2.2. CICLOS, RESUMEN Y LIMPIEZA
    private static function siguienteCiclo(): int
    {
        $archivo = __DIR__ . '/ciclo.txt';
        $ciclo = is_file($archivo) ? ((int)trim((string)file_get_contents($archivo))) + 1 : 1;
        file_put_contents($archivo, (string)$ciclo);
        return $ciclo;
    }

    public static function imprimirResumen(): void
    {
        $porcentaje = self::$ejecutadas > 0
            ? round((self::$aprobadas / self::$ejecutadas) * 100, 2)
            : 0;
        $estado = (self::$aprobadas === self::TOTAL_ESPERADO && self::$ejecutadas === self::TOTAL_ESPERADO)
            ? 'APROBADO'
            : 'CON FALLAS';

        $linea = str_repeat('-', 60);
        $salida  = "\n$linea\n";
        $salida .= "CICLO " . self::$ciclo . "\n";
        $salida .= "LA PRUEBA DE AUTOMATIZACIÓN DE PROGRAMACIÓN DE PRUEBAS AUTOMATIZADAS\n";
        $salida .= "PRUEBAS TC-013 AL TC-024\n";
        $salida .= "EJECUTADAS: " . self::$ejecutadas . " DE " . self::TOTAL_ESPERADO . "\n";
        $salida .= "APROBADAS: " . self::$aprobadas . "\n";
        $salida .= "RESULTADO: $porcentaje% $estado\n";
        $salida .= "$linea\n";
        echo $salida;
    }

    public static function tearDownAfterClass(): void
    {
        if (!isset(self::$db)) {
            return;
        }
        self::limpiar();
        self::$db->close();
    }

    private static function limpiar(): void
    {
        self::$db->query("DELETE FROM usuarios WHERE correo LIKE 'ce.aldhair%@test.local'");
        self::$db->query("DELETE FROM productos WHERE nombre LIKE 'CE Aldhair%' OR codigo IN ('CEALD-S5', 'CEALD-AG')");
    }

    // BLOQUE 1.2.3. CONTEO DE RESULTADOS
    protected function tearDown(): void
    {
        self::$ejecutadas++;
        parent::tearDown();
    }

    protected function assertPostConditions(): void
    {
        self::$aprobadas++;
        parent::assertPostConditions();
    }

    // BLOQUE 1.2.4. AGREGAR AL CARRITO

    // PRUEBA TC-013: CANTIDAD MAYOR QUE EL STOCK
    #[TestDox('TC-013 · Agregar más unidades que el stock → se rechaza y el stock no cambia')]
    public function testTc013AgregarMayorQueStock(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 6);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('No hay suficiente stock para esa cantidad', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // PRUEBA TC-014: CANTIDAD 0
    #[TestDox('TC-014 · Agregar cantidad 0 → se rechaza (debe estar entre 1 y 99)')]
    public function testTc014AgregarCantidadCero(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 0);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La cantidad debe estar entre 1 y 99', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // PRUEBA TC-015: CANTIDAD NEGATIVA
    #[TestDox('TC-015 · Agregar cantidad negativa (-2) → se rechaza')]
    public function testTc015AgregarCantidadNegativa(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, -2);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La cantidad debe estar entre 1 y 99', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // BLOQUE 1.2.5. CONFIRMAR COMPRA

    // PRUEBA TC-016: SIN MÉTODO DE PAGO
    #[TestDox('TC-016 · Confirmar compra sin método de pago → se rechaza y no se crea pedido')]
    public function testTc016ConfirmarSinMetodoPago(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);

        $r = self::$app->confirmarCompra((int)self::$consConDireccion, 0, $carrito);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('Selecciona un metodo de pago', $r['message']);
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
    }

    // PRUEBA TC-017: TRANSFERENCIA CON TARJETA INVÁLIDA
    #[TestDox('TC-017 · Pagar con tarjeta de CVV inválido → se rechaza y no se expone el número')]
    public function testTc017TransferenciaTarjetaInvalida(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);
        $numero = '4242424242424242';

        $r = self::$app->confirmarCompra((int)self::$consConDireccion, (int)self::$metodoTransferencia, $carrito, [
            'titular' => 'CE Aldhair',
            'numero' => $numero,
            'vencimiento' => '12/30',
            'cvv' => '12',
        ]);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('codigo de seguridad', $r['message']);
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
        $this->assertStringNotContainsString($numero, json_encode($r));
    }

    // PRUEBA TC-018: CONSUMIDOR SIN DIRECCIÓN
    #[TestDox('TC-018 · Confirmar compra sin dirección registrada → pide la dirección')]
    public function testTc018ConfirmarSinDireccion(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consSinDireccion, (int)self::$prodStock5);

        $r = self::$app->confirmarCompra((int)self::$consSinDireccion, (int)self::$metodoTransferencia, $carrito);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertTrue($r['direccion_requerida']);
        $this->assertSinCambios((int)self::$consSinDireccion, (int)self::$prodStock5, $pedidos, $stock);
    }

    // BLOQUE 1.2.6. AGOTADO, ACTUALIZAR Y ELIMINAR

    // PRUEBA TC-019: PRODUCTO AGOTADO
    #[TestDox('TC-019 · Agregar un producto agotado → se rechaza')]
    public function testTc019AgregarProductoAgotado(): void
    {
        $r = self::$app->agregarAlCarrito([], (int)self::$prodAgotado, 1);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('No hay suficiente stock para esa cantidad', $r['message']);
        $this->assertSame(0, $this->stockDe((int)self::$prodAgotado));
    }

    // PRUEBA TC-020: ACTUALIZAR MAYOR QUE EL STOCK
    #[TestDox('TC-020 · Actualizar el carrito a más unidades que el stock → se rechaza')]
    public function testTc020ActualizarMayorQueStock(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);

        $r = self::$app->actualizarCarrito($carrito, (int)self::$prodStock5, 6);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('No hay suficiente stock para esa cantidad', $r['message']);
        $this->assertSame(1, $this->cantidadEn($carrito, (int)self::$prodStock5));
    }

    // PRUEBA TC-021: ELIMINAR PRODUCTO QUE NO ESTÁ EN EL CARRITO
    #[TestDox('TC-021 · Eliminar un producto que no está en el carrito → el carrito no cambia')]
    public function testTc021EliminarProductoNoExistente(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 2);

        $r = self::$app->eliminarDelCarrito($carrito, (int)self::$prodAgotado);

        $this->assertSame(self::OK, $r['status']);
        $this->assertSame($carrito, $r['carrito']);
    }

    // BLOQUE 1.2.7. SESIÓN

    // PRUEBA TC-022: SIN SESIÓN
    #[TestDox('TC-022 · Confirmar compra sin sesión iniciada → se rechaza')]
    public function testTc022ConfirmarSinSesion(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);

        $r = self::$app->confirmarCompra(0, (int)self::$metodoTransferencia, $carrito);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La sesion del usuario no es valida', $r['message']);
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
    }

    // BLOQUE 1.2.8. VALORES LÍMITE

    // PRUEBA TC-023: AGREGAR EXACTAMENTE EL STOCK
    #[TestDox('TC-023 · Agregar exactamente el stock (5 de 5) → se acepta')]
    public function testTc023AgregarExactamenteElStock(): void
    {
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 5);
        $this->assertSame(self::OK, $r['status']);
        $this->assertSame([self::$prodStock5 => 5], $r['carrito']);
    }

    // PRUEBA TC-024: CANTIDAD 100
    #[TestDox('TC-024 · Agregar cantidad 100 (máx+) → se rechaza')]
    public function testTc024AgregarCantidad100(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 100);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La cantidad debe estar entre 1 y 99', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // BLOQUE 1.2.9. FUNCIONES AUXILIARES
    private function carritoCon(int $idProducto, int $cantidad): array
    {
        $r = self::$app->agregarAlCarrito([], $idProducto, $cantidad);
        $this->assertSame(self::OK, $r['status']);
        return $r['carrito'];
    }

    private function cantidadEn(array $carrito, int $idProducto): int
    {
        return (int)($carrito[$idProducto] ?? 0);
    }

    private function contarPedidos(int $idUsuario): int
    {
        return (int)self::$db->query("SELECT COUNT(*) FROM pedidos WHERE id_consumer = $idUsuario")->fetch_row()[0];
    }

    private function stockDe(int $idProducto): int
    {
        return (int)self::$db->query("SELECT cantidad FROM productos WHERE id = $idProducto")->fetch_row()[0];
    }

    private function estadoAntes(int $idUsuario, int $idProducto): array
    {

        return [$this->contarPedidos($idUsuario), $this->stockDe($idProducto)];
    }

    private function assertSinCambios(int $idUsuario, int $idProducto, int $pedidos, int $stock): void
    {
        $this->assertSame($pedidos, $this->contarPedidos($idUsuario), 'SE CREÓ UN PEDIDO');
        $this->assertSame($stock, $this->stockDe($idProducto), 'CAMBIÓ EL STOCK');
    }
}
