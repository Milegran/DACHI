<?php
/**
 * Copia del codigo de logistica tal como estaba en el ciclo 1 (antes de corregir los defectos).
 * Sale de app/Controllers/LogisticaController.php y de los decoradores que estaban en logistica.php.
 * Solo cambia el nombre de las clases (sufijo Ciclo1). Todavia tiene los 3 defectos del ciclo 1:
 *  - Auditoria: guarda el usuario con la clave 'id_usuario', que la sesion no tiene (queda NULL).
 *  - Direccion: pasa el pedido a en_transito aunque el consumidor no tenga direccion.
 *  - Identificador: con un pedido que no existe responde 'ok' en vez de 'Pedido no encontrado'.
 * Solo la usan las pruebas del ciclo 1; la aplicacion usa el codigo corregido de app/Controllers.
 */
require_once __DIR__ . '/../../../app/Controllers/LogisticaDecorators.php';

//BLOQUE CONTROLADOR DE LOGISTICA
class LogisticaControllerCiclo1 implements LogisticaControllerInterface
{
    private mysqli $conn;
    private SistemaDachiFacade $sistema;

    public function __construct(mysqli $conn, SistemaDachiFacade $sistema)
    {
        $this->conn = $conn;
        $this->sistema = $sistema;
    }

    //BLOQUE ACCIONES POST
    public function manejarAccion(array $datos, array $usuarioActual)
    {
        $accion = $datos['accion'] ?? '';

        switch ($accion) {
            case 'guardar_perfil':
                $this->guardarPerfil($datos, $usuarioActual);
                break;
            case 'registrar_entrega':
                $this->registrarEntrega($datos, $usuarioActual);
                break;
            default:
                http_response_code(400);
                echo 'Accion no reconocida';
        }
    }

    private function guardarPerfil(array $datos, array $usuarioActual)
    {
        $perfil = Validador::perfil($datos);
        if (!$perfil['ok']) {
            http_response_code(422);
            echo $perfil['error'];
            return;
        }
        ['nombre' => $nombre, 'apellido' => $apellido, 'telefono' => $telefono] = $perfil['datos'];
        $stmt = $this->conn->prepare("UPDATE usuarios SET nombre=?, apellido=?, telefono=? WHERE id=?");
        $stmt->bind_param('sssi', $nombre, $apellido, $telefono, $usuarioActual['id']);
        $stmt->execute();
        $stmt->close();
        $_SESSION['usuario']['nombre'] = $nombre;
        $_SESSION['usuario']['apellido'] = $apellido;
        $_SESSION['usuario']['telefono'] = $telefono;
        echo 'ok';
    }

    //BLOQUE REGISTRAR ENTREGA (pedidos.estado_detallado + tabla entregas)
    private function registrarEntrega(array $datos, array $usuarioActual)
    {
        $idPedido = (int) ($datos['id_pedido'] ?? 0);
        $nuevoEstado = $datos['estado'] ?? '';
        $permitidos = ['pendiente', 'en_preparacion', 'en_transito', 'entregado', 'cancelado'];

        if ($idPedido <= 0 || !in_array($nuevoEstado, $permitidos, true)) {
            http_response_code(400);
            echo 'Datos invalidos';
            return;
        }

        // BLOQUE ACTUALIZAR PEDIDO
        if ($nuevoEstado === 'entregado' || $nuevoEstado === 'cancelado') {
            $stmt = $this->conn->prepare("UPDATE pedidos SET estado_detallado=?, fecha_entrega=NOW() WHERE id=?");
        } else {
            $stmt = $this->conn->prepare("UPDATE pedidos SET estado_detallado=? WHERE id=?");
        }
        $stmt->bind_param('si', $nuevoEstado, $idPedido);
        $stmt->execute();
        $stmt->close();

        // BLOQUE TABLA ENTREGAS - se registra en cuanto hay movimiento logistico real
        // (en_transito, entregado o cancelado). pendiente/en_preparacion aun no tienen
        // repartidor asignado, por eso no generan fila en entregas.
        if (in_array($nuevoEstado, ['en_transito', 'entregado', 'cancelado'], true)) {
            // BLOQUE BUSCAR DIRECCION DEL CONSUMIDOR DEL PEDIDO
            $stmtDir = $this->conn->prepare(
                "SELECT d.id AS id_direccion
                 FROM pedidos p
                 JOIN direccion d ON d.id_usuario = p.id_consumer
                 WHERE p.id = ? LIMIT 1"
            );
            $stmtDir->bind_param('i', $idPedido);
            $stmtDir->execute();
            $direccion = $stmtDir->get_result()->fetch_assoc();
            $stmtDir->close();
            $idDireccion = $direccion['id_direccion'] ?? null;

            // BLOQUE VER SI YA EXISTE REGISTRO EN ENTREGAS
            $stmtBuscar = $this->conn->prepare("SELECT id FROM entregas WHERE id_pedidos = ? LIMIT 1");
            $stmtBuscar->bind_param('i', $idPedido);
            $stmtBuscar->execute();
            $entregaExistente = $stmtBuscar->get_result()->fetch_assoc();
            $stmtBuscar->close();

            // BLOQUE CODIGO DE ESTADO EN ENTREGAS: 0 = en curso, 1 = entregado, 2 = cancelado
            $estadoEntrega = match ($nuevoEstado) {
                'entregado' => 1,
                'cancelado' => 2,
                default => 0,
            };

            if ($entregaExistente) {
                $stmtUp = $this->conn->prepare("UPDATE entregas SET estado=?, id_repartidor=? WHERE id_pedidos=?");
                $stmtUp->bind_param('iii', $estadoEntrega, $usuarioActual['id'], $idPedido);
                $stmtUp->execute();
                $stmtUp->close();
            } elseif ($idDireccion !== null) {
                $stmtIns = $this->conn->prepare(
                    "INSERT INTO entregas (id_pedidos, id_repartidor, id_direccion, tarifa_envio, fecha, estado)
                     VALUES (?, ?, ?, 0.00, CURDATE(), ?)"
                );
                $stmtIns->bind_param('iiii', $idPedido, $usuarioActual['id'], $idDireccion, $estadoEntrega);
                $stmtIns->execute();
                $stmtIns->close();
            }
        }

        echo 'ok';
    }

    //BLOQUE DATOS PEDIDOS (con estado_detallado real y datos completos para el detalle)
    public function obtenerPedidos()
    {
        $pedidos = [];
        $resPed = $this->conn->query(
            "SELECT p.id, p.fecha, p.fecha_entrega, p.total_compra, p.estado_detallado, p.id_consumer,
                    u.nombre AS comprador_nombre, u.apellido AS comprador_apellido,
                    u.correo AS comprador_correo, u.telefono AS comprador_telefono,
                    d.provincia AS zona, d.distrito, d.corregimiento, d.detalle AS direccion_detalle,
                    m.nombre AS metodo_pago_nombre,
                    e.id_repartidor, ur.nombre AS repartidor_nombre
             FROM pedidos p
             JOIN usuarios u ON p.id_consumer = u.id
             LEFT JOIN direccion d ON d.id_usuario = u.id
             LEFT JOIN metodos m ON m.id = p.metodo_pago
             LEFT JOIN entregas e ON e.id_pedidos = p.id
             LEFT JOIN usuarios ur ON ur.id = e.id_repartidor
             ORDER BY p.id DESC"
        );
        while ($ped = $resPed->fetch_assoc()) {
            $stmtItems = $this->conn->prepare("SELECT ip.cantidad, ip.precio_unitario, ip.subtotal, pr.nombre AS producto_nombre, pr.id AS producto_id
                 FROM info_pedidos ip JOIN productos pr ON ip.id_productos = pr.id WHERE ip.id_pedidos = ?");
            $stmtItems->bind_param('i', $ped['id']);
            $stmtItems->execute();
            $itemsRes = $stmtItems->get_result();
            $items = [];
            while ($it = $itemsRes->fetch_assoc())
                $items[] = $it;
            $stmtItems->close();

            $ped['items'] = $items;
            $ped['estado_label'] = $ped['estado_detallado'] ?? 'pendiente';
            $pedidos[] = $ped;
        }
        return $pedidos;
    }
}
abstract class LogisticaControllerDecoratorCiclo1 implements LogisticaControllerInterface
{
    protected LogisticaControllerInterface $controladorLogistica;

    public function __construct(LogisticaControllerInterface $controladorLogistica)
    {
        $this->controladorLogistica = $controladorLogistica;
    }

    public function obtenerPedidos()
    {
        return $this->controladorLogistica->obtenerPedidos();
    }

    public function manejarAccion(array $datos, array $usuarioActual)
    {
        return $this->controladorLogistica->manejarAccion($datos, $usuarioActual);
    }
}

class LogisticaAuthDecoratorCiclo1 extends LogisticaControllerDecoratorCiclo1
{
    private array $rolesPermitidos = ['logistico', 'admin'];

    private function validarAcceso(array $usuarioActual): void
    {
        $rol = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
        $rol = $rol === 'administrador' ? 'admin' : $rol;

        if (!in_array($rol, $this->rolesPermitidos, true)) {
            http_response_code(403);
            throw new Exception('Acceso denegado: rol no autorizado para el modulo de Logistica.');
        }
    }

    public function obtenerPedidos()
    {
        return parent::obtenerPedidos();
    }

    public function manejarAccion(array $datos, array $usuarioActual)
    {
        $this->validarAcceso($usuarioActual);
        return parent::manejarAccion($datos, $usuarioActual);
    }
}

class LogisticaAuditDecoratorCiclo1 extends LogisticaControllerDecoratorCiclo1
{
    private mysqli $conexion;

    public function __construct(LogisticaControllerInterface $controladorLogistica, mysqli $conexion)
    {
        parent::__construct($controladorLogistica);
        $this->conexion = $conexion;
    }

    public function manejarAccion(array $datos, array $usuarioActual)
    {
        $idPedido = isset($datos['id_pedido']) ? (int) $datos['id_pedido'] : null;
        $estadoAnterior = $idPedido !== null ? $this->obtenerEstadoActual($idPedido) : null;

        $resultado = parent::manejarAccion($datos, $usuarioActual);

        if ($idPedido !== null && isset($datos['accion'])) {
            $this->registrarCambioEnAuditoria($idPedido, $estadoAnterior, $datos['accion'], $usuarioActual);
        }

        return $resultado;
    }

    private function obtenerEstadoActual(int $idPedido): ?string
    {
        $consulta = "SELECT estado_detallado FROM pedidos WHERE id = ? LIMIT 1";
        $sentencia = $this->conexion->prepare($consulta);
        $sentencia->bind_param("i", $idPedido);
        $sentencia->execute();
        $resultado = $sentencia->get_result();
        $fila = $resultado->fetch_assoc();
        $sentencia->close();

        return $fila['estado_detallado'] ?? null;
    }

    private function registrarCambioEnAuditoria(int $idPedido, ?string $estadoAnterior, string $accion, array $usuarioActual): void
    {
        $idUsuario = $usuarioActual['id_usuario'] ?? null;
        $estadoNuevo = $this->obtenerEstadoActual($idPedido);

        $consulta = "INSERT INTO logistica_auditoria
                        (id_pedido, estado_anterior, estado_nuevo, accion, id_usuario, fecha_cambio)
                     VALUES (?, ?, ?, ?, ?, NOW())";

        $sentencia = $this->conexion->prepare($consulta);
        $sentencia->bind_param("isssi", $idPedido, $estadoAnterior, $estadoNuevo, $accion, $idUsuario);
        $sentencia->execute();
        $sentencia->close();
    }
}

