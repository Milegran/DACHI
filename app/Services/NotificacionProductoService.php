<?php

require_once __DIR__ . '/../Repositories/NotificacionRepository.php';

class NotificacionProductoService
{
    private mysqli $conn;

    private NotificacionRepository $repo;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
        $this->repo = new NotificacionRepository($conn);
    }

    public static function diasRestantesAprobacion(?string $createdAt): ?int
    {
        if ($createdAt === null || $createdAt === '') {
            return null;
        }
        $base = strtotime($createdAt);
        if ($base === false) {
            return null;
        }
        $limite = $base + (3 * 86400);

        return (int) floor(($limite - time()) / 86400);
    }

    public static function fechaLimiteAprobacion(?string $createdAt): ?string
    {
        if ($createdAt === null || $createdAt === '') {
            return null;
        }
        $base = strtotime($createdAt);
        if ($base === false) {
            return null;
        }

        return date('Y-m-d', $base + (3 * 86400));
    }

    public function notificarProductoCreado(int $idProducto, int $idProductor, string $nombreProducto): void
    {
        $this->repo->insertar(
            $idProductor,
            'producto_pendiente',
            'Producto registrado — pendiente de aprobación',
            'Tu producto "' . $nombreProducto . '" quedó registrado. El administrador tiene 3 días para aprobarlo; mientras tanto no aparece en el catálogo.',
            'productor.php?accion=productos',
            $idProducto,
            $idProductor
        );

        $this->repo->insertarParaAdmins(
            'producto_pendiente',
            'Nuevo producto por aprobar',
            'El productor registró "' . $nombreProducto . '". Tienes 3 días para revisarlo.',
            'admin.php?accion=ver_productor&id=' . $idProductor,
            $idProducto,
            $idProductor
        );
    }

    public function notificarCambioEstado(int $idProducto, string $estadoNuevo, ?string $motivo = null): void
    {
        $stmt = $this->conn->prepare(
            "SELECT p.id_usuario, p.nombre FROM productos p WHERE p.id = ?"
        );
        $stmt->bind_param('i', $idProducto);
        $stmt->execute();
        $producto = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$producto) {
            return;
        }
        $idProductor = (int) ($producto['id_usuario'] ?? 0);
        if ($idProductor <= 0) {
            return;
        }
        $nombre = (string) ($producto['nombre'] ?? 'Producto');

        switch ($estadoNuevo) {
            case 'aprobado':
                $this->repo->insertar(
                    $idProductor,
                    'producto_aprobado',
                    'Producto aprobado',
                    '¡"' . $nombre . '" fue aprobado por el administrador! Ya aparecerá en el catálogo.',
                    'productor.php?accion=productos',
                    $idProducto,
                    $idProductor
                );
                break;

            case 'rechazado':
                $detalle = $motivo !== null && trim($motivo) !== ''
                    ? ' Motivo: ' . trim($motivo) . '.'
                    : '';
                $this->repo->insertar(
                    $idProductor,
                    'producto_rechazado',
                    'Producto rechazado',
                    'El administrador rechazó "' . $nombre . '".' . $detalle . ' Corrige los datos para volver a enviarlo.',
                    'productor.php?accion=productos',
                    $idProducto,
                    $idProductor
                );
                break;

            case 'inactivo':
                $this->repo->insertar(
                    $idProductor,
                    'producto_pendiente',
                    'Producto deshabilitado',
                    'El producto "' . $nombre . '" fue deshabilitado y ya no aparece en el catálogo.',
                    'productor.php?accion=productos',
                    $idProducto,
                    $idProductor
                );
                break;
        }
    }

    /**
     * Aprobación automática por vencimiento del SLA: productos 'pendiente'
     * cuya fecha de creación superó el plazo de 3 días pasan a 'aprobado'
     * y se notifica a sus productores.
     */
    public function autoaprobarVencidos(): int
    {
        $stmt = $this->conn->prepare(
            "SELECT p.id, p.id_usuario, p.nombre
             FROM productos p
             WHERE p.estado_aprobacion = 'pendiente'
               AND p.estado = 1
               AND p.created_at IS NOT NULL
               AND p.created_at <= NOW() - INTERVAL 3 DAY"
        );
        $stmt->execute();
        $afectados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if ($afectados === []) {
            return 0;
        }

        $ids = [];
        foreach ($afectados as $producto) {
            $ids[] = (int) $producto['id'];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $tipos = str_repeat('i', count($ids));
        $upd = $this->conn->prepare(
            "UPDATE productos SET estado_aprobacion = 'aprobado' WHERE id IN ($placeholders)"
        );
        $upd->bind_param($tipos, ...$ids);
        $upd->execute();
        $upd->close();

        foreach ($afectados as $producto) {
            $this->repo->insertar(
                (int) $producto['id_usuario'],
                'producto_autoaprobado',
                'Producto aprobado automáticamente',
                '"' . $producto['nombre'] . '" fue aprobado automáticamente porque el plazo de 3 días venció sin revisión. Ya aparece en el catálogo.',
                'productor.php?accion=productos',
                (int) $producto['id'],
                (int) $producto['id_usuario']
            );
        }

        return count($afectados);
    }
}