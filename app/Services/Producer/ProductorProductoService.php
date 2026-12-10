<?php

require_once __DIR__ . '/../Producto/CodigoProductoUtil.php';
require_once __DIR__ . '/../NotificacionProductoService.php';

class ProductorProductoService
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function listarCategorias(): array
    {
        $cats = [];
        $result = $this->conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
        if ($result) {
            while ($cat = $result->fetch_assoc()) {
                $cats[] = $cat;
            }
        }
        return $cats;
    }

    public function listarEstandarizadosPorCategoria(): array
    {
        $resultado = [];
        $result = $this->conn->query(
            "SELECT id, id_categoria, nombre FROM productos_estandarizados WHERE estado = 'activo' ORDER BY nombre ASC"
        );
        if ($result) {
            while ($fila = $result->fetch_assoc()) {
                $resultado[(int) $fila['id_categoria']][] = [
                    'id' => (int) $fila['id'],
                    'nombre' => $fila['nombre'],
                ];
            }
        }
        return $resultado;
    }

    public function crear(array $post, array $files, int $idUsuario, string $nombreCompleto): array
    {
        $conn = $this->conn;
        $nombre = trim($post['nombre'] ?? '');
        $descripcion = trim($post['descripcion'] ?? '');
        $precio = (float) ($post['precio'] ?? 0);
        $descuento = (float) ($post['descuento'] ?? 0);
        $imagen = trim($post['imagen'] ?? '');
        $cantidad = (int) ($post['cantidad'] ?? 0);
        $unidadVendida = trim($post['unidad_vendida'] ?? '');
        $estado = isset($post['estado']) && $post['estado'] === '0' ? 0 : 1;
        $estadoAprobacion = 'pendiente';
        $idCategoria = !empty($post['id_categoria']) ? (int) $post['id_categoria'] : null;
        $idProductoEstandar = !empty($post['id_producto_estandar']) ? (int) $post['id_producto_estandar'] : null;
        $nomProductor = trim($nombreCompleto);

        $qFinca = $conn->prepare("SELECT nombre_negocio FROM usuarios WHERE id = ?");
        if ($qFinca) {
            $qFinca->bind_param('i', $idUsuario);
            $qFinca->execute();
            if (($fFinca = $qFinca->get_result()->fetch_assoc()) && !empty(trim((string) ($fFinca['nombre_negocio'] ?? '')))) {
                $nomProductor = $fFinca['nombre_negocio'];
            }
            $qFinca->close();
        }

        $errorMessage = '';
        if ($nombre === '') {
            $errorMessage = 'El nombre del producto es obligatorio.';
        } elseif (mb_strlen($nombre) > 20) {
            $errorMessage = 'El nombre no puede superar los 20 caracteres.';
        } elseif (!preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/u', $nombre)) {
            $errorMessage = 'El nombre solo puede contener letras (las tildes sí están permitidas).';
        } elseif ($descripcion === '') {
            $errorMessage = 'La descripción es obligatoria.';
        } elseif (count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY)) < 40) {
            $palabrasDesc = count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY));
            $errorMessage = 'La descripción necesita al menos 40 palabras (llevas ' . $palabrasDesc . '). Cuenta qué es el producto, su origen y una característica clave.';
        } elseif (count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY)) > 120) {
            $palabrasDesc = count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY));
            $errorMessage = 'La descripción no puede superar las 120 palabras (tienes ' . $palabrasDesc . '). Recórtala un poco para que sea fácil de leer.';
        } elseif ($precio <= 0) {
            $errorMessage = 'El precio debe ser mayor a 0.';
        } elseif ($precio > 9999.99) {
            $errorMessage = 'El precio no puede ser mayor que B/. 9,999.99.';
        } elseif ($descuento < 0 || $descuento > 90) {
            $errorMessage = 'El descuento debe estar entre 1 y 90 %.';
        } elseif ($cantidad < 1 || $cantidad > 99999) {
            $errorMessage = 'La cantidad debe estar entre 1 y 99,999.';
        } elseif ($unidadVendida === '') {
            $errorMessage = 'Selecciona la unidad de venta del producto.';
        } elseif (empty($post['compromiso'])) {
            $errorMessage = 'Debes confirmar que el producto es de tu propia producción.';
        } elseif ($idUsuario <= 0) {
            $errorMessage = 'No se ha podido identificar al productor.';
        }

        $fotosSubidas = [];
        $errorArchivo = '';

        if ($errorMessage === '') {
            $archivos = $files['imagenes_fotos'] ?? [];
            $totalFotos = !empty($archivos['name'] ?? []) ? count($archivos['name']) : 0;
            if ($totalFotos < 2) {
                $errorArchivo = 'Agrega al menos 2 imágenes del producto (llevas ' . $totalFotos . ').';
            } elseif ($totalFotos > 5) {
                $errorArchivo = 'Máximo 5 imágenes por producto.';
            } else {
                $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
                for ($i = 0; $i < $totalFotos; $i++) {
                    if (($archivos['error'][$i] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    if (($archivos['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                        $errorArchivo = 'No se pudo subir una de las fotos del producto.';
                        break;
                    }
                    $extension = strtolower(pathinfo((string) ($archivos['name'][$i] ?? ''), PATHINFO_EXTENSION));
                    if (!in_array($extension, $permitidas, true)) {
                        $errorArchivo = 'Las fotos deben ser JPG, PNG o WEBP.';
                        break;
                    }
                    if (($archivos['size'][$i] ?? 0) > 2 * 1024 * 1024) {
                        $errorArchivo = 'Cada foto no puede superar los 2 MB.';
                        break;
                    }
                    $bytes = @file_get_contents($archivos['tmp_name'][$i]);
                    if ($bytes === false) {
                        $errorArchivo = 'No se pudo leer una de las fotos del producto.';
                        break;
                    }
                    $mime = mime_content_type($archivos['tmp_name'][$i]) ?: 'image/' . ($extension === 'jpg' ? 'jpeg' : $extension);
                    $fotosSubidas[] = [
                        'bytes'  => $bytes,
                        'mime'   => $mime,
                        'nombre' => (string) ($archivos['name'][$i] ?? ''),
                        'tamano' => strlen($bytes),
                    ];
                }
            }
        }
        if ($errorArchivo === '' && count($fotosSubidas) > 1) {
            $idxPrincipal = (int) ($post['imagen_principal'] ?? 0);
            if ($idxPrincipal > 0 && $idxPrincipal < count($fotosSubidas)) {
                $fotoElegida = $fotosSubidas[$idxPrincipal];
                array_splice($fotosSubidas, $idxPrincipal, 1);
                array_unshift($fotosSubidas, $fotoElegida);
            }
        }

        if ($errorArchivo !== '') {
            return ['status' => 'error', 'message' => $errorArchivo];
        }
        if ($errorMessage !== '') {
            return ['status' => 'error', 'message' => $errorMessage];
        }

        $referencia = $nombre;
        if ($idProductoEstandar !== null) {
            $qRef = $conn->prepare("SELECT nombre FROM productos_estandarizados WHERE id = ?");
            $qRef->bind_param('i', $idProductoEstandar);
            $qRef->execute();
            if (($fRef = $qRef->get_result()->fetch_assoc())) {
                $referencia = $fRef['nombre'];
            }
            $qRef->close();
        }
        $codigo = CodigoProductoUtil::generarCodigo($conn, $idCategoria, $referencia);

        if ($idCategoria !== null) {
            if ($idProductoEstandar !== null) {
                $stmt = $conn->prepare(
                    "INSERT INTO productos (nombre, descripcion, precio, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                     VALUES (?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );
                $stmt->bind_param('ssddssisisiiis', $nombre, $descripcion, $precio, $descuento, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idCategoria, $idProductoEstandar, $idUsuario, $codigo);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO productos (nombre, descripcion, precio, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                     VALUES (?, ?, ?, ?, '', ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW())"
                );
                $stmt->bind_param('ssddssisisiis', $nombre, $descripcion, $precio, $descuento, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idCategoria, $idUsuario, $codigo);
            }
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO productos (nombre, descripcion, precio, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                 VALUES (?, ?, ?, ?, '', ?, ?, ?, ?, ?, NULL, NULL, ?, ?, NOW())"
            );
            $stmt->bind_param('ssddssisisis', $nombre, $descripcion, $precio, $descuento, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idUsuario, $codigo);
        }

        if ($stmt) {
            if ($stmt->execute()) {
                $nuevoIdProducto = (int) $stmt->insert_id;
                $stmt->close();

                // Insertar imagenes como BLOB en imagenes_prod_productores
                if ($nuevoIdProducto > 0 && count($fotosSubidas) > 0) {
                    $insImg = $conn->prepare(
                        "INSERT INTO imagenes_prod_productores (id_usuario, imagen, tipo_mime, nombre_original, tamano_bytes, es_principal, id_producto, orden)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $orden = 0;
                    $imagenIdPrincipal = 0;
                    foreach ($fotosSubidas as $idx => $foto) {
                        $esPrincipal = $idx === 0 ? 1 : 0;
                        $insImg->bind_param(
                            'isbsiiii',
                            $idUsuario, $foto['bytes'], $foto['mime'], $foto['nombre'], $foto['tamano'], $esPrincipal, $nuevoIdProducto, $orden
                        );
                        $insImg->execute();
                        if ($idx === 0) {
                            $imagenIdPrincipal = (int) $insImg->insert_id;
                        }
                        $orden++;
                    }
                    $insImg->close();

                    // Vincular imagen principal al producto
                    if ($imagenIdPrincipal > 0) {
                        $updProd = $conn->prepare("UPDATE productos SET imagen_id = ? WHERE id = ?");
                        $updProd->bind_param('ii', $imagenIdPrincipal, $nuevoIdProducto);
                        $updProd->execute();
                        $updProd->close();
                    }
                }

                if ($nuevoIdProducto > 0) {
                    $notifSvc = new NotificacionProductoService($conn);
                    $notifSvc->notificarProductoCreado($nuevoIdProducto, $idUsuario, $nombre);
                }

                return ['status' => 'success'];
            }
            $errorMessage = 'Error al guardar el producto en la base de datos.';
            $stmt->close();
        } else {
            $errorMessage = 'Error interno al preparar la consulta.';
        }

        return ['status' => 'error', 'message' => $errorMessage];
    }

    public function eliminar(int $idProducto, int $idUsuario): void
    {
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare("DELETE FROM productos WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('ii', $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function toggleEstado(int $idProducto, int $estadoNuevo, int $idUsuario): void
    {
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare("UPDATE productos SET estado = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('iii', $estadoNuevo, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function actualizarDescuento(int $idProducto, float $descuento, int $idUsuario): void
    {
        if ($descuento < 0) {
            $descuento = 0;
        }
        if ($descuento > 90) {
            $descuento = 90;
        }
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare("UPDATE productos SET descuento = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('dii', $descuento, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function editar(array $post, int $idUsuario): void
    {
        $idProducto = (int) ($post['id_producto'] ?? 0);
        $nombre = trim($post['nombre'] ?? '');
        $descripcion = trim($post['descripcion'] ?? '');
        $precio = (float) ($post['precio'] ?? 0);
        $cantidad = (int) ($post['cantidad'] ?? 0);
        $unidadVendida = trim($post['unidad_vendida'] ?? '');
        $estado = isset($post['estado']) && $post['estado'] === '0' ? 0 : 1;

        $palabras = count(preg_split('/\s+/u', $descripcion, -1, PREG_SPLIT_NO_EMPTY));
        if ($nombre === '' || $idProducto <= 0 || $idUsuario <= 0 || $unidadVendida === ''
            || mb_strlen($nombre) < 3 || mb_strlen($nombre) > 20
            || !preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/u', $nombre)
            || $palabras < 40 || $palabras > 120
            || !is_numeric($post['precio'] ?? null) || $precio <= 0 || $precio > 9999.99
            || !preg_match('/^\d+$/', (string) ($post['cantidad'] ?? '')) || $cantidad > 99999
            || !in_array($unidadVendida, ['Kg', 'lb', 'Docena', 'Unidad', 'Litro', 'Caja'], true)) {
            return; // datos fuera de las reglas: no se guarda (el navegador ya avisa cada error)
        }
        $stmt = $this->conn->prepare("UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, cantidad = ?, unidad_vendida = ?, estado = ? WHERE id = ? AND id_usuario = ?");
        $stmt->bind_param('ssdisiii', $nombre, $descripcion, $precio, $cantidad, $unidadVendida, $estado, $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();
    }

    public function reenviarAprobacion(int $idProducto, int $idUsuario): void
    {
        if ($idProducto <= 0 || $idUsuario <= 0) {
            return;
        }
        $stmt = $this->conn->prepare(
            "UPDATE productos SET estado_aprobacion = 'pendiente', motivo_rechazo = NULL
             WHERE id = ? AND id_usuario = ?"
        );
        $stmt->bind_param('ii', $idProducto, $idUsuario);
        $stmt->execute();
        $stmt->close();

        $nombreProd = '';
        $stmtN = $this->conn->prepare("SELECT nombre FROM productos WHERE id = ?");
        $stmtN->bind_param('i', $idProducto);
        $stmtN->execute();
        $fN = $stmtN->get_result()->fetch_assoc();
        $stmtN->close();
        $nombreProd = $fN['nombre'] ?? '';
        if ($nombreProd !== '') {
            $notifSvc = new NotificacionProductoService($this->conn);
            $notifSvc->notificarProductoCreado($idProducto, $idUsuario, $nombreProd);
        }
    }
}