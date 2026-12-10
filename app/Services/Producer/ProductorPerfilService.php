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

        $direccion = mb_substr(trim($post['finca_direccion'] ?? ''), 0, 250);

        $latitud = filter_var(trim((string) ($post['finca_latitud'] ?? '')), FILTER_VALIDATE_FLOAT);
        $longitud = filter_var(trim((string) ($post['finca_longitud'] ?? '')), FILTER_VALIDATE_FLOAT);
        if ($latitud === false || $latitud < -90 || $latitud > 90) {
            $latitud = null;
        }
        if ($longitud === false || $longitud < -180 || $longitud > 180) {
            $longitud = null;
        }
        // Coordenadas validas solo si vienen las dos; si falta una se descartan.
        if ($latitud === null || $longitud === null) {
            $latitud = null;
            $longitud = null;
        }

        // Regla de ubicacion: coordenadas GPS o direccion escrita (una de las dos es obligatoria).
        if ($latitud === null && $direccion === '') {
            return [
                'status' => 'error',
                'message' => 'Ubica tu finca: usa el botón de GPS o escribe una dirección',
            ];
        }

        $stmt = $this->conn->prepare(
            "UPDATE usuarios
             SET nombre = ?, apellido = ?, telefono = ?, finca_provincia = ?, finca_distrito = ?, finca_corregimiento = ?,
                 finca_direccion = ?, finca_latitud = ?, finca_longitud = ?, pedido_minimo = ?
             WHERE id = ?"
        );
        $stmt->bind_param(
            'sssssssdddi',
            trim($post['nombre'] ?? ''),
            trim($post['apellido'] ?? ''),
            trim($post['telefono'] ?? ''),
            mb_substr(trim($post['finca_provincia'] ?? ''), 0, 50),
            mb_substr(trim($post['finca_distrito'] ?? ''), 0, 50),
            mb_substr(trim($post['finca_corregimiento'] ?? ''), 0, 50),
            $direccion,
            $latitud,
            $longitud,
            $pedidoMinimo,
            $idProd
        );
        $stmt->execute();
        $stmt->close();

        $_SESSION['usuario']['nombre'] = trim($post['nombre'] ?? '');
        $_SESSION['usuario']['apellido'] = trim($post['apellido'] ?? '');
        $_SESSION['usuario']['telefono'] = trim($post['telefono'] ?? '');
        $_SESSION['usuario']['pedido_minimo'] = (float) $pedidoMinimo;
        $_SESSION['usuario']['finca_direccion'] = $direccion;

        return ['status' => 'success', 'message' => 'Perfil actualizado'];
    }
}