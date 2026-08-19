<?php

class ProductorPerfilService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function guardar(array $post, array $usuarioActual): array
    {
        $idProd = (int) ($usuarioActual['id'] ?? 0);
        if ($idProd <= 0) {
            return ['status' => 'error', 'message' => 'No se ha podido identificar al productor'];
        }

        $pedidoMinimo = filter_var(trim($post['pedido_minimo'] ?? ''), FILTER_VALIDATE_FLOAT);
        if ($pedidoMinimo === false || $pedidoMinimo < 0) {
            $pedidoMinimo = 0.00;
        }

        $stmt = $this->conn->prepare(
            "UPDATE usuarios
             SET nombre = ?, apellido = ?, telefono = ?, finca_provincia = ?, finca_distrito = ?, finca_corregimiento = ?, pedido_minimo = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            'ssssssdi',
            trim($post['nombre'] ?? ''),
            trim($post['apellido'] ?? ''),
            trim($post['telefono'] ?? ''),
            mb_substr(trim($post['finca_provincia'] ?? ''), 0, 50),
            mb_substr(trim($post['finca_distrito'] ?? ''), 0, 50),
            mb_substr(trim($post['finca_corregimiento'] ?? ''), 0, 50),
            $pedidoMinimo,
            $idProd
        );
        $stmt->execute();
        $stmt->close();

        $_SESSION['usuario']['nombre'] = trim($post['nombre'] ?? '');
        $_SESSION['usuario']['apellido'] = trim($post['apellido'] ?? '');
        $_SESSION['usuario']['telefono'] = trim($post['telefono'] ?? '');
        $_SESSION['usuario']['pedido_minimo'] = (float) $pedidoMinimo;

        return ['status' => 'success', 'message' => 'Perfil actualizado'];
    }
}