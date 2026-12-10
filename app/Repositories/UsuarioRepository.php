<?php

class UsuarioRepository
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function buscarPorCorreo(string $correo): ?array
    {
        $sql = "SELECT u.id, u.nombre, u.apellido, u.correo, u.telefono, u.`contraseña` AS contrasena_hash, r.nom_rol
                FROM usuarios u
                INNER JOIN rol r ON u.id_rol = r.id
                WHERE u.correo = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $usuario = $resultado->fetch_assoc();
        $stmt->close();

        return $usuario ?: null;
    }

    public function existeCorreo(string $correo): bool
    {
        $stmt = $this->conn->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $stmt->store_result();
        $existe = $stmt->num_rows > 0;
        $stmt->close();

        return $existe;
    }

    public function obtenerIdRol(string $rol): ?int
    {
        $stmt = $this->conn->prepare("SELECT id FROM rol WHERE nom_rol = ?");
        $stmt->bind_param("s", $rol);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $fila = $resultado->fetch_assoc();
        $stmt->close();

        return $fila ? (int) $fila['id'] : null;
    }

    public function crearUsuario(int $idRol, string $nombre, string $apellido, string $correo, string $hash, string $telefono): int
    {
        $stmt = $this->conn->prepare("INSERT INTO usuarios (id_rol, nombre, apellido, correo, `contraseña`, telefono) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $idRol, $nombre, $apellido, $correo, $hash, $telefono);
        $stmt->execute();
        $idUsuario = (int) $this->conn->insert_id;
        $stmt->close();

        return $idUsuario;
    }

    /**
     * Registra un productor dentro de una transaccion: crea el usuario
     * (rol productor) con su perfil de negocio/ubicacion y hasta 3
     * productos iniciales. Devuelve el id del usuario nuevo.
     */
    public function crearProductor(array $d): array
    {
        $this->conn->begin_transaction();

        try {
            $rol = 'productor';
            if (isset($d['id_rol']) && $d['id_rol'] > 0) {
                $rol = (int) $d['id_rol'];
            } else {
                $stmtRol = $this->conn->prepare("SELECT id FROM rol WHERE nom_rol = ?");
                $stmtRol->bind_param("s", $rol);
                $stmtRol->execute();
                $fila = $stmtRol->get_result()->fetch_assoc();
                $stmtRol->close();
                if (!$fila) {
                    throw new RuntimeException("El rol productor no existe");
                }
                $rol = (int) $fila['id'];
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO usuarios (id_rol, nombre, apellido, cedula, correo, `contraseña`, telefono,
                                       tipos_producto, nombre_negocio, tipo_productor, descripcion_negocio,
                                       finca_provincia, finca_distrito, finca_corregimiento, finca_direccion,
                                       finca_latitud, finca_longitud,
                                       despacho_direccion, despacho_latitud, despacho_longitud)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            // Cifrado en reposo del documento de identidad (AES-256-GCM).
            $cedulaCifrada = Cifrado::cifrar(($d['cedula'] ?? '') !== '' ? (string) $d['cedula'] : null);
            $stmt->bind_param(
                'issssssssssssssddsdd',
                $rol,
                $d['nombre'],
                $d['apellido'],
                $cedulaCifrada,
                $d['correo'],
                $d['hash'],
                $d['telefono'],
                $d['tipos_producto'],
                $d['nombre_negocio'],
                $d['tipo_productor'],
                $d['descripcion_negocio'],
                $d['finca_provincia'],
                $d['finca_distrito'],
                $d['finca_corregimiento'],
                $d['finca_direccion'],
                $d['finca_latitud'],
                $d['finca_longitud'],
                $d['despacho_direccion'],
                $d['despacho_latitud'],
                $d['despacho_longitud']
            );
            $stmt->execute();
            $idUsuario = (int) $this->conn->insert_id;
            $stmt->close();

            foreach ($d['productos'] as $p) {
                $this->crearProductoProductor(
                    $idUsuario,
                    $p['nombre'],
                    $p['descripcion'] ?? '',
                    (float) $p['precio'],
                    $p['imagen'] ?? '',
                    $d['nombre_negocio'],
                    (int) $p['cantidad'],
                    $p['unidad_vendida'] ?? '',
                    (int) ($p['id_categoria'] ?? 0)
                );
            }

            // Insertar imagenes BLOB que estan en la sesion temporal.
            // Se emparejan por orden de insercion: cada producto con imagen
            // __blob_N se corresponde con la foto en la misma posicion.
            $fotosTemp = $_SESSION['registro_fotos_temp'] ?? [];
            if (!empty($fotosTemp)) {
                unset($_SESSION['registro_fotos_temp']);
                $stmtProd = $this->conn->prepare(
                    "SELECT id, imagen FROM productos
                     WHERE id_usuario = ? AND estado_aprobacion = 'pendiente'
                     ORDER BY id ASC"
                );
                $stmtProd->bind_param('i', $idUsuario);
                $stmtProd->execute();
                $resProd = $stmtProd->get_result();
                $blobIdx = 0;
                $fotosArray = array_values($fotosTemp);
                while ($filaProd = $resProd->fetch_assoc()) {
                    $imagenVal = $filaProd['imagen'] ?? '';
                    if (str_starts_with($imagenVal, '__blob_') && $blobIdx < count($fotosArray)) {
                        $foto = $fotosArray[$blobIdx];
                        $insBlob = $this->conn->prepare(
                            "INSERT INTO imagenes_prod_productores
                             (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
                             VALUES (?, ?, ?, ?, ?, 1, ?, 0)"
                        );
                        $insBlob->bind_param(
                            'isbsiii',
                            $idUsuario, $foto['bytes'], $foto['mime'],
                            $foto['nombre'], $foto['tamano'], (int) $filaProd['id']
                        );
                        $insBlob->execute();
                        $nuevoId = (int) $insBlob->insert_id;
                        $insBlob->close();

                        $updImg = $this->conn->prepare(
                            "UPDATE productos SET imagen_id = ?, imagen = '' WHERE id = ?"
                        );
                        $updImg->bind_param('ii', $nuevoId, $filaProd['id']);
                        $updImg->execute();
                        $updImg->close();
                    }
                    $blobIdx++;
                }
            }

            $this->conn->commit();

            return [
                'id' => $idUsuario,
                'nombre' => $d['nombre'],
                'apellido' => $d['apellido'],
                'correo' => $d['correo'],
                'telefono' => $d['telefono'],
                'nom_rol' => 'productor'
            ];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    private function crearProductoProductor(int $idUsuario, string $nombre, string $descripcion, float $precio, string $imagen, string $nomProductor, int $cantidad, string $unidadVendida, int $idCategoria): void
    {
        if ($idCategoria <= 0) {
            $stmt = $this->conn->prepare(
                "INSERT INTO productos (id_usuario, nombre, descripcion, precio, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 'pendiente', NOW())"
            );
            $stmt->bind_param('issdssis', $idUsuario, $nombre, $descripcion, $precio, $imagen, $nomProductor, $cantidad, $unidadVendida);
        } else {
            $stmt = $this->conn->prepare(
                "INSERT INTO productos (id_usuario, id_categoria, nombre, descripcion, precio, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 'pendiente', NOW())"
            );
            $stmt->bind_param('iissdssis', $idUsuario, $idCategoria, $nombre, $descripcion, $precio, $imagen, $nomProductor, $cantidad, $unidadVendida);
        }
        $stmt->execute();
        $stmt->close();
    }

    /**
     * Valida que la categoria indicada exista y este activa.
     */
    public function categoriaValida(int $idCategoria): bool
    {
        $stmt = $this->conn->prepare("SELECT id FROM categorias WHERE id = ? AND estado = 'activo'");
        $stmt->bind_param("i", $idCategoria);
        $stmt->execute();
        $fila = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $fila !== null;
    }

    public function listarCategorias(): array
    {
        $resultado = $this->conn->query("SELECT id, nombre FROM categorias WHERE estado = 'activo' ORDER BY nombre ASC");
        return $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function actualizarContrasena(int $idUsuario, string $hash): void
    {
        $stmt = $this->conn->prepare("UPDATE usuarios SET `contraseña` = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }
}
