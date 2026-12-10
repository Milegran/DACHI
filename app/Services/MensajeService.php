<?php

require_once __DIR__ . '/../Repositories/NotificacionRepository.php';

/**
 * Mensajes.
 *   CU-22 Contactar al productor    (consumidor -> productor, sobre un producto)
 *   CU-23 Responder mensaje         (el productor, o el consumidor, responde en el mismo hilo)
 *   CU-36 Gestionar soporte y consultas (cualquier usuario escribe a soporte; el admin responde)
 * Un hilo = un mensaje raiz (id_padre NULL) + sus respuestas.
 */
class MensajeService
{
    public const MAX_CUERPO = 1000;

    public function __construct(private mysqli $conn)
    {
    }

    private function validarCuerpo(string $cuerpo): ?string
    {
        $cuerpo = trim($cuerpo);
        if ($cuerpo === '') {
            return 'Escribe tu mensaje.';
        }
        if (mb_strlen($cuerpo) < 3) {
            return 'El mensaje es muy corto: escribe al menos 3 letras.';
        }
        if (mb_strlen($cuerpo) > self::MAX_CUERPO) {
            return 'El mensaje es muy largo: puede tener hasta ' . self::MAX_CUERPO . ' caracteres.';
        }
        return null;
    }

    private function esAdmin(int $idUsuario): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM usuarios WHERE id = ? AND id_rol = 4");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ok;
    }

    /** CU-22 */
    public function contactarProductor(int $idConsumer, int $idProducto, string $asunto, string $cuerpo): array
    {
        if ($e = $this->validarCuerpo($cuerpo)) {
            return ['status' => 'error', 'message' => $e, 'campo' => 'cuerpo'];
        }
        $stmt = $this->conn->prepare("SELECT id, nombre, id_usuario FROM productos WHERE id = ?");
        $stmt->bind_param('i', $idProducto);
        $stmt->execute();
        $p = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$p || (int) $p['id_usuario'] === $idConsumer) {
            return ['status' => 'error', 'message' => 'No pudimos encontrar al productor de ese producto.'];
        }
        $asunto = mb_substr(trim($asunto) !== '' ? trim($asunto) : 'Pregunta sobre ' . $p['nombre'], 0, 120);
        $idProductor = (int) $p['id_usuario'];
        $cuerpo = trim($cuerpo);
        $stmt = $this->conn->prepare("INSERT INTO mensajes (tipo, id_remitente, id_destinatario, id_producto, asunto, cuerpo) VALUES ('consulta', ?, ?, ?, ?, ?)");
        $stmt->bind_param('iiiss', $idConsumer, $idProductor, $idProducto, $asunto, $cuerpo);
        $stmt->execute();
        $stmt->close();
        $this->avisar($idProductor, 'mensaje_nuevo', 'Nueva pregunta sobre ' . $p['nombre'], mb_substr($cuerpo, 0, 200), 'productor.php?accion=mensajes');
        return ['status' => 'success', 'message' => 'Mensaje enviado. El productor te responderá aquí mismo.'];
    }

    /**
     * El consumidor escribe sobre uno de sus pedidos. El mensaje le llega al productor
     * (seccion Mensajes) y se avisa a los administradores, que ven la conversacion y pueden
     * escribirle a cualquiera de los dos. Si ya hay una conversacion de ese pedido se agrega a ella.
     */
    public function contactarPorPedido(int $idConsumer, int $idPedido, string $motivo, string $cuerpo): array
    {
        if ($e = $this->validarCuerpo($cuerpo)) {
            return ['status' => 'error', 'message' => $e, 'campo' => 'cuerpo'];
        }
        $stmt = $this->conn->prepare(
            "SELECT ped.id, MIN(p.id_usuario) AS id_productor
             FROM pedidos ped
             JOIN info_pedidos ip ON ip.id_pedidos = ped.id
             JOIN productos p ON p.id = ip.id_productos
             WHERE ped.id = ? AND ped.id_consumer = ?
             GROUP BY ped.id"
        );
        $stmt->bind_param('ii', $idPedido, $idConsumer);
        $stmt->execute();
        $ped = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$ped || (int) $ped['id_productor'] <= 0) {
            return ['status' => 'error', 'message' => 'No encontramos ese pedido en tu cuenta.'];
        }
        $idProductor = (int) $ped['id_productor'];
        $cuerpo = trim($cuerpo);

        $stmt = $this->conn->prepare("SELECT id FROM mensajes WHERE tipo = 'pedido' AND id_pedido = ? AND id_remitente = ? AND id_padre IS NULL LIMIT 1");
        $stmt->bind_param('ii', $idPedido, $idConsumer);
        $stmt->execute();
        $existente = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existente) {
            return $this->responder($idConsumer, (int) $existente['id'], $cuerpo);
        }

        $motivo = trim($motivo);
        $asunto = mb_substr('Pedido #' . $idPedido . ($motivo !== '' ? ': ' . $motivo : ''), 0, 120);
        $stmt = $this->conn->prepare("INSERT INTO mensajes (tipo, id_remitente, id_destinatario, id_pedido, asunto, cuerpo) VALUES ('pedido', ?, ?, ?, ?, ?)");
        $stmt->bind_param('iiiss', $idConsumer, $idProductor, $idPedido, $asunto, $cuerpo);
        $stmt->execute();
        $stmt->close();
        $this->avisar($idProductor, 'mensaje_nuevo', $asunto, mb_substr($cuerpo, 0, 200), 'productor.php?accion=mensajes');
        $this->avisarAdmins($asunto, $cuerpo);
        return ['status' => 'success', 'message' => 'Mensaje enviado al productor. DACHI también lo recibió y te ayudará si hace falta.'];
    }

    private function avisarAdmins(string $titulo, string $cuerpo): void
    {
        try {
            (new NotificacionRepository($this->conn))->insertarParaAdmins('soporte_nuevo', mb_substr($titulo, 0, 120), mb_substr($cuerpo, 0, 200), 'public/mensajes.php?ver=pedidos');
        } catch (Throwable $e) {
        }
    }

    /** CU-36 */
    public function escribirSoporte(int $idUsuario, string $asunto, string $cuerpo): array
    {
        $asunto = trim($asunto);
        if ($asunto === '') {
            return ['status' => 'error', 'message' => 'Escribe el tema de tu consulta.', 'campo' => 'asunto'];
        }
        if (mb_strlen($asunto) > 120) {
            return ['status' => 'error', 'message' => 'El tema puede tener hasta 120 caracteres.', 'campo' => 'asunto'];
        }
        if ($e = $this->validarCuerpo($cuerpo)) {
            return ['status' => 'error', 'message' => $e, 'campo' => 'cuerpo'];
        }
        $cuerpo = trim($cuerpo);
        $stmt = $this->conn->prepare("INSERT INTO mensajes (tipo, id_remitente, id_destinatario, asunto, cuerpo) VALUES ('soporte', ?, NULL, ?, ?)");
        $stmt->bind_param('iss', $idUsuario, $asunto, $cuerpo);
        $stmt->execute();
        $stmt->close();
        try {
            (new NotificacionRepository($this->conn))->insertarParaAdmins('soporte_nuevo', 'Nueva consulta de soporte', $asunto, 'admin.php?accion=soporte');
        } catch (Throwable $e) {
        }
        return ['status' => 'success', 'message' => 'Recibimos tu consulta. Te responderemos por aquí.'];
    }

    /** CU-23: responde dentro de un hilo del que el usuario forma parte. */
    public function responder(int $idUsuario, int $idRaiz, string $cuerpo, string $para = ''): array
    {
        if ($e = $this->validarCuerpo($cuerpo)) {
            return ['status' => 'error', 'message' => $e, 'campo' => 'cuerpo'];
        }
        $stmt = $this->conn->prepare("SELECT id, tipo, id_remitente, id_destinatario, id_producto, asunto FROM mensajes WHERE id = ? AND id_padre IS NULL");
        $stmt->bind_param('i', $idRaiz);
        $stmt->execute();
        $raiz = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$raiz) {
            return ['status' => 'error', 'message' => 'No encontramos esa conversación.'];
        }
        $esPedido = $raiz['tipo'] === 'pedido';
        $esSoporte = $raiz['tipo'] === 'soporte';
        $admin = ($esSoporte || $esPedido) && $this->esAdmin($idUsuario);
        $participa = (int) $raiz['id_remitente'] === $idUsuario || (int) ($raiz['id_destinatario'] ?? 0) === $idUsuario || $admin;
        if (!$participa) {
            return ['status' => 'error', 'message' => 'No puedes responder en esta conversación.'];
        }
        // Destinatario: la otra parte del hilo (en soporte, el equipo = NULL cuando escribe el usuario).
        if ($esPedido) {
            $consumidor = (int) $raiz['id_remitente'];
            $productor = (int) $raiz['id_destinatario'];
            if ($admin) {
                $dest = $para === 'productor' ? $productor : $consumidor;
            } else {
                $dest = $idUsuario === $consumidor ? $productor : $consumidor;
            }
        } elseif ($esSoporte) {
            $dest = $admin ? (int) $raiz['id_remitente'] : null;
        } else {
            $dest = (int) $raiz['id_remitente'] === $idUsuario ? (int) $raiz['id_destinatario'] : (int) $raiz['id_remitente'];
        }
        $cuerpo = trim($cuerpo);
        $asunto = (string) $raiz['asunto'];
        $idProducto = $raiz['id_producto'] !== null ? (int) $raiz['id_producto'] : null;
        $tipo = (string) $raiz['tipo'];
        $stmt = $this->conn->prepare("INSERT INTO mensajes (tipo, id_remitente, id_destinatario, id_producto, id_padre, asunto, cuerpo) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('siiiiss', $tipo, $idUsuario, $dest, $idProducto, $idRaiz, $asunto, $cuerpo);
        $stmt->execute();
        $stmt->close();
        if ($esPedido && !$admin) {
            $this->avisarAdmins('Pedido: ' . mb_substr($asunto, 0, 100), $cuerpo);
        }
        if ($dest !== null) {
            $this->avisar($dest, 'mensaje_respuesta', 'Nueva respuesta: ' . mb_substr($asunto, 0, 80), mb_substr($cuerpo, 0, 200), ($esSoporte || !$this->esProductor($dest)) ? 'public/mensajes.php' : ($this->esProductor($dest) ? 'productor.php?accion=mensajes' : 'public/mensajes.php'));
        }
        return ['status' => 'success', 'message' => 'Respuesta enviada.'];
    }

    private function esProductor(int $idUsuario): bool
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM usuarios WHERE id = ? AND id_rol = 2");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();
        return $ok;
    }

    /**
     * Hilos del usuario con sus respuestas. Los administradores ven ademas
     * todos los hilos de soporte.
     */
    public function hilos(int $idUsuario, string $filtro = 'todos'): array
    {
        $admin = $this->esAdmin($idUsuario);
        $sql = "SELECT m.id, m.tipo, m.asunto, m.cuerpo, m.creado_en, m.id_remitente, m.id_destinatario, m.id_producto, m.id_pedido, r.id_rol AS rol_remitente,
                       CONCAT(r.nombre, ' ', r.apellido) AS remitente, pr.nombre AS producto
                FROM mensajes m
                JOIN usuarios r ON r.id = m.id_remitente
                LEFT JOIN productos pr ON pr.id = m.id_producto
                WHERE m.id_padre IS NULL AND (m.id_remitente = ? OR m.id_destinatario = ?" . ($admin ? " OR m.tipo IN ('soporte','pedido')" : '') . ")";
        if ($filtro === 'soporte') {
            $sql .= " AND m.tipo = 'soporte'";
        } elseif ($filtro === 'pedidos') {
            $sql .= " AND m.tipo = 'pedido'";
        } elseif ($filtro === 'consultas') {
            $sql .= " AND m.tipo = 'consulta'";
        }
        $sql .= " ORDER BY COALESCE((SELECT MAX(x.creado_en) FROM mensajes x WHERE x.id_padre = m.id), m.creado_en) DESC LIMIT 60";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('ii', $idUsuario, $idUsuario);
        $stmt->execute();
        $hilos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $stmtR = $this->conn->prepare(
            "SELECT m.id, m.cuerpo, m.creado_en, m.id_remitente, m.leido, u.id_rol AS rol_remitente, CONCAT(u.nombre, ' ', u.apellido) AS remitente
             FROM mensajes m JOIN usuarios u ON u.id = m.id_remitente WHERE m.id_padre = ? ORDER BY m.id ASC"
        );
        foreach ($hilos as &$h) {
            $idRaiz = (int) $h['id'];
            $stmtR->bind_param('i', $idRaiz);
            $stmtR->execute();
            $h['respuestas'] = $stmtR->get_result()->fetch_all(MYSQLI_ASSOC);
            $h['sin_leer'] = $this->contarSinLeer($h, $idUsuario);
            $h['es_admin'] = $admin;
        }
        unset($h);
        $stmtR->close();
        return $hilos;
    }

    private function contarSinLeer(array $hilo, int $idUsuario): int
    {
        $n = 0;
        if ((int) ($hilo['id_destinatario'] ?? 0) === $idUsuario) {
            $stmt = $this->conn->prepare("SELECT leido FROM mensajes WHERE id = ?");
            $id = (int) $hilo['id'];
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $f = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $n += $f && (int) $f['leido'] === 0 ? 1 : 0;
        }
        foreach ($hilo['respuestas'] as $r) {
            if ((int) $r['id_remitente'] !== $idUsuario && (int) $r['leido'] === 0) {
                $n++;
            }
        }
        return $n;
    }

    public function totalSinLeer(int $idUsuario): int
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS n FROM mensajes WHERE id_destinatario = ? AND leido = 0");
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $n = (int) ($stmt->get_result()->fetch_assoc()['n'] ?? 0);
        $stmt->close();
        return $n;
    }

    public function marcarHiloLeido(int $idUsuario, int $idRaiz): void
    {
        $stmt = $this->conn->prepare("UPDATE mensajes SET leido = 1 WHERE (id = ? OR id_padre = ?) AND id_destinatario = ?");
        $stmt->bind_param('iii', $idRaiz, $idRaiz, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    private function avisar(int $idUsuario, string $tipo, string $titulo, string $mensaje, string $destino): void
    {
        try {
            (new NotificacionRepository($this->conn))->insertar($idUsuario, $tipo, $titulo, $mensaje, $destino);
        } catch (Throwable $e) {
        }
    }
}
