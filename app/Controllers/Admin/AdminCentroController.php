<?php

require_once __DIR__ . '/../../Repositories/NotificacionRepository.php';

/**
 * Centro de control del administrador:
 *   CU-39 Notificar usuarios (anuncios por rol)
 *   CU-41 Gestionar productos reportados
 *   CU-45 Configurar el sistema (comision de la plataforma)
 *   CU-36 acceso a las consultas de soporte
 */
class AdminCentroController implements AdminControllerInterface
{
    private array $session;

    public function __construct(private mysqli $conn)
    {
    }

    public function handle(array $get, array $post, array $session): void
    {
        $this->session = $session;
        $idAdmin = (int) ($session['usuario']['id'] ?? 0);
        $aviso = null;
        $error = null;

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $accion = (string) ($post['subaccion'] ?? '');
            if ($accion === 'resolver_reporte_producto') {
                $this->resolverReporte((int) ($post['id'] ?? 0), (string) ($post['decision'] ?? ''), $aviso, $error);
            } elseif ($accion === 'enviar_anuncio') {
                $this->enviarAnuncio($post, $aviso, $error);
            } elseif ($accion === 'guardar_configuracion') {
                $this->guardarConfiguracion($post, $aviso, $error);
            }
        }

        $reportes = $this->conn->query(
            "SELECT r.id, r.motivo, r.estado, r.creado_en, p.id AS id_producto, p.nombre AS producto, p.estado AS producto_estado,
                    CONCAT(u.nombre, ' ', u.apellido) AS reporta
             FROM producto_reportes r
             JOIN productos p ON p.id = r.id_producto
             JOIN usuarios u ON u.id = r.id_usuario
             ORDER BY (r.estado = 'pendiente') DESC, r.id DESC LIMIT 50"
        )->fetch_all(MYSQLI_ASSOC);
        $config = [];
        foreach ($this->conn->query("SELECT clave, valor, descripcion FROM configuracion_sistema")->fetch_all(MYSQLI_ASSOC) as $f) {
            $config[$f['clave']] = $f;
        }
        $sinResponder = (int) ($this->conn->query(
            "SELECT COUNT(*) n FROM mensajes m WHERE m.tipo = 'soporte' AND m.id_padre IS NULL
             AND NOT EXISTS (SELECT 1 FROM mensajes r WHERE r.id_padre = m.id)"
        )->fetch_assoc()['n'] ?? 0);

        $data = [
            'reportes' => $reportes, 'config' => $config, 'soporteSinResponder' => $sinResponder,
            'aviso' => $aviso, 'error' => $error, 'submodulo' => 'centro',
            'usuarioAdmin' => $session['usuario'] ?? [],
        ];
        extract($data);
        $contenido = __DIR__ . '/../../../views/admin/centro.php';
        require __DIR__ . '/../../../views/admin/layout.php';
    }

    private function resolverReporte(int $id, string $decision, ?string &$aviso, ?string &$error): void
    {
        if (!in_array($decision, ['ocultar', 'descartar'], true)) {
            $error = 'Elige una decisión para el reporte.';
            return;
        }
        $stmt = $this->conn->prepare("SELECT id_producto FROM producto_reportes WHERE id = ? AND estado = 'pendiente'");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $r = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$r) {
            $error = 'Ese reporte ya fue atendido.';
            return;
        }
        $estado = $decision === 'ocultar' ? 'resuelto' : 'descartado';
        $stmt = $this->conn->prepare("UPDATE producto_reportes SET estado = ?, resuelto_en = NOW() WHERE id = ?");
        $stmt->bind_param('si', $estado, $id);
        $stmt->execute();
        $stmt->close();
        if ($decision === 'ocultar') {
            $idp = (int) $r['id_producto'];
            $this->conn->query("UPDATE productos SET estado = 0 WHERE id = " . $idp);
            $stmt = $this->conn->prepare("SELECT id_usuario, nombre FROM productos WHERE id = ?");
            $stmt->bind_param('i', $idp);
            $stmt->execute();
            $p = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($p) {
                (new NotificacionRepository($this->conn))->insertar((int) $p['id_usuario'], 'producto_reportado', 'Ocultamos un producto por un reporte', 'Tu producto "' . $p['nombre'] . '" fue ocultado tras un reporte de clientes. Revísalo y contáctanos si hay un error.', 'productor.php?accion=productos');
            }
            $aviso = 'Producto ocultado de la tienda y productor avisado.';
        } else {
            $aviso = 'Reporte descartado. El producto sigue visible.';
        }
    }

    private function enviarAnuncio(array $post, ?string &$aviso, ?string &$error): void
    {
        $titulo = trim((string) ($post['titulo'] ?? ''));
        $mensaje = trim((string) ($post['mensaje'] ?? ''));
        $roles = ['consumidores' => 1, 'productores' => 2, 'logisticos' => 3, 'todos' => 0];
        $para = (string) ($post['para'] ?? '');
        if (!isset($roles[$para])) {
            $error = 'Elige a quién le llega el aviso.';
            return;
        }
        if (mb_strlen($titulo) < 3 || mb_strlen($titulo) > 80) {
            $error = 'El título debe tener entre 3 y 80 caracteres.';
            return;
        }
        if (mb_strlen($mensaje) < 3 || mb_strlen($mensaje) > 400) {
            $error = 'El mensaje debe tener entre 3 y 400 caracteres.';
            return;
        }
        $rol = $roles[$para];
        $res = $rol === 0
            ? $this->conn->query("SELECT id FROM usuarios WHERE id_rol IN (1,2,3)")
            : $this->conn->query("SELECT id FROM usuarios WHERE id_rol = " . $rol);
        $repo = new NotificacionRepository($this->conn);
        $n = 0;
        while ($u = $res->fetch_assoc()) {
            $repo->insertar((int) $u['id'], 'anuncio', $titulo, $mensaje, null);
            $n++;
        }
        $aviso = "Aviso enviado a $n usuario" . ($n === 1 ? '' : 's') . '.';
    }

    private function guardarConfiguracion(array $post, ?string &$aviso, ?string &$error): void
    {
        $txt = str_replace(',', '.', trim((string) ($post['comision_porcentaje'] ?? '')));
        if ($txt === '' || !is_numeric($txt)) {
            $error = 'Escribe la comisión como número, por ejemplo 5 o 7.5.';
            return;
        }
        $v = (float) $txt;
        if ($v < 0 || $v > 30) {
            $error = 'La comisión debe estar entre 0 % y 30 %.';
            return;
        }
        $valor = number_format($v, 2, '.', '');
        $stmt = $this->conn->prepare("INSERT INTO configuracion_sistema (clave, valor, descripcion) VALUES ('comision_porcentaje', ?, 'Comisión de DACHI sobre cada venta (%)') ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
        $stmt->bind_param('s', $valor);
        $stmt->execute();
        $stmt->close();
        $aviso = "Comisión actualizada a $valor %. Se aplica a los pedidos nuevos.";
    }
}
