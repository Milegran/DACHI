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

        $nombre = trim($post['nombre'] ?? '');
        $apellido = trim($post['apellido'] ?? '');
        $telefono = trim($post['telefono'] ?? '');
        if ($nombre === '' || mb_strlen($nombre) > 60 || !preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\' ]+$/u', $nombre)) {
            return ['status' => 'error', 'message' => 'El nombre es obligatorio y solo puede tener letras.'];
        }
        if ($apellido !== '' && (mb_strlen($apellido) > 60 || !preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ\' ]+$/u', $apellido))) {
            return ['status' => 'error', 'message' => 'El apellido solo puede tener letras.'];
        }
        if (!preg_match('/^\d{8,9}$/', $telefono)) {
            return ['status' => 'error', 'message' => 'El teléfono debe tener 8 o 9 números, sin espacios ni guiones.'];
        }

        $pedidoMinimo = filter_var(trim($post['pedido_minimo'] ?? ''), FILTER_VALIDATE_FLOAT);
        if ($pedidoMinimo === false || $pedidoMinimo < 0 || $pedidoMinimo > 9999.99) {
            return ['status' => 'error', 'message' => 'El pedido mínimo debe ser un número entre 0 y 9,999.99.'];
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