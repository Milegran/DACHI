<?php

class NotificacionRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function insertar(
        int $idUsuario,
        string $tipo,
        string $titulo,
        string $mensaje = '',
        ?string $destino = null,
        ?int $idProducto = null,
        ?int $idProductor = null
    ): int {
        $stmt = $this->conn->prepare(
            "INSERT INTO notificaciones (id_usuario, tipo, titulo, mensaje, destino, id_producto, id_productor)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $destinoFinal = $destino ?? '';
        $stmt->bind_param(
            'issssii',
            $idUsuario,
            $tipo,
            $titulo,
            $mensaje,
            $destinoFinal,
            $idProducto,
            $idProductor
        );
        $stmt->execute();
        $id = (int) $this->conn->insert_id;
        $stmt->close();

        return $id;
    }

    public function insertarParaAdmins(
        string $tipo,
        string $titulo,
        string $mensaje = '',
        ?string $destino = null,
        ?int $idProducto = null,
        ?int $idProductor = null
    ): int {
        $resultado = $this->conn->query(
            "SELECT u.id FROM usuarios u
             JOIN rol r ON r.id = u.id_rol
             WHERE LOWER(r.nom_rol) IN ('administrador', 'admin')"
        );
        $filas = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
        if ($filas === []) {
            return 0;
        }

        $insertado = 0;
        foreach ($filas as $fila) {
            $insertado += $this->insertar(
                (int) $fila['id'],
                $tipo,
                $titulo,
                $mensaje,
                $destino,
                $idProducto,
                $idProductor
            );
        }

        return $insertado;
    }

    public function listarParaUsuario(int $idUsuario, int $limite = 20): array
    {
        $limite = max(1, min(100, $limite));
        $stmt = $this->conn->prepare(
            "SELECT id, tipo, titulo, mensaje, destino, id_producto, id_productor, leida, creada_en
             FROM notificaciones
             WHERE id_usuario = ?
             ORDER BY creada_en DESC, id DESC
             LIMIT ?"
        );
        $stmt->bind_param('ii', $idUsuario, $limite);
        $stmt->execute();
        $filas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        foreach ($filas as &$fila) {
            $fila['leida'] = (int) $fila['leida'];
        }
        unset($fila);

        return $filas;
    }

    public function noLeidas(int $idUsuario): int
    {
        $stmt = $this->conn->prepare(
            "SELECT COUNT(*) AS total FROM notificaciones WHERE id_usuario = ? AND leida = 0"
        );
        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return (int) ($fila['total'] ?? 0);
    }

    public function marcarLeidas(int $idUsuario, ?int $id = null): void
    {
        if ($id === null) {
            $stmt = $this->conn->prepare(
                "UPDATE notificaciones SET leida = 1 WHERE id_usuario = ?"
            );
            $stmt->bind_param('i', $idUsuario);
        } else {
            $stmt = $this->conn->prepare(
                "UPDATE notificaciones SET leida = 1 WHERE id_usuario = ? AND id = ?"
            );
            $stmt->bind_param('ii', $idUsuario, $id);
        }
        $stmt->execute();
        $stmt->close();
    }
}