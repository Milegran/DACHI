<?php
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../app/Facades/SistemaDachiFacade.php';

// BLOQUE 1.1. PRUEBAS AUTOMATIZADAS (TC-001 AL TC-012)
final class ComprasCarritoTest extends TestCase
{
    private const OK = 'success';
    private const ERROR = 'error';

    private static mysqli $db;
    private static SistemaDachiFacade $app;
    private static ?int $prodStock5 = null;
    private static ?int $prodStock5B = null;
    private static ?int $prodConfirmar = null;
    private static ?int $prodExacto = null;
    private static ?int $prodInactivo = null;
    private static ?int $consConDireccion = null;
    private static ?int $metodoTransferencia = null;

    // BLOQUE 1.1.1. DATOS DE PRUEBA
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

        self::$prodStock5 = self::crearProducto('TC01-S5', 'TC01 Stock5', 5);
        self::$prodStock5B = self::crearProducto('TC01-S5B', 'TC01 Stock5B', 5);
        self::$prodConfirmar = self::crearProducto('TC01-CONF', 'TC01 Confirmar5', 5);
        self::$prodExacto = self::crearProducto('TC01-EX3', 'TC01 Exacto3', 3);
        self::$prodInactivo = self::crearProducto('TC01-INACT', 'TC01 Inactivo', 5, 0);

        self::$consConDireccion = self::crearUsuario('tc01.con@test.local', '60000011');
        self::crearDireccion((int)self::$consConDireccion);

        $stmt = self::$db->prepare("SELECT id FROM metodos WHERE nombre = 'Transferencia' LIMIT 1");
        $stmt->execute();
        $metodo = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        self::$metodoTransferencia = (int)($metodo['id'] ?? 0);
        self::assertNotSame(0, self::$metodoTransferencia);
    }

    private static function crearProducto(string $codigo, string $nombre, int $cantidad, int $estado = 1): int
    {
        $stmt = self::$db->prepare(
            "INSERT INTO productos
             (codigo, nombre, descripcion, precio, nom_productor, cantidad, estado, estado_aprobacion)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'aprobado')"
        );
        $descripcion = 'Producto de prueba TC01';
        $precio = 1.25;
        $productor = 'TC01 Prueba';
        $stmt->bind_param('sssdsii', $codigo, $nombre, $descripcion, $precio, $productor, $cantidad, $estado);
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
        $nombre = 'TC01';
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
        $detalle = 'TC01 calle y casa';
        $referencia = 'Prueba automatizada';
        $latitud = 8.98;
        $longitud = -79.52;
        $stmt->bind_param('isssssdd', $idUsuario, $provincia, $distrito, $corregimiento, $detalle, $referencia, $latitud, $longitud);
        $stmt->execute();
        $stmt->close();
    }

    // BLOQUE 1.1.2. LIMPIEZA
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
        self::$db->query("DELETE FROM comisiones WHERE id_pedido IN (SELECT id FROM pedidos WHERE id_consumer IN (SELECT id FROM usuarios WHERE correo LIKE 'tc01%@test.local'))");
        self::$db->query("DELETE FROM pagos WHERE id_pedido IN (SELECT id FROM pedidos WHERE id_consumer IN (SELECT id FROM usuarios WHERE correo LIKE 'tc01%@test.local'))");
        self::$db->query("DELETE FROM info_pedidos WHERE id_pedidos IN (SELECT id FROM pedidos WHERE id_consumer IN (SELECT id FROM usuarios WHERE correo LIKE 'tc01%@test.local'))");
        self::$db->query("DELETE FROM pedidos WHERE id_consumer IN (SELECT id FROM usuarios WHERE correo LIKE 'tc01%@test.local')");
        self::$db->query("DELETE FROM usuarios WHERE correo LIKE 'tc01%@test.local'");
        self::$db->query("DELETE FROM productos WHERE nombre LIKE 'TC01 %' OR codigo LIKE 'TC01-%'");
    }

    // BLOQUE 1.1.3. AGREGAR AL CARRITO (CASOS VÁLIDOS)

    // PRUEBA TC-001: CANTIDAD MÍNIMA VÁLIDA (1)
    public function testTc001AgregarCantidadUno(): void
    {
        $r = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 1);
        $this->assertSame(self::OK, $r['status'], json_encode($r));
        $this->assertSame([self::$prodStock5 => 1], $r['carrito']);
    }

    // PRUEBA TC-002: DOS PRODUCTOS DISTINTOS
    public function testTc002AgregarDosProductosDistintos(): void
    {
        $r1 = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 2);
        $this->assertSame(self::OK, $r1['status'], json_encode($r1));

        $r2 = self::$app->agregarAlCarrito($r1['carrito'], (int)self::$prodStock5B, 3);
        $this->assertSame(self::OK, $r2['status'], json_encode($r2));
        $this->assertSame(
            [self::$prodStock5 => 2, self::$prodStock5B => 3],
            $r2['carrito']
        );
    }

    // PRUEBA TC-003: AGREGAR EL MISMO PRODUCTO DOS VECES ACUMULA
    public function testTc003AgregarMismoProductoAcumula(): void
    {
        $r1 = self::$app->agregarAlCarrito([], (int)self::$prodStock5, 1);
        $this->assertSame(self::OK, $r1['status'], json_encode($r1));

        $r2 = self::$app->agregarAlCarrito($r1['carrito'], (int)self::$prodStock5, 2);
        $this->assertSame(self::OK, $r2['status'], json_encode($r2));
        $this->assertSame([self::$prodStock5 => 3], $r2['carrito']);
    }

    // PRUEBA TC-006: PRODUCTO INACTIVO
    public function testTc006AgregarProductoInactivo(): void
    {
        $stock = $this->stockDe((int)self::$prodInactivo);

        $r = self::$app->agregarAlCarrito([], (int)self::$prodInactivo, 1);

        $this->assertSame(self::ERROR, $r['status'], json_encode($r));
        $this->assertSame($stock, $this->stockDe((int)self::$prodInactivo));
    }

    // PRUEBA TC-007: PRODUCTO INEXISTENTE
    public function testTc007AgregarProductoInexistente(): void
    {
        $r = self::$app->agregarAlCarrito([], 999999999, 1);
        $this->assertSame(self::ERROR, $r['status'], json_encode($r));
    }

    // BLOQUE 1.1.4. ACTUALIZAR Y ELIMINAR DEL CARRITO

    // PRUEBA TC-004: ACTUALIZAR CANTIDAD VÁLIDA
    public function testTc004ActualizarCantidadValida(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);

        $r = self::$app->actualizarCarrito($carrito, (int)self::$prodStock5, 4);

        $this->assertSame(self::OK, $r['status'], json_encode($r));
        $this->assertSame(4, $this->cantidadEn($r['carrito'], (int)self::$prodStock5));
    }

    // PRUEBA TC-005: ELIMINAR PRODUCTO QUE SÍ ESTÁ EN EL CARRITO
    public function testTc005EliminarProductoExistente(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 2);

        $r = self::$app->eliminarDelCarrito($carrito, (int)self::$prodStock5);

        $this->assertSame(self::OK, $r['status'], json_encode($r));
        $this->assertSame([], $r['carrito']);
    }

    // BLOQUE 1.1.5. CONFIRMAR COMPRA

    // PRUEBA TC-008: COMPRA VÁLIDA, CREA PEDIDO Y DESCUENTA STOCK
    public function testTc008ConfirmarCompraValida(): void
    {
        $carrito = $this->carritoCon((int)self::$prodConfirmar, 2);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodConfirmar);

        $r = self::$app->confirmarCompra(
            (int)self::$consConDireccion,
            (int)self::$metodoTransferencia,
            $carrito,
            $this->pagoValido()
        );

        $this->assertSame(self::OK, $r['status'], json_encode($r));
        $this->assertSame($pedidos + 1, $this->contarPedidos((int)self::$consConDireccion));
        $this->assertSame($stock - 2, $this->stockDe((int)self::$prodConfirmar));
    }

    // PRUEBA TC-009: CONFIRMAR EXACTAMENTE TODO EL STOCK
    public function testTc009ConfirmarExactamenteElStock(): void
    {
        $carrito = $this->carritoCon((int)self::$prodExacto, 3);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodExacto);
        $this->assertSame(3, $stock);

        $r = self::$app->confirmarCompra(
            (int)self::$consConDireccion,
            (int)self::$metodoTransferencia,
            $carrito,
            $this->pagoValido()
        );

        $this->assertSame(self::OK, $r['status'], json_encode($r));
        $this->assertSame($pedidos + 1, $this->contarPedidos((int)self::$consConDireccion));
        $this->assertSame(0, $this->stockDe((int)self::$prodExacto));
    }

    // PRUEBA TC-010: CARRITO MANIPULADO CON CANTIDAD MAYOR QUE EL STOCK
    public function testTc010ConfirmarCantidadManipulada(): void
    {
        $carritoManipulado = [(int)self::$prodStock5 => 6];
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);

        $r = self::$app->confirmarCompra(
            (int)self::$consConDireccion,
            (int)self::$metodoTransferencia,
            $carritoManipulado,
            $this->pagoValido()
        );

        $this->assertSame(self::ERROR, $r['status'], json_encode($r));
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
    }

    // PRUEBA TC-011: TARJETA VENCIDA
    public function testTc011TarjetaVencida(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);

        $pago = $this->pagoValido();
        $pago['vencimiento'] = '12/20';

        $r = self::$app->confirmarCompra(
            (int)self::$consConDireccion,
            (int)self::$metodoTransferencia,
            $carrito,
            $pago
        );

        $this->assertSame(self::ERROR, $r['status'], json_encode($r));
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
        $this->assertStringNotContainsString($pago['numero'], json_encode($r));
    }

    // PRUEBA TC-012: CVV INVÁLIDO (2 DÍGITOS)
    public function testTc012CvvInvalido(): void
    {
        $carrito = $this->carritoCon((int)self::$prodStock5, 1);
        [$pedidos, $stock] = $this->estadoAntes((int)self::$consConDireccion, (int)self::$prodStock5);

        $pago = $this->pagoValido();
        $pago['cvv'] = '12';

        $r = self::$app->confirmarCompra(
            (int)self::$consConDireccion,
            (int)self::$metodoTransferencia,
            $carrito,
            $pago
        );

        $this->assertSame(self::ERROR, $r['status'], json_encode($r));
        $this->assertSinCambios((int)self::$consConDireccion, (int)self::$prodStock5, $pedidos, $stock);
        $this->assertStringNotContainsString($pago['numero'], json_encode($r));
    }

    // BLOQUE 1.1.6. FUNCIONES AUXILIARES
    private function pagoValido(): array
    {
        return [
            'titular' => 'Cliente prueba',
            'numero' => '4111111111111111',
            'vencimiento' => '12/30',
            'cvv' => '123',
        ];
    }

    private function carritoCon(int $idProducto, int $cantidad): array
    {
        $r = self::$app->agregarAlCarrito([], $idProducto, $cantidad);
        $this->assertSame(self::OK, $r['status'], json_encode($r));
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