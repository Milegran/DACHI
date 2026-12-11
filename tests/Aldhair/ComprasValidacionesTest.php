<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/Facades/SistemaDachiFacade.php';

// BLOQUE 1.2. PRUEBAS AUTOMATIZADAS DE ALDHAIR RODRÍGUEZ (TC-013 AL TC-024)
final class ComprasValidacionesTest extends TestCase
{
    private const OK = 'success';
    private const ERROR = 'error';

    private static mysqli $db;
    private static SistemaDachiFacade $app;
    private static ?int $prodStock5 = null;
    private static ?int $prodAgotado = null;
    private static ?int $consConDireccion = null;
    private static ?int $consSinDireccion = null;
    private static ?int $metodoTransferencia = null;

    // BLOQUE 1.2.1. DATOS DE PRUEBA
    public static function setUpBeforeClass(): void
    {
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

    // BLOQUE 1.2.2. LIMPIEZA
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

    // BLOQUE 1.2.3. AGREGAR AL CARRITO

    // PRUEBA TC-013: CANTIDAD MAYOR QUE EL STOCK
    public function testTc013AgregarMayorQueStock(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 6);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('No hay suficiente stock para esa cantidad', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // PRUEBA TC-014: CANTIDAD 0
    public function testTc014AgregarCantidadCero(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 0);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La cantidad debe estar entre 1 y 99', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // PRUEBA TC-015: CANTIDAD NEGATIVA
    public function testTc015AgregarCantidadNegativa(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, -2);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La cantidad debe estar entre 1 y 99', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // BLOQUE 1.2.4. CONFIRMAR COMPRA

    // PRUEBA TC-016: SIN MÉTODO DE PAGO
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
    public function testTc018ConfirmarSinDireccion(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consSinDireccion, (int)self::$prodStock5);

        $r = self::$app->confirmarCompra((int)self::$consSinDireccion, (int)self::$metodoTransferencia, $carrito);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertTrue($r['direccion_requerida']);
        $this->assertSinCambios((int)self::$consSinDireccion, (int)self::$prodStock5, $pedidos, $stock);
    }

    // BLOQUE 1.2.5. AGOTADO, ACTUALIZAR Y ELIMINAR

    // PRUEBA TC-019: PRODUCTO AGOTADO
    public function testTc019AgregarProductoAgotado(): void
    {
        $r = self::$app->agregarAlCarrito([], (int)self::$prodAgotado, 1);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('No hay suficiente stock para esa cantidad', $r['message']);
        $this->assertSame(0, $this->stockDe((int)self::$prodAgotado));
    }

    // PRUEBA TC-020: ACTUALIZAR MAYOR QUE EL STOCK
    public function testTc020ActualizarMayorQueStock(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);

        $r = self::$app->actualizarCarrito($carrito, (int)self::$prodStock5, 6);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('No hay suficiente stock para esa cantidad', $r['message']);
        $this->assertSame(1, $this->cantidadEn($carrito, (int)self::$prodStock5));
    }

    // PRUEBA TC-021: ELIMINAR PRODUCTO QUE NO ESTÁ EN EL CARRITO
    public function testTc021EliminarProductoNoExistente(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 2);

        $r = self::$app->eliminarDelCarrito($carrito, (int)self::$prodAgotado);

        $this->assertSame(self::OK, $r['status']);
        $this->assertSame($carrito, $r['carrito']);
    }

    // BLOQUE 1.2.6. SESIÓN

    // PRUEBA TC-022: SIN SESIÓN
    public function testTc022ConfirmarSinSesion(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);

        $r = self::$app->confirmarCompra(0, (int)self::$metodoTransferencia, $carrito);

        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La sesion del usuario no es valida', $r['message']);
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
    }

    // BLOQUE 1.2.7. VALORES LÍMITE

    // PRUEBA TC-023: AGREGAR EXACTAMENTE EL STOCK
    public function testTc023AgregarExactamenteElStock(): void
    {
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 5);
        $this->assertSame(self::OK, $r['status']);
        $this->assertSame([self::$prodStock5 => 5], $r['carrito']);
    }

    // PRUEBA TC-024: CANTIDAD 100
    public function testTc024AgregarCantidad100(): void
    {
        $stock = $this->stockDe((int)self::$prodStock5);
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 100);
        $this->assertSame(self::ERROR, $r['status']);
        $this->assertStringContainsString('La cantidad debe estar entre 1 y 99', $r['message']);
        $this->assertSame($stock, $this->stockDe((int)self::$prodStock5));
    }

    // BLOQUE 1.2.8. FUNCIONES AUXILIARES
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
