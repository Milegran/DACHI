<?php
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
require_once __DIR__ . '/../../app/Services/Producto/CodigoProductoUtil.php';
require_once __DIR__ . '/productor_panel_data.php';

if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    header('Location: ../../index.php');
    exit;
}

$usuarioActual = $_SESSION['usuario'];
$rolSesion = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
if (!in_array($rolSesion, ['productor', 'administrador', 'admin'], true)) {
    header('Location: ../../panel.php');
    exit;
}

$errorMessage = (string) ($_GET['error'] ?? '');
$categories = [];

$categoryResult = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
if ($categoryResult) {
    while ($category = $categoryResult->fetch_assoc()) {
        $categories[] = $category;
    }
}

$estandarizadosPorCat = [];
$estCatResult = $conn->query(
    "SELECT id, id_categoria, nombre FROM productos_estandarizados WHERE estado = 'activo' ORDER BY nombre ASC"
);
if ($estCatResult) {
    while ($f3 = $estCatResult->fetch_assoc()) {
        $estandarizadosPorCat[(int)$f3['id_categoria']][] = ['id' => (int)$f3['id'], 'nombre' => $f3['nombre']];
    }
}
$estandarizadosJson = json_encode($estandarizadosPorCat, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_producto'])) {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = (float)($_POST['precio'] ?? 0);
    $descuento = (float)($_POST['descuento'] ?? 0);
    $imagen = trim($_POST['imagen'] ?? '');
    $cantidad = (int)($_POST['cantidad'] ?? 0);
    $unidadVendida = trim($_POST['unidad_vendida'] ?? '');
    $estado = isset($_POST['estado']) && $_POST['estado'] === '0' ? 0 : 1;
    $estadoAprobacion = 'pendiente';
    $idCategoria = !empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null;
    $idProductoEstandar = !empty($_POST['id_producto_estandar']) ? (int)$_POST['id_producto_estandar'] : null;
    $nomProductor = trim(($usuarioActual['nombre'] ?? '') . ' ' . ($usuarioActual['apellido'] ?? ''));
    $idUsuario = (int)($usuarioActual['id'] ?? 0);

    $qFinca = $conn->prepare("SELECT nombre_negocio FROM usuarios WHERE id = ?");
    if ($qFinca) {
        $qFinca->bind_param('i', $idUsuario);
        $qFinca->execute();
        if (($fFinca = $qFinca->get_result()->fetch_assoc()) && !empty(trim((string)($fFinca['nombre_negocio'] ?? '')))) {
            $nomProductor = $fFinca['nombre_negocio'];
        }
        $qFinca->close();
    }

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
    } elseif ($descuento < 0 || $descuento > 100) {
        $errorMessage = 'El descuento debe estar entre 0 y 100%.';
    } elseif ($cantidad < 0) {
        $errorMessage = 'La cantidad no puede ser negativa.';
    } elseif ($unidadVendida === '') {
        $errorMessage = 'Selecciona la unidad de venta del producto.';
    } elseif (empty($_POST['compromiso'])) {
        $errorMessage = 'Debes confirmar que el producto es de tu propia producción.';
    } elseif ($idUsuario <= 0) {
        $errorMessage = 'No se ha podido identificar al productor.';
    }

    $fotosSubidas = [];
    $errorArchivo = '';

    if ($errorMessage === '') {
        $archivos = $_FILES['imagenes_fotos'] ?? [];
        $totalFotos = !empty($archivos['name'] ?? []) ? count($archivos['name']) : 0;
        if ($totalFotos < 2) {
            $errorArchivo = 'Agrega al menos 2 imágenes del producto (llevas ' . $totalFotos . ').';
        } elseif ($totalFotos > 5) {
            $errorArchivo = 'Máximo 5 imágenes por producto.';
        } else {
            $dirImg = __DIR__ . '/../../img/productos';
            if (!is_dir($dirImg)) {
                @mkdir($dirImg, 0775, true);
            }
            for ($i = 0; $i < $totalFotos; $i++) {
                if (($archivos['error'][$i] ?? UPLOAD_ERR_OK) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $extension = strtolower(pathinfo((string)($archivos['name'][$i] ?? ''), PATHINFO_EXTENSION));
                $permitidas = ['jpg', 'jpeg', 'png', 'webp'];
                if (($archivos['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                    $errorArchivo = 'No se pudo subir una de las fotos del producto.';
                    break;
                } elseif (!in_array($extension, $permitidas, true)) {
                    $errorArchivo = 'Las fotos deben ser JPG, PNG o WEBP.';
                    break;
                } elseif (($archivos['size'][$i] ?? 0) > 2 * 1024 * 1024) {
                    $errorArchivo = 'Cada foto no puede superar los 2 MB.';
                    break;
                } else {
                    $nombreFoto = 'prod_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
                    if (move_uploaded_file($archivos['tmp_name'][$i], $dirImg . '/' . $nombreFoto)) {
                        $fotosSubidas[] = 'img/productos/' . $nombreFoto;
                    } else {
                        $errorArchivo = 'No se pudo subir una de las fotos del producto.';
                        break;
                    }
                }
            }
        }
    }
    if ($errorArchivo === '' && count($fotosSubidas) > 1) {
        $idxPrincipal = (int)($_POST['imagen_principal'] ?? 0);
        if ($idxPrincipal > 0 && $idxPrincipal < count($fotosSubidas)) {
            $fotoElegida = $fotosSubidas[$idxPrincipal];
            array_splice($fotosSubidas, $idxPrincipal, 1);
            array_unshift($fotosSubidas, $fotoElegida);
        }
    }

    if ($errorArchivo !== '') {
        $errorMessage = $errorArchivo;
    } elseif (count($fotosSubidas) > 0) {
        $imagen = $fotosSubidas[0];
    }

    if ($errorMessage === '') {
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
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
                );
                $stmt->bind_param('ssddssisisiiis', $nombre, $descripcion, $precio, $descuento, $imagen, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idCategoria, $idProductoEstandar, $idUsuario, $codigo);
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO productos (nombre, descripcion, precio, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, NOW())"
                );
                $stmt->bind_param('ssddssisisiis', $nombre, $descripcion, $precio, $descuento, $imagen, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idCategoria, $idUsuario, $codigo);
            }
        } else {
            $stmt = $conn->prepare(
                "INSERT INTO productos (nombre, descripcion, precio, descuento, imagen, nom_productor, cantidad, unidad_vendida, estado, estado_aprobacion, id_categoria, id_producto_estandar, id_usuario, codigo, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?, ?, NOW())"
            );
            $stmt->bind_param('ssddssisisis', $nombre, $descripcion, $precio, $descuento, $imagen, $nomProductor, $cantidad, $unidadVendida, $estado, $estadoAprobacion, $idUsuario, $codigo);
        }

        if ($stmt) {
            if ($stmt->execute()) {
                $nuevoIdProducto = (int)$stmt->insert_id;
                $stmt->close();

                if ($nuevoIdProducto > 0 && count($fotosSubidas) > 1) {
                    $resto = array_slice($fotosSubidas, 1, 4);
                    $galStmt = $conn->prepare("INSERT INTO imagenes (id_producto, ruta, orden) VALUES (?, ?, ?)");
                    $orden = 1;
                    foreach ($resto as $ruta) {
                        $galStmt->bind_param('isi', $nuevoIdProducto, $ruta, $orden);
                        $galStmt->execute();
                        $orden++;
                    }
                    $galStmt->close();
                }

                if ($nuevoIdProducto > 0) {
                    require_once __DIR__ . '/../../app/Services/NotificacionProductoService.php';
                    $notifSvc = new NotificacionProductoService($conn);
                    $notifSvc->notificarProductoCreado($nuevoIdProducto, $idUsuario, $nombre);
                }

                $conn->close();
                header('Location: productor_prod.php?success=Producto+creado+correctamente');
                exit;
            }
            $errorMessage = 'Error al guardar el producto en la base de datos.';
            $stmt->close();
        } else {
            $errorMessage = 'Error interno al preparar la consulta.';
        }
    }
}

$contexto = obtenerContextoProductor($conn, $usuarioActual);
$conn->close();

$pageTitle = 'Agregar Producto';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<div class="max-w-[82rem] mx-auto">
    <div class="flex items-end justify-between mb-stack-lg">
        <div>
            <p class="font-label-sm text-label-sm text-outline uppercase tracking-wider mb-1">Productos</p>
            <h2 class="font-headline-lg text-headline-lg text-primary">Agregar Producto</h2>
            <p class="text-body-sm text-secondary mt-1">Publica un nuevo producto para venderlo en DACHI. Pasa por aprobación antes de estar disponible.</p>
        </div>
    </div>

    <?php if ($errorMessage): ?>
        <div class="mb-6 rounded-2xl border border-error-container bg-error-container px-4 py-3 text-sm text-on-error-container"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" action="productor.php?accion=nuevo_producto" enctype="multipart/form-data" onsubmit="return validarFormulario()">
        <input type="hidden" name="id_producto_estandar" id="idProductoEstandar" value="" />
        <input type="file" name="imagenes_fotos[]" id="imagenesFotos" accept="image/jpeg,image/png,image/webp" multiple
            class="sr-only" onchange="previewFotos()" />
        <input type="hidden" name="imagen_principal" id="imagenPrincipalHidden" value="0" />

        <div class="stepper mb-stack-lg">
            <div class="step" id="step1">
                <div class="circle active bg-primary text-primary-fixed" id="step1Circle">1</div>
                <div class="label">
                    <div class="title text-on-surface" id="step1Label">Información General</div>
                    <div class="status text-muted" id="step1Status">Paso actual</div>
                </div>
            </div>

            <div class="connector"><div class="fill bg-primary" id="connector1Fill"></div></div>

            <div class="step" id="step2">
                <div class="circle upcoming" id="step2Circle">2</div>
                <div class="label">
                    <div class="title text-muted" id="step2Label">Precios e Inventario</div>
                    <div class="status text-muted" id="step2Status">Pendiente</div>
                </div>
            </div>

            <div class="connector"><div class="fill bg-primary" id="connector2Fill"></div></div>

            <div class="step" id="step3">
                <div class="circle done bg-primary text-primary-fixed" id="step3Circle">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12l5 5L20 6"/></svg>
                </div>
                <div class="label">
                    <div class="title text-primary" id="step3Label">Imágenes y Publicación</div>
                    <div class="status text-muted" id="step3Status">Completado</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter">
            <div class="lg:col-span-8 flex flex-col gap-gutter">
                <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">Información General</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter mb-stack-md">
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Categoría</label>
                            <select name="id_categoria" id="prodCategoria" onchange="populateProductSelect()" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                <option value="">Sin categoría</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Producto del catálogo <span class="font-normal text-outline font-label-sm text-label-sm">(opcional)</span></label>
                            <select name="producto_estandar_seleccion" id="prodEstandar" onchange="fillProductName()" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none">
                                <option value="">Selecciona una categoría primero</option>
                            </select>
                            <p class="text-label-sm text-secondary hidden" id="prodEstandarAviso"><span class="font-semibold text-on-surface">Producto estándar:</span> <span id="prodEstandarNombre"></span></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter mb-stack-md">
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Nombre del producto <span class="font-normal text-outline font-label-sm text-label-sm">(nombre con el que se venderá)</span></label>
                            <input type="text" name="nombre" id="prodNombre" maxlength="20" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="Ej. Mango Verde" />
                            <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1" id="prodNombreHelp"></p>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Finca <span class="font-normal text-outline font-label-sm text-label-sm">(nombre del negocio o finca)</span></label>
                            <input type="text" id="prodProductor" value="<?= htmlspecialchars(trim((string)($contexto['usuario']['nombre_negocio'] ?? '')) !== '' ? trim($contexto['usuario']['nombre_negocio']) : trim(($usuarioActual['nombre'] ?? '') . ' ' . ($usuarioActual['apellido'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" disabled class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white text-secondary font-label-bold" />
                        </div>
                    </div>
                    <div class="space-y-stack-md">
                        <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Descripción</label>
                        <textarea name="descripcion" id="prodDescripcion" rows="4" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="Cuenta qué es el producto, su origen y una característica importante. Mínimo 40 palabras, máximo 120."></textarea>
                        <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1" id="prodDescripcionHelp"></p>
                    </div>
                </div>

                <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">Precios e Inventario</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter mb-stack-md">
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Unidad de venta</label>
                            <select name="unidad_vendida" id="prodUnidad" onchange="actualizarPrecioPorUnidad()" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required>
                                <option value="">Selecciona</option>
                                <option>Kg</option>
                                <option>lb</option>
                                <option>Docena</option>
                                <option>Unidad</option>
                                <option>Litro</option>
                                <option>Caja</option>
                            </select>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Precio por <span id="precioPor">unidad</span> (B/.)</label>
                            <input type="text" name="precio" id="prodPrecio" inputmode="decimal" autocomplete="off" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="0.00" />
                            <p class="font-label-sm text-label-sm text-on-surface-variant mt-1 ml-1" id="precioEjemplo">Precio por unidad: B/. 1.50 por kg</p>
                        </div>
                        <div class="space-y-stack-md">
                            <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Cantidad disponible para la venta</label>
                            <input type="text" name="cantidad" id="prodCantidad" inputmode="decimal" autocomplete="off" class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" required placeholder="0" />
                        </div>
                    </div>

                    <div id="promoDescuentoBlock" class="hidden border-t border-outline-variant mt-stack-md pt-stack-md space-y-stack-md">
                        <label class="block font-label-md text-label-md text-on-surface-variant">Promoción <span class="font-normal text-outline font-label-sm text-label-sm">(opcional)</span></label>
                        <p class="font-body-sm text-body-sm text-on-surface">¿Quieres ofrecer este producto a un precio promocional con descuento?</p>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" id="btnDescuentoSi" onclick="aplicarOpcionDescuento(true)" class="rounded-xl border border-outline-variant bg-white px-4 py-3 font-label-sm text-label-sm text-on-surface-variant transition-all active:scale-[0.98]">Sí, aplicar descuento</button>
                            <button type="button" id="btnDescuentoNo" onclick="aplicarOpcionDescuento(false)" class="rounded-xl border border-primary bg-primary px-4 py-3 font-label-sm text-label-sm text-white shadow-sm transition-all active:scale-[0.98]">No, conservar el precio</button>
                        </div>
                        <div id="descuentoPanel" class="hidden space-y-stack-md">
                            <div>
                                <label for="prodDescuento" class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Porcentaje de descuento</label>
                                <div class="relative">
                                    <input type="text" name="descuento" id="prodDescuento" inputmode="decimal" autocomplete="off" class="w-full max-w-xs px-4 py-3 pr-12 rounded-xl border border-outline-variant bg-white focus:border-primary focus:ring-1 focus:ring-primary outline-none" placeholder="Ej. 15" oninput="updatePreview()" />
                                    <span class="absolute inset-y-0 right-4 flex items-center font-label-bold text-label-bold text-on-surface-variant">%</span>
                                </div>
                            </div>
                            <p class="font-label-sm text-label-sm text-primary mt-1 ml-1 hidden" id="precioFinalBox">Descuento de <span class="font-bold" id="descuentoMonto">B/ 0.00</span> · Precio final: <span class="font-bold" id="precioFinal">B/ 0.00</span></p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between py-stack-sm border-t border-outline-variant mt-stack-md">
                        <div>
                            <span class="block font-label-md text-label-md text-on-surface uppercase tracking-wider">Estado del Producto</span>
                            <span class="font-body-sm text-body-sm text-on-surface-variant">Visible para los clientes del catálogo.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="hidden" name="estado" value="0" />
                            <input type="checkbox" name="estado" value="1" checked id="prodEstado" class="sr-only peer" onchange="document.getElementById('estadoLabel').textContent = this.checked ? 'Activo' : 'Inactivo'" />
                            <div class="w-11 h-6 bg-surface-variant peer-focus:outline-none rounded-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border after:border-gray-300 after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-full peer-checked:after:border-white peer-checked:bg-primary"></div>
                            <span class="ml-3 font-label-sm text-label-sm text-on-surface uppercase" id="estadoLabel">Activo</span>
                        </label>
                    </div>
                </div>

                <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6 lg:hidden">
                    <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">Imágenes y Publicación</h3>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Fotos del producto</label>
                    <label for="imagenesFotos" class="fotos-drop-label w-full border-2 border-dashed border-outline-muted rounded-xl p-stack-lg flex flex-col items-center justify-center text-center cursor-pointer hover:bg-primary-container/5 transition-colors group">
                        <span class="material-symbols-outlined text-primary text-4xl mb-2 group-hover:scale-110 transition-transform">cloud_upload</span>
                        <span class="font-label-sm text-label-sm text-on-surface mb-1">Arrastra o selecciona</span>
                        <span class="font-label-sm text-label-sm text-on-surface-variant">Entre 2 y 5 imágenes · JPG, PNG o WEBP · máx. 2 MB c/u</span>
                    </label>
                    <div class="relative mt-4 fotos-carousel">
    <button type="button" class="fotos-nav fotos-nav-prev" aria-label="Ver fotos anteriores" title="Ver fotos anteriores"><span class="material-symbols-outlined">chevron_left</span></button>
    <div class="flex gap-3 overflow-x-auto scroll-smooth fotos-preview-box px-1 py-1"></div>
    <button type="button" class="fotos-nav fotos-nav-next" aria-label="Ver más fotos" title="Ver más fotos"><span class="material-symbols-outlined">chevron_right</span></button>
</div>
                    <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1 fotos-help"></p>
                </div>

                <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                    <label class="flex items-start gap-3 text-body-sm text-on-surface cursor-pointer">
                        <input type="checkbox" name="compromiso" value="1" id="compromiso" class="mt-1 h-4 w-4 rounded border-outline-variant text-primary focus:ring-primary" required />
                        <span>Declaro que el producto que publico es de mi propia producción y cumple con las normas sanitarias.</span>
                    </label>
                </div>

                <div class="flex flex-col sm:flex-row items-center justify-end gap-3">
                    <a href="productor_prod.php" class="w-full sm:w-auto px-6 py-3 rounded-xl border border-outline-variant text-on-surface font-semibold text-center hover:bg-surface-container-low transition-all">Cancelar</a>
                    <button type="submit" name="crear_producto" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-6 py-3 text-sm font-semibold text-white shadow-sm transition-all hover:bg-primary-dark active:scale-[0.98]">
                        <span class="material-symbols-outlined text-[20px]">add</span>
                        Guardar producto
                    </button>
                </div>
            </div>

            <div class="lg:col-span-4 hidden lg:block">
                <div class="sticky top-24 flex flex-col gap-gutter">
                    <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">Imágenes del Producto</h3>
                        <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Fotos del producto</label>
                        <label for="imagenesFotos" class="fotos-drop-label w-full border-2 border-dashed border-outline-muted rounded-xl p-stack-lg flex flex-col items-center justify-center text-center cursor-pointer hover:bg-primary-container/5 transition-colors group">
                            <span class="material-symbols-outlined text-primary text-4xl mb-2 group-hover:scale-110 transition-transform">cloud_upload</span>
                            <span class="font-label-sm text-label-sm text-on-surface mb-1">Arrastra o selecciona</span>
                            <span class="font-label-sm text-label-sm text-on-surface-variant">Entre 2 y 5 imágenes · JPG, PNG o WEBP · máx. 2 MB c/u</span>
                        </label>
                        <div class="relative mt-4 fotos-carousel">
    <button type="button" class="fotos-nav fotos-nav-prev" aria-label="Ver fotos anteriores" title="Ver fotos anteriores"><span class="material-symbols-outlined">chevron_left</span></button>
    <div class="flex gap-3 overflow-x-auto scroll-smooth fotos-preview-box px-1 py-1"></div>
    <button type="button" class="fotos-nav fotos-nav-next" aria-label="Ver más fotos" title="Ver más fotos"><span class="material-symbols-outlined">chevron_right</span></button>
</div>
                    <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1 fotos-help"></p>
                    </div>

                    <div class="bg-surface-lowest border border-outline-variant rounded-xl p-6">
                        <h3 class="font-headline-sm text-headline-sm text-on-surface mb-stack-md border-b border-outline-variant pb-2">Vista Previa</h3>
                        <div class="border border-outline-variant rounded-xl overflow-hidden">
                            <div class="w-full aspect-video bg-surface-container relative overflow-hidden">
                                <img src="" alt="" id="previewImg" class="w-full h-full object-cover hidden" />
                                <div class="absolute inset-0 flex items-center justify-center text-on-surface-variant" id="previewImgPlaceholder">
                                    <span class="material-symbols-outlined text-4xl">image</span>
                                </div>
                                <div class="absolute top-3 left-3 bg-primary text-white px-3 py-1 rounded-full flex items-center gap-1 shadow-sm">
                                    <span class="material-symbols-outlined text-sm">verified</span>
                                    <span class="font-label-sm text-label-sm">100% Orgánico</span>
                                </div>
                            </div>
                            <div class="p-stack-md">
                                <div class="flex justify-between items-start gap-2 mb-2">
                                    <h4 class="font-headline-sm text-headline-sm text-on-surface leading-tight" id="previewName">Nombre del producto</h4>
                                    <div class="bg-primary-fixed text-primary px-2 py-1 rounded text-sm font-bold whitespace-nowrap">
                                        <span id="previewPriceOld" class="hidden line-through text-on-surface-variant font-normal mr-1"></span><span id="previewPrice">B/ 0.00</span><span id="previewUnit">/kg</span>
                                    </div>
                                </div>
                                <p class="font-label-sm text-label-sm text-primary uppercase tracking-wider mb-1" id="previewCategory">Categoría</p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant" id="previewProducer"></p>
                                <p class="font-body-sm text-body-sm text-on-surface-variant mt-1 line-clamp-3" id="previewDescription">Describe tu producto: características, métodos de cultivo y más.</p>
                                <button type="button" class="w-full mt-4 bg-primary text-white py-3 rounded-lg flex items-center justify-center gap-2 font-semibold text-sm hover:bg-primary-dark transition-colors shadow-sm">
                                    <span class="material-symbols-outlined">shopping_cart</span>
                                    Agregar al Carrito
                                </button>
                            </div>
                        </div>
                        <p class="text-center font-label-sm text-label-sm text-on-surface-variant mt-4">La vista previa se actualiza mientras escribes.</p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const ESTANDARIZADOS = <?= $estandarizadosJson ?: '{}' ?>;

function populateProductSelect() {
    const cat = document.getElementById('prodCategoria').value;
    const sel = document.getElementById('prodEstandar');
    if (!cat) {
        sel.innerHTML = '<option value="">Selecciona una categoría primero</option>';
        document.getElementById('idProductoEstandar').value = '';
        return;
    }
    const items = ESTANDARIZADOS[cat] || [];
    sel.innerHTML = '';
    if (!items.length) {
        sel.innerHTML = '<option value="">Sin productos en esta categoría</option>';
        return;
    }
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = 'Selecciona un producto';
    sel.appendChild(placeholder);
    items.forEach(function (p) {
        const o = document.createElement('option');
        o.value = p.id;
        o.textContent = p.nombre;
        sel.appendChild(o);
    });
}

function fillProductName() {
    const sel = document.getElementById('prodEstandar');
    const hidden = document.getElementById('idProductoEstandar');
    const aviso = document.getElementById('prodEstandarAviso');
    const avisoNombre = document.getElementById('prodEstandarNombre');
    if (sel.value) {
        hidden.value = sel.value;
        avisoNombre.textContent = sel.options[sel.selectedIndex].textContent;
        aviso.classList.remove('hidden');
    } else {
        hidden.value = '';
        aviso.classList.add('hidden');
    }
}

function setStepState(i, state) {
    const circle = document.getElementById('step' + (i + 1) + 'Circle');
    const label = document.getElementById('step' + (i + 1) + 'Label');
    const status = document.getElementById('step' + (i + 1) + 'Status');
    if (!circle || !label || !status) return;

    if (state === 'done') {
        circle.className = 'circle done bg-primary text-primary-fixed';
        circle.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12l5 5L20 6"/></svg>';
        label.className = 'title text-primary';
        status.textContent = 'Completado';
    } else if (state === 'active') {
        circle.className = 'circle active bg-primary text-primary-fixed';
        circle.innerHTML = (i + 1);
        label.className = 'title text-on-surface';
        status.textContent = 'Paso actual';
    } else {
        circle.className = 'circle upcoming';
        circle.innerHTML = (i + 1);
        label.className = 'title text-muted';
        status.textContent = 'Pendiente';
    }
}

function updateStepper() {
    const nombre = (document.getElementById('prodNombre').value || '').trim();
    const descripcion = (document.getElementById('prodDescripcion').value || '').trim();
    const precio = parseFloat(document.getElementById('prodPrecio').value || '0');
    const unidad = (document.getElementById('prodUnidad').value || '').trim();
    const compromiso = document.getElementById('compromiso');

    const done1 = nombre !== '' && descripcion !== '';
    const done2 = !isNaN(precio) && precio > 0 && unidad !== '';
    const done3 = !!compromiso && compromiso.checked;
    const done = [done1, done2, done3];
    const firstIncomplete = done.indexOf(false);

    for (let i = 0; i < 3; i++) {
        if (done[i]) {
            setStepState(i, 'done');
        } else if (i === firstIncomplete) {
            setStepState(i, 'active');
        } else {
            setStepState(i, 'upcoming');
        }
    }

    const fill1 = document.getElementById('connector1Fill');
    const fill2 = document.getElementById('connector2Fill');
    if (fill1) fill1.style.width = done[0] ? '100%' : '0%';
    if (fill2) fill2.style.width = done[0] && done[1] ? '100%' : '0%';
}

function pintarBtnDescuento(btn, activo) {
    if (!btn) return;
    'border-primary bg-primary text-white shadow-sm border-outline-variant bg-surface-low text-on-surface bg-white text-on-surface-variant'.split(' ').forEach(function (c) {
        btn.classList.remove(c);
    });
    if (activo) {
        btn.classList.add('border-primary', 'bg-primary', 'text-white', 'shadow-sm');
    } else {
        btn.classList.add('border-outline-variant', 'bg-white', 'text-on-surface-variant');
    }
}

function actualizarPrecioPorUnidad() {
    var unidad = (document.getElementById('prodUnidad').value || '').trim();
    var esq = unidad ? unidad.charAt(0).toLowerCase() + unidad.slice(1) : 'unidad';
    document.getElementById('precioPor').textContent = esq;
    document.getElementById('precioEjemplo').textContent = 'Precio por unidad: B/. 1.50 por ' + esq;
}

function aplicarOpcionDescuento(con) {
    const btnSi = document.getElementById('btnDescuentoSi');
    const btnNo = document.getElementById('btnDescuentoNo');
    const panel = document.getElementById('descuentoPanel');
    const input = document.getElementById('prodDescuento');
    if (!btnSi || !btnNo || !panel || !input) return;
    if (con) {
        pintarBtnDescuento(btnSi, true);
        pintarBtnDescuento(btnNo, false);
        panel.classList.remove('hidden');
        setTimeout(function () { input.focus(); }, 60);
    } else {
        pintarBtnDescuento(btnNo, true);
        pintarBtnDescuento(btnSi, false);
        panel.classList.add('hidden');
        if (input.value) input.value = '';
        updatePreview();
    }
}

function updatePreview() {
    const nombre = document.getElementById('prodNombre');
    const categoria = document.getElementById('prodCategoria');
    const productor = document.getElementById('prodProductor');
    const precio = document.getElementById('prodPrecio');
    const descuento = document.getElementById('prodDescuento');
    const unidad = document.getElementById('prodUnidad');
    const descripcion = document.getElementById('prodDescripcion');

    const elNombre = document.getElementById('previewName');
    const elCat = document.getElementById('previewCategory');
    const elProductor = document.getElementById('previewProducer');
    const elPrecio = document.getElementById('previewPrice');
    const elPrecioOld = document.getElementById('previewPriceOld');
    const elUnidad = document.getElementById('previewUnit');
    const elDesc = document.getElementById('previewDescription');

    if (nombre && elNombre) elNombre.textContent = nombre.value.trim() || 'Nombre del producto';
    if (categoria && elCat) elCat.textContent = categoria.value ? categoria.options[categoria.selectedIndex].textContent.trim() : 'Sin categoría';
    if (productor && elProductor) elProductor.textContent = productor.value || '';

    const pValor = precio && precio.value ? parseFloat(precio.value) : 0;
    const dValor = descuento && descuento.value ? parseFloat(descuento.value) : 0;
    const promoBlock = document.getElementById('promoDescuentoBlock');
    if (promoBlock) {
        if (pValor > 0) {
            promoBlock.classList.remove('hidden');
        } else {
            promoBlock.classList.add('hidden');
        }
    }
    const conDescuento = dValor > 0 && pValor > 0;
    const dMonto = conDescuento ? pValor * Math.min(dValor, 100) / 100 : 0;
    const precioFinal = conDescuento ? pValor - dMonto : pValor;

    if (precio && elPrecio) elPrecio.textContent = precioFinal > 0 ? 'B/ ' + precioFinal.toFixed(2) : 'B/ 0.00';
    if (elPrecioOld) {
        if (conDescuento) {
            elPrecioOld.textContent = 'B/ ' + pValor.toFixed(2);
            elPrecioOld.classList.remove('hidden');
        } else {
            elPrecioOld.classList.add('hidden');
        }
    }

    const precioFinalBox = document.getElementById('precioFinalBox');
    const precioFinalSpan = document.getElementById('precioFinal');
    const descuentoMonto = document.getElementById('descuentoMonto');
    if (precioFinalBox) {
        if (conDescuento) {
            precioFinalBox.classList.remove('hidden');
            if (precioFinalSpan) precioFinalSpan.textContent = 'B/ ' + precioFinal.toFixed(2);
            if (descuentoMonto) descuentoMonto.textContent = 'B/ ' + dMonto.toFixed(2);
        } else {
            precioFinalBox.classList.add('hidden');
        }
    }

    if (unidad && elUnidad) {
        const u = unidad.value ? unidad.options[unidad.selectedIndex].textContent.trim().toLowerCase() : '';
        elUnidad.textContent = u ? '/' + u : '/kg';
    }
    if (descripcion && elDesc) elDesc.textContent = descripcion.value.trim() || 'Describe tu producto: características, métodos de cultivo y más.';
    updateStepper();
}

function contarFotos() {
    return fotosArchivos.length;
}

function actualizarAyudaFotos() {
    const n = contarFotos();
    document.querySelectorAll('.fotos-help').forEach(function (el) {
        el.classList.remove('text-error', 'text-primary');
        if (n === 0) {
            el.textContent = '';
        } else if (n < 2) {
            el.classList.add('text-error');
            el.textContent = 'Necesitas al menos 2 imágenes (llevas ' + n + '). La primera imagen es la del catálogo.';
        } else if (n > 5) {
            el.classList.add('text-error');
            el.textContent = 'Máximo 5 imágenes (escogiste ' + n + ').';
        } else {
            el.classList.add('text-primary');
            el.textContent = '¡Perfecto! ' + n + ' imágenes de 5 - mínimo 2.';
        }
    });
}

let fotosArchivos = [];
let indicePrincipal = 0;

function guardarIndicePrincipal() {
    const hidden = document.getElementById('imagenPrincipalHidden');
    if (hidden) hidden.value = String(indicePrincipal);
}

function crearMiniatura(file, nombre, indice) {
    const contenedor = document.createElement('div');
    contenedor.className = 'relative shrink-0 fotos-miniatura';
    contenedor.style.width = '96px';
    contenedor.style.height = '96px';

    const img = document.createElement('img');
    img.className = 'w-full h-full rounded-xl object-cover border border-outline-variant';
    img.style.width = '100%';
    img.style.height = '100%';
    img.style.objectFit = 'cover';
    img.style.display = 'block';
    img.alt = nombre || '';
    img.src = URL.createObjectURL(file);
    img.onerror = function () {
        const fallback = document.createElement('div');
        fallback.className = 'w-full h-full rounded-xl border border-outline-variant flex flex-col items-center justify-center gap-0.5 bg-surface-container text-center px-1';
        fallback.style.width = '96px';
        fallback.style.height = '96px';
        fallback.innerHTML = '<span class="material-symbols-outlined text-lg text-outline">broken_image</span><span class="text-[10px] leading-tight text-on-surface-variant">No se pudo previsualizar</span>';
        img.replaceWith(fallback);
    };

    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'fotos-principal-btn absolute top-1 right-1 w-7 h-7 rounded-full flex items-center justify-center shadow-sm transition-colors';
    boton.title = 'Usar esta foto como imagen principal del catálogo';
    boton.style.background = 'rgba(255,255,255,0.92)';
    boton.innerHTML = '<span class="material-symbols-outlined text-[18px]">star_border</span>';
    boton.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        fijarPrincipal(indice);
    });

    const botonQuitar = document.createElement('button');
    botonQuitar.type = 'button';
    botonQuitar.className = 'fotos-quitar-btn absolute top-1 left-1 w-7 h-7 rounded-full flex items-center justify-center shadow-sm transition-colors';
    botonQuitar.title = 'Quitar esta foto';
    botonQuitar.style.background = 'rgba(255,255,255,0.92)';
    botonQuitar.innerHTML = '<span class="material-symbols-outlined text-[18px]">close</span>';
    botonQuitar.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        eliminarFoto(indice);
    });

    contenedor.appendChild(img);
    contenedor.appendChild(boton);
    contenedor.appendChild(botonQuitar);
    return contenedor;
}

function actualizarBadgesPrincipal() {
    document.querySelectorAll('.fotos-carousel').forEach(function (carousel) {
        const items = carousel.querySelectorAll('.fotos-miniatura');
        items.forEach(function (item, i) {
            const btn = item.querySelector('.fotos-principal-btn');
            if (!btn) return;
            const esPrincipal = i === indicePrincipal;
            btn.classList.toggle('fotos-principal-active', esPrincipal);
            btn.innerHTML = '<span class="material-symbols-outlined text-[18px]">' + (esPrincipal ? 'star' : 'star_border') + '</span>';
            btn.querySelector('span').style.color = esPrincipal ? '#F59E0B' : '#6B7280';
            item.classList.toggle('fotos-miniatura-principal', esPrincipal);
        });
    });
}

function actualizarCarruseles() {
    const hayVarias = fotosArchivos.length > 1;
    document.querySelectorAll('.fotos-carousel').forEach(function (carousel) {
        const box = carousel.querySelector('.fotos-preview-box');
        const prev = carousel.querySelector('.fotos-nav-prev');
        const next = carousel.querySelector('.fotos-nav-next');
        if (!box || !prev || !next) return;
        prev.style.display = hayVarias ? 'flex' : 'none';
        next.style.display = hayVarias ? 'flex' : 'none';
    });
}

function renderMiniaturas() {
    if (indicePrincipal >= fotosArchivos.length) indicePrincipal = 0;
    document.querySelectorAll('.fotos-preview-box').forEach(function (box) {
        box.innerHTML = '';
        for (let i = 0; i < fotosArchivos.length; i++) {
            box.appendChild(crearMiniatura(fotosArchivos[i], fotosArchivos[i].name, i));
        }
    });
    actualizarBadgesPrincipal();
    actualizarCarruseles();
}

function fijarPrincipal(indice) {
    if (indice < 0 || indice >= fotosArchivos.length) return;
    indicePrincipal = indice;
    guardarIndicePrincipal();
    actualizarBadgesPrincipal();
    refrescarPreviewPrincipal();
}

function eliminarFoto(indice) {
    if (indice < 0 || indice >= fotosArchivos.length) return;
    fotosArchivos.splice(indice, 1);
    if (indicePrincipal === indice) {
        indicePrincipal = fotosArchivos.length > 0 ? 0 : 0;
    } else if (indicePrincipal > indice) {
        indicePrincipal = indicePrincipal - 1;
    }
    guardarIndicePrincipal();
    actualizarInputFotos();
    renderMiniaturas();
    refrescarPreviewPrincipal();
    actualizarAyudaFotos();
}

function actualizarInputFotos() {
    const input = document.getElementById('imagenesFotos');
    if (!input) return;
    const dt = new DataTransfer();
    fotosArchivos.forEach(function (f) { dt.items.add(f); });
    input.files = dt.files;
}

function refrescarPreviewPrincipal() {
    const previewImg = document.getElementById('previewImg');
    const placeholder = document.getElementById('previewImgPlaceholder');
    if (!previewImg) return;
    if (fotosArchivos.length === 0) {
        previewImg.src = '';
        previewImg.classList.add('hidden');
        if (placeholder) placeholder.classList.remove('hidden');
        return;
    }
    previewImg.onerror = function () {
        previewImg.classList.add('hidden');
        if (placeholder) placeholder.classList.remove('hidden');
    };
    previewImg.src = URL.createObjectURL(fotosArchivos[indicePrincipal]);
    previewImg.classList.remove('hidden');
    if (placeholder) placeholder.classList.add('hidden');
}

function agregarFotos(nuevos) {
    const listaNueva = Array.from(nuevos || []);
    if (listaNueva.length === 0) return;
    const combinados = fotosArchivos.concat(listaNueva);
    if (combinados.length > 5) {
        alert('Máximo 5 imágenes por producto.');
        actualizarInputFotos();
        renderMiniaturas();
        actualizarAyudaFotos();
        return;
    }
    fotosArchivos = combinados;
    actualizarInputFotos();
    guardarIndicePrincipal();
    renderMiniaturas();
    refrescarPreviewPrincipal();
    actualizarAyudaFotos();
}

function previewFotos() {
    const input = document.getElementById('imagenesFotos');
    agregarFotos(input ? input.files : null);
}

function validarFotos() {
    const n = contarFotos();
    actualizarAyudaFotos();
    return n >= 2;
}

function soloNumerosDecimales(input, maxDecimales) {
    if (!input) return;
    input.addEventListener('input', function () {
        var limpio = input.value.replace(/[^\d.]/g, '');
        var idx = limpio.indexOf('.');
        if (idx !== -1) {
            var entero = limpio.slice(0, idx).replace(/\./g, '');
            var dec = limpio.slice(idx + 1).replace(/\./g, '');
            if (dec.length > maxDecimales) dec = dec.slice(0, maxDecimales);
            limpio = entero + (dec !== '' ? '.' + dec : '.');
        }
        if (limpio !== input.value) input.value = limpio;
    });
    input.addEventListener('keydown', function (e) {
        if (e.key.length === 1 && !/[0-9.]/.test(e.key)) {
            e.preventDefault();
        }
    });
}

function validarNombre() {
    const nombre = document.getElementById('prodNombre');
    const help = document.getElementById('prodNombreHelp');
    if (!nombre || !help) return true;
    const valor = nombre.value;

    help.classList.remove('text-error', 'text-primary');
    if (valor.trim() === '') {
        help.textContent = '';
        return true;
    }
    if (!/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/.test(valor)) {
        help.classList.add('text-error');
        help.textContent = 'Solo puedes usar letras (las tildes sí están bien, por ejemplo "Papáya").';
        return false;
    }
    if (valor.length === 20) {
        help.classList.add('text-primary');
        help.textContent = 'Llegaste al máximo permitido: 20 caracteres.';
    } else {
        help.classList.add('text-primary');
        help.textContent = 'Te quedan ' + (20 - valor.length) + ' caracteres de 20.';
    }
    return true;
}

function validarDescripcion() {
    const desc = document.getElementById('prodDescripcion');
    const help = document.getElementById('prodDescripcionHelp');
    if (!desc || !help) return true;
    const palabras = desc.value.trim().split(/\s+/).filter(Boolean).length;
    const MIN = 40;
    const MAX = 120;

    help.classList.remove('text-error', 'text-primary');
    if (desc.value.trim() === '') {
        help.textContent = 'La descripción necesita al menos ' + MIN + ' palabras (lo ideal son ' + MIN + '–100).';
        return false;
    }
    if (palabras < MIN) {
        help.classList.add('text-error');
        help.textContent = 'Llevas ' + palabras + ' palabras y el mínimo es ' + MIN + '. Cuenta qué es el producto, su origen y una característica importante.';
        return false;
    }
    if (palabras > MAX) {
        help.classList.add('text-error');
        help.textContent = 'Tienes ' + palabras + ' palabras y el máximo es ' + MAX + '. Recorta un poco para que sea fácil de leer.';
        return false;
    }
    if (palabras <= 59) {
        help.classList.add('text-primary');
        help.textContent = '¡Bien! Ya superaste el mínimo (' + palabras + '). Si puedes, apunta a ' + MIN + '–100 palabras para un mejor resultado.';
    } else {
        help.classList.add('text-primary');
        help.textContent = '¡Perfecto! Tu descripción tiene ' + palabras + ' palabras, dentro del rango ideal (' + MIN + '–100).';
    }
    return true;
}

function validarFormulario() {
    const okNombre = validarNombre();
    const okDescripcion = validarDescripcion();
    const okFotos = validarFotos();
    if (!okNombre) {
        document.getElementById('prodNombre').focus();
    } else if (!okDescripcion) {
        document.getElementById('prodDescripcion').focus();
    } else if (!okFotos) {
        alert('Agrega al menos 2 imágenes del producto antes de guardarlo.');
    }
    return okNombre && okDescripcion && okFotos;
}

document.addEventListener('DOMContentLoaded', function () {
    const ids = ['prodNombre', 'prodDescripcion', 'prodPrecio', 'prodDescuento', 'prodCategoria', 'prodProductor'];
    ids.forEach(function (id) {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        }
    });
    const nombre = document.getElementById('prodNombre');
    if (nombre) {
        nombre.addEventListener('input', validarNombre);
        nombre.addEventListener('blur', validarNombre);
    }
    const descripcion = document.getElementById('prodDescripcion');
    if (descripcion) {
        descripcion.addEventListener('input', validarDescripcion);
        descripcion.addEventListener('blur', validarDescripcion);
    }
    const unidad = document.getElementById('prodUnidad');
    if (unidad) unidad.addEventListener('change', updatePreview);
    const compromiso = document.getElementById('compromiso');
    if (compromiso) compromiso.addEventListener('change', updateStepper);

    soloNumerosDecimales(document.getElementById('prodPrecio'), 2);
    soloNumerosDecimales(document.getElementById('prodCantidad'), 2);
    soloNumerosDecimales(document.getElementById('prodDescuento'), 2);

    document.querySelectorAll('.fotos-drop-label').forEach(function (label) {
        label.addEventListener('dragover', function (e) {
            e.preventDefault();
            label.classList.add('drop-active');
        });
        label.addEventListener('dragleave', function () {
            label.classList.remove('drop-active');
        });
        label.addEventListener('drop', function (e) {
            e.preventDefault();
            label.classList.remove('drop-active');
            const files = e.dataTransfer && e.dataTransfer.files;
            if (!files || files.length === 0) return;
            agregarFotos(files);
        });
    });

    document.querySelectorAll('.fotos-carousel').forEach(function (carousel) {
        const box = carousel.querySelector('.fotos-preview-box');
        const prev = carousel.querySelector('.fotos-nav-prev');
        const next = carousel.querySelector('.fotos-nav-next');
        if (prev && box) {
            prev.addEventListener('click', function () {
                box.scrollBy({ left: -240, behavior: 'smooth' });
            });
        }
        if (next && box) {
            next.addEventListener('click', function () {
                box.scrollBy({ left: 240, behavior: 'smooth' });
            });
        }
    });
    window.addEventListener('resize', actualizarCarruseles);

    updatePreview();
    actualizarAyudaFotos();
});
</script>

<style>
    .stepper {
        --step-ring-soft: #e4f3ea;
        --step-ring-green: #11663c;
        --step-ring-glow: rgba(17, 102, 60, 0.15);
        display: flex;
        align-items: flex-start;
    }

    html.dark .stepper {
        --step-ring-soft: #1a4d38;
        --step-ring-green: #83db9f;
        --step-ring-glow: rgba(131, 219, 159, 0.18);
    }

    .stepper .step {
        display: flex;
        flex-direction: column;
        align-items: center;
        flex: 0 0 auto;
        opacity: 0;
        transform: translateY(6px);
        animation: dachiStepIn 0.5s ease forwards;
    }

    .stepper .step:nth-child(1) { animation-delay: 0.05s; }
    .stepper .step:nth-child(3) { animation-delay: 0.35s; }
    .stepper .step:nth-child(5) { animation-delay: 0.65s; }

    @keyframes dachiStepIn {
        to { opacity: 1; transform: translateY(0); }
    }

    .stepper .circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        font-weight: 600;
        position: relative;
        transition: box-shadow 0.3s ease;
    }

    .stepper .circle.done svg {
        width: 16px;
        height: 16px;
    }

    .stepper .circle.done svg path {
        stroke-dasharray: 20;
        stroke-dashoffset: 20;
        animation: dachiDrawCheck 0.4s ease forwards 0.5s;
    }

    @keyframes dachiDrawCheck {
        to { stroke-dashoffset: 0; }
    }

    .stepper .circle.active {
        width: 40px;
        height: 40px;
        font-size: 15px;
        animation: dachiPulse 2.2s ease-in-out infinite;
    }

    @keyframes dachiPulse {
        0%, 100% { box-shadow: 0 0 0 4px var(--step-ring-soft), 0 0 0 5px var(--step-ring-green); }
        50% { box-shadow: 0 0 0 4px var(--step-ring-soft), 0 0 0 5px var(--step-ring-green), 0 0 0 9px var(--step-ring-glow); }
    }

    .stepper .circle.upcoming {
        background: #fff;
        border: 1.5px solid #c1c8c4;
        color: #717976;
        font-size: 13px;
        font-weight: 500;
    }

    html.dark .stepper .circle.upcoming {
        background: #18211c;
        border-color: #34443b;
        color: #9fab9a;
    }

    .stepper .label {
        margin-top: 10px;
        text-align: center;
    }

    .stepper .label .title {
        font-size: 13px;
        font-weight: 600;
    }

    .stepper .label .status {
        font-size: 12px;
        margin-top: 2px;
    }

    .stepper .connector {
        flex: 1 1 auto;
        height: 2px;
        background: #c1c8c4;
        margin-top: 18px;
        position: relative;
        overflow: hidden;
        border-radius: 2px;
    }

    html.dark .stepper .connector {
        background: #34443b;
    }

    .stepper .connector .fill {
        position: absolute;
        top: 0;
        left: 0;
        height: 100%;
        width: 0%;
        transition: width 0.5s ease;
    }

    .fotos-drop-label.drop-active {
        border-color: #11663c !important;
        background: rgba(17, 102, 60, 0.06) !important;
    }

    html.dark .fotos-drop-label.drop-active {
        border-color: #83db9f !important;
        background: rgba(131, 219, 159, 0.08) !important;
    }

    .fotos-preview-box {
        scrollbar-width: none;
        -ms-overflow-style: none;
    }
    .fotos-preview-box::-webkit-scrollbar {
        display: none;
    }

    .fotos-carousel {
        padding: 2px 0;
    }

    .fotos-nav {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 10;
        width: 30px;
        height: 30px;
        border-radius: 9999px;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        border: 1px solid #c1c8c4;
        color: #11663c;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.12);
        cursor: pointer;
        transition: background 0.2s ease, color 0.2s ease;
        display: none;
    }
    .fotos-nav:hover {
        background: #11663c;
        color: #ffffff;
    }
    .fotos-nav .material-symbols-outlined {
        font-size: 20px;
    }

    html.dark .fotos-nav {
        background: #18211c;
        border-color: #34443b;
        color: #83db9f;
    }
    html.dark .fotos-nav:hover {
        background: #83db9f;
        color: #18211c;
    }

    .fotos-nav-prev { left: 2px; }
    .fotos-nav-next { right: 2px; }

    .fotos-miniatura-principal img {
        box-shadow: 0 0 0 2px #11663c;
    }
    html.dark .fotos-miniatura-principal img {
        box-shadow: 0 0 0 2px #83db9f;
    }

    .fotos-principal-active .material-symbols-outlined {
        font-variation-settings: 'FILL' 1, 'wght' 500, 'GRAD' 0, 'opsz' 20;
    }

    .fotos-quitar-btn .material-symbols-outlined {
        font-size: 16px;
        color: #57615b;
    }
    .fotos-quitar-btn:hover {
        background: #ffdad6 !important;
    }
    .fotos-quitar-btn:hover .material-symbols-outlined {
        color: #ba1a1a;
    }
    html.dark .fotos-quitar-btn {
        background: #28342d !important;
    }
    html.dark .fotos-quitar-btn .material-symbols-outlined {
        color: #aebbb3;
    }
    html.dark .fotos-quitar-btn:hover {
        background: rgba(147, 0, 10, 0.4) !important;
    }
    html.dark .fotos-quitar-btn:hover .material-symbols-outlined {
        color: #ffb4ab;
    }
</style>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>