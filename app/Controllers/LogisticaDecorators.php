<?php
// BLOQUE DECORATOR - PATRON DE DISEÑO: DECORATOR
// Envuelve a LogisticaController para agregar, sin modificar su codigo:
// 1) una segunda barrera de rol a nivel de controlador (defensa en profundidad,
//    ademas de la validacion de sesion/rol que ya se hizo a nivel de vista)
// 2) trazabilidad de cada accion que cambia el estado de un pedido
// Antes estaba dentro de logistica.php; vive aqui para que las pruebas lo puedan cargar.
interface LogisticaControllerInterface
{
    public function obtenerPedidos();
    public function manejarAccion(array $datos, array $usuarioActual);
}

abstract class LogisticaControllerDecorator implements LogisticaControllerInterface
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

class LogisticaAuthDecorator extends LogisticaControllerDecorator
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

class LogisticaAuditDecorator extends LogisticaControllerDecorator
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

        // Solo se audita un cambio real: si el pedido no existe o la accion se rechazo,
        // el estado sigue igual y no queda un registro falso en la auditoria.
        if ($idPedido !== null && isset($datos['accion'])) {
            $estadoNuevo = $this->obtenerEstadoActual($idPedido);
            if ($estadoNuevo !== null && $estadoNuevo !== $estadoAnterior) {
                $this->registrarCambioEnAuditoria($idPedido, $estadoAnterior, $estadoNuevo, $datos['accion'], $usuarioActual);
            }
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

    private function registrarCambioEnAuditoria(int $idPedido, ?string $estadoAnterior, string $estadoNuevo, string $accion, array $usuarioActual): void
    {
        // La sesion guarda el usuario en 'id' (antes se leia 'id_usuario' y quedaba NULL).
        $idUsuario = isset($usuarioActual['id']) ? (int) $usuarioActual['id'] : (isset($usuarioActual['id_usuario']) ? (int) $usuarioActual['id_usuario'] : null);

        $consulta = "INSERT INTO logistica_auditoria
                        (id_pedido, estado_anterior, estado_nuevo, accion, id_usuario, fecha_cambio)
                     VALUES (?, ?, ?, ?, ?, NOW())";

        $sentencia = $this->conexion->prepare($consulta);
        $sentencia->bind_param("isssi", $idPedido, $estadoAnterior, $estadoNuevo, $accion, $idUsuario);
        $sentencia->execute();
        $sentencia->close();
    }
}
