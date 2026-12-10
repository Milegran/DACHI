<?php
require_once __DIR__ . "/../app/Security/Bootstrap.php";
SecurityBootstrap::sessionStart();

require_once __DIR__ . "/../conexion.php";
require_once __DIR__ . "/../app/Controllers/CarritoController.php";

if (!isset($_SESSION['usuario'])) {
    header('Location: ../index.php');
    exit;
}

$usuarioActual = $_SESSION['usuario'];
$rolActual = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
$esConsumidor = $rolActual === 'consumidor';
$idUsuarioActual = (int) ($usuarioActual['id'] ?? 0);
$controller = new CarritoController(new SistemaDachiFacade($conn));
$carritoSesion = is_array($_SESSION['carrito'] ?? null) ? $_SESSION['carrito'] : [];
$persistenciaCarritoDisponible = true;

$cargarCarritoPersistido = static function () use ($conn, $idUsuarioActual, &$persistenciaCarritoDisponible): array {
    if (!$persistenciaCarritoDisponible) return [];
    try {
        $stmt = $conn->prepare('SELECT productos FROM carrito_usuario WHERE id_usuario = ?');
        if (!$stmt) throw new RuntimeException($conn->error);
        $stmt->bind_param('i', $idUsuarioActual);
        $stmt->execute();
        $contenido = $stmt->get_result()->fetch_column();
        $stmt->close();
        $productos = is_string($contenido) ? json_decode($contenido, true) : [];
        return is_array($productos) ? $productos : [];
    } catch (Throwable $error) {
        $persistenciaCarritoDisponible = false;
        error_log('DACHI carrito: aplica la migración 032 para activar la persistencia. ' . $error->getMessage());
        return [];
    }
};

$guardarCarritoPersistido = static function (array $carrito) use ($conn, $idUsuarioActual, &$persistenciaCarritoDisponible): void {
    if (!$persistenciaCarritoDisponible) return;
    try {
        $productos = json_encode($carrito, JSON_UNESCAPED_UNICODE);
        $stmt = $conn->prepare(
            'INSERT INTO carrito_usuario (id_usuario, productos) VALUES (?, ?) '
            . 'ON DUPLICATE KEY UPDATE productos = VALUES(productos), actualizado_en = CURRENT_TIMESTAMP'
        );
        if (!$stmt) throw new RuntimeException($conn->error);
        $stmt->bind_param('is', $idUsuarioActual, $productos);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $error) {
        $persistenciaCarritoDisponible = false;
        error_log('DACHI carrito: aplica la migración 032 para activar la persistencia. ' . $error->getMessage());
    }
};

if ($esConsumidor) {
    $idUsuarioCarritoSesion = (int) ($_SESSION['carrito_usuario_id'] ?? 0);
    if ($idUsuarioCarritoSesion !== $idUsuarioActual) {
        if ($idUsuarioCarritoSesion === 0 && $carritoSesion !== []) {
            $guardarCarritoPersistido($carritoSesion);
        } else {
            $carritoSesion = $cargarCarritoPersistido();
        }
        $_SESSION['carrito_usuario_id'] = $idUsuarioActual;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    header('Content-Type: application/json');
    $resultado = $controller->handle($_POST, $usuarioActual, $carritoSesion, $esConsumidor);
    $respuesta = $resultado['response'];
    $_SESSION['carrito'] = $resultado['cart'];
    if ($esConsumidor) {
        $guardarCarritoPersistido($resultado['cart']);
    }

    echo json_encode($respuesta);
    $conn->close();
    exit;
}

$estadoInicial = $controller->initialState($carritoSesion);
$resumenInicial = $estadoInicial['summary'];
$_SESSION['carrito'] = $resumenInicial['carrito'];
if ($esConsumidor) {
    $guardarCarritoPersistido($resumenInicial['carrito']);
}
$metodosIniciales = $estadoInicial['paymentMethods'];
$conn->close();

$ajustes = isset($_COOKIE['dachi_ajustes']) ? json_decode($_COOKIE['dachi_ajustes'], true) : [];
$fontSize = $ajustes['fontSize'] ?? 'mediano';
$darkMode = !empty($ajustes['darkMode']);
$fontSizesPx = ['pequeno' => '14px', 'mediano' => '16px', 'grande' => '18px'];
$fontSizePx = $fontSizesPx[$fontSize] ?? $fontSizesPx['mediano'];
?>
<!DOCTYPE html>
<html class="light<?= $darkMode ? ' dark' : '' ?>" lang="es" style="font-size:<?= $fontSizePx ?>">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Carrito</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@400;500;600;700&family=Source+Serif+4:wght@600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet" />
    <link href="../css/dachi-brand.css" rel="stylesheet" />
    <link href="../css/dachi-shell.css" rel="stylesheet" />
    <link href="../css/dachi-validar.css?v=20261211a" rel="stylesheet" />
    <script src="../js/dachi-validar.js?v=20261211a"></script>
    <link href="../css/dachi-factura.css?v=3" rel="stylesheet" />
    <script src="../js/dachi-factura.js?v=3"></script>

    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: '#11663C', 'primary-container': '#0d4f2e', 'primary-fixed': '#b9efc7',
                        secondary: '#795900', 'secondary-container': '#ffc641', surface: '#f7faf5',
                        'surface-container-lowest': '#ffffff', 'surface-container-low': '#f1f4f0',
                        'surface-container': '#ecefea', 'surface-container-highest': '#e0e3df',
                        'on-surface': '#191c1a', 'on-surface-variant': '#414942', outline: '#717971',
                        'outline-variant': '#c1c9bf', error: '#ba1a1a', 'error-container': '#ffdad6'
                    },
                    fontFamily: { sans: ['Hanken Grotesk'], serif: ['Source Serif 4'] },
                    maxWidth: { content: '1280px' }
                }
            }
        };
    </script>
    <style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        body { letter-spacing: 0; }
        html.dark body { background: #10130f; color: #dfe5dc; }
        html.dark .dark-surface { background: #1c211b !important; }
        html.dark .dark-surface-low { background: #20261f !important; }
        html.dark .dark-border { border-color: #414941 !important; }
        html.dark .dark-text { color: #dfe5dc !important; }
        html.dark .dark-muted { color: #aeb7ad !important; }
        html.dark select { color-scheme: dark; }
    </style>
    <link href="../css/dachi-botanical.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet" />
    <link href="../css/dachi-topnav.css?v=20261209g" rel="stylesheet" />
    <link href="../css/dachi-carrito-drawer.css?v=20261209b" rel="stylesheet" />
    <?= Csrf::head('../') ?>
    <?php require_once __DIR__ . '/../app/Helpers/FotoPerfilHelper.php'; echo FotoPerfilHelper::head((int) ($usuarioActual['id'] ?? 0), '../'); ?>
</head>

<body class="dachi-app bg-surface text-on-surface min-h-screen flex flex-col font-sans">
    <?php $paginaActiva = 'carrito'; require __DIR__ . '/partials/navigation.php'; ?>

    <main class="w-full max-w-content mx-auto px-4 md:px-12 py-10 flex-1">
        <div class="mb-10">
            <h1 class="font-serif text-[32px] leading-10 font-bold text-primary dark:text-primary-fixed">Tu carrito</h1>
            <p class="mt-2 text-on-surface-variant dark-muted">Revisa cantidades y confirma el metodo de pago antes de crear el pedido.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-10 lg:gap-14 items-start">
            <section aria-labelledby="productosCarritoTitulo">
                <div class="flex items-center justify-between pb-4 border-b border-outline-variant/70 dark-border">
                    <h2 class="font-serif text-[24px] leading-8 font-semibold dark-text" id="productosCarritoTitulo">Productos</h2>
                    <button class="hidden text-sm font-semibold text-error hover:underline" id="vaciarBtn" onclick="vaciarCarrito()" type="button">Vaciar carrito</button>
                </div>
                <div id="listaCarrito"></div>
                <div class="hidden py-20 text-center" id="carritoVacio">
                    <span class="material-symbols-outlined text-5xl text-outline">shopping_cart</span>
                    <h3 class="font-serif text-2xl mt-4 dark-text">Tu carrito esta vacio</h3>
                    <p class="text-on-surface-variant dark-muted mt-2">Agrega productos disponibles desde el inicio.</p>
                    <a class="inline-flex items-center gap-2 mt-6 px-5 py-3 bg-primary text-white rounded-lg font-semibold" href="../panel.php#productos">
                        <span class="material-symbols-outlined text-xl">grid_view</span>
                        Explorar productos
                    </a>
                </div>
            </section>

            <aside class="border border-outline-variant/70 rounded-lg p-6 bg-surface-container-lowest dark-surface dark-border lg:sticky lg:top-24">
                <h2 class="font-serif text-[24px] leading-8 font-semibold dark-text">Resumen</h2>
                <div class="mt-6 space-y-3 text-on-surface-variant dark-muted">
                    <div class="flex justify-between gap-4"><span>Unidades</span><span class="font-semibold dark-text" id="resumenUnidades">0</span></div>
                    <div class="flex justify-between gap-4"><span>Envio</span><span class="font-semibold text-primary dark:text-primary-fixed">Por coordinar</span></div>
                </div>
                <div class="mt-6 pt-5 border-t border-outline-variant/70 dark-border flex justify-between items-end gap-4">
                    <span class="font-semibold">Total</span>
                    <span class="font-serif text-3xl font-bold text-primary dark:text-primary-fixed" id="resumenTotal">$0.00</span>
                </div>

                <label class="block mt-7 text-sm font-semibold dark-text" for="metodoPago">Metodo de pago</label>
                <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="metodoPago" onchange="actualizarFormaPago()">
                    <option value="">Selecciona una opcion</option>
                </select>

                <div class="hidden mt-6 pt-6 border-t border-outline-variant/70 dark-border" id="datosYappy">
                    <div class="flex items-center gap-3 mb-4">
                        <span class="material-symbols-outlined text-primary dark:text-primary-fixed">smartphone</span>
                        <div>
                            <h3 class="font-semibold dark-text">Pagar con Yappy</h3>
                            <p class="text-xs text-on-surface-variant dark-muted">Escribe el numero de Yappy desde el que pagaras. Puedes guardarlo en Configuracion &gt; Datos bancarios.</p>
                        </div>
                    </div>
                    <label class="block text-sm font-semibold dark-text" for="numeroYappy">Numero de Yappy</label>
                    <input autocomplete="tel" class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="numeroYappy" inputmode="numeric" maxlength="9" oninput="formatearYappy(this)" placeholder="6000-0000" type="tel" />
                </div>

                <div class="hidden mt-6 pt-6 border-t border-outline-variant/70 dark-border" id="datosTarjeta">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="material-symbols-outlined text-primary dark:text-primary-fixed">credit_card</span>
                        <div>
                            <h3 class="font-semibold dark-text">Datos de la tarjeta</h3>
                            <p class="text-xs text-on-surface-variant dark-muted">Pago de demostracion. No uses una tarjeta real.</p>
                        </div>
                    </div>

                    <label class="block text-sm font-semibold dark-text" for="titularTarjeta">Titular de la tarjeta</label>
                    <input autocomplete="off" class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary uppercase" id="titularTarjeta" maxlength="80" placeholder="NOMBRE EN LA TARJETA" type="text" />

                    <label class="block mt-4 text-sm font-semibold dark-text" for="numeroTarjeta">Numero de tarjeta</label>
                    <div class="relative mt-2">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant dark-muted">credit_card</span>
                        <input autocomplete="off" class="w-full pl-11 pr-4 rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="numeroTarjeta" inputmode="numeric" maxlength="23" oninput="formatearNumeroTarjeta(this)" placeholder="0000 0000 0000 0000" type="text" />
                    </div>

                    <div class="grid grid-cols-2 gap-4 mt-4">
                        <div>
                            <label class="block text-sm font-semibold dark-text" for="vencimientoTarjeta">Vencimiento</label>
                            <input autocomplete="off" class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="vencimientoTarjeta" inputmode="numeric" maxlength="5" oninput="formatearVencimiento(this)" placeholder="MM/AA" type="text" />
                        </div>
                        <div>
                            <label class="block text-sm font-semibold dark-text" for="cvvTarjeta">CVV</label>
                            <input autocomplete="off" class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="cvvTarjeta" inputmode="numeric" maxlength="4" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 4)" placeholder="123" type="password" />
                        </div>
                    </div>

                    <div class="flex gap-2 mt-4 text-xs text-on-surface-variant dark-muted">
                        <span class="material-symbols-outlined text-base">shield_lock</span>
                        <p>Los datos se validan para esta operacion y no se almacenan en DACHI.</p>
                    </div>
                </div>

                <div class="hidden mt-4 text-sm" id="avisoDistancia" style="border-radius:14px;padding:12px 14px;background:#fff4e0;color:#7a4a00;"></div>
                <p class="hidden mt-4 text-sm text-error" id="errorStock">Actualiza las cantidades: uno de los productos supera el stock disponible.</p>
                <p class="hidden mt-4 text-sm rounded-lg p-3" id="mensajeCompra"></p>

                <div class="hidden mt-6 pt-6 border-t border-outline-variant/70 dark-border" id="bloqueDireccion">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="material-symbols-outlined text-primary dark:text-primary-fixed">location_on</span>
                        <div>
                            <h3 class="font-semibold dark-text">Direccion de entrega</h3>
                            <p class="text-xs text-on-surface-variant dark-muted">Registra tu direccion para poder confirmar el pedido.</p>
                        </div>
                    </div>
                    <form id="formDireccionCarrito">
                        <label class="block text-sm font-semibold dark-text" for="dirProvincia">Provincia</label>
                        <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="dirProvincia" required>
                            <option value="">Elige la provincia</option>
                        </select>
                        <div class="grid grid-cols-2 gap-4 mt-3">
                            <div>
                                <label class="block text-sm font-semibold dark-text" for="dirDistrito">Distrito</label>
                                <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" disabled id="dirDistrito" required>
                                    <option value="">Elige el distrito</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold dark-text" for="dirCorregimiento">Corregimiento</label>
                                <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" disabled id="dirCorregimiento" required>
                                    <option value="">Elige el corregimiento</option>
                                </select>
                            </div>
                        </div>
                        <label class="block mt-3 text-sm font-semibold dark-text" for="dirDetalle">Calle, casa</label>
                        <textarea class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary resize-none" id="dirDetalle" maxlength="250" minlength="30" required rows="2"></textarea>
                        <label class="block mt-3 text-sm font-semibold dark-text" for="dirReferencia">Punto de referencia (opcional)</label>
                        <input class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="dirReferencia" maxlength="250" type="text" />
                        <div class="flex items-center justify-between gap-3 mt-3">
                            <span class="text-xs text-on-surface-variant dark-muted" id="dirCoordenadas">Sin geolocalizacion</span>
                            <button class="text-sm font-semibold text-primary dark:text-primary-fixed inline-flex items-center gap-1" type="button" onclick="geolocalizarCarrito()">
                                <span class="material-symbols-outlined text-base">my_location</span>
                                Usar mi ubicacion
                            </button>
                        </div>
                        <input type="hidden" id="dirLatitud" />
                        <input type="hidden" id="dirLongitud" />
                        <button class="w-full h-11 mt-4 bg-primary-container text-white rounded-lg font-bold inline-flex items-center justify-center gap-2" type="submit">
                            <span class="material-symbols-outlined text-xl">save</span>
                            Guardar direccion
                        </button>
                        <div class="hidden mt-4 rounded-lg border border-outline-variant p-4" id="reauthDireccion">
                            <label class="block text-sm font-semibold dark-text" for="dirContrasena">Por tu seguridad, confirma tu contraseña</label>
                            <input autocomplete="current-password" class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="dirContrasena" type="password" />
                            <button class="w-full h-11 mt-3 bg-primary text-white rounded-lg font-bold" id="verificarContrasenaDireccion" type="button">Verificar y guardar dirección</button>
                        </div>
                    </form>
                </div>

                <button class="w-full h-12 mt-6 bg-primary text-white rounded-lg font-bold inline-flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed" id="confirmarBtn" onclick="confirmarCompra()" type="button">
                    <span class="material-symbols-outlined">lock</span>
                    Confirmar pedido
                </button>
                <?php if (!$esConsumidor): ?>
                    <p class="mt-4 text-sm text-error">Solo una cuenta consumidora puede confirmar compras.</p>
                <?php endif; ?>
            </aside>
        </div>
    </main>

    <footer class="mt-auto border-t border-outline-variant/70 bg-surface-container-highest/50 dark-surface dark-border">
        <div class="max-w-content mx-auto px-4 md:px-12 py-5 text-sm text-on-surface-variant dark-muted">
            <span class="dachi-wordmark">DACHI</span>
            <span class="ml-2">© 2026. Cultivando confianza.</span>
        </div>
    </footer>

    <script>
        const ESTADO_INICIAL = <?= json_encode($resumenInicial, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const METODOS = <?= json_encode($metodosIniciales['metodos'] ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const ES_CONSUMIDOR = <?= $esConsumidor ? 'true' : 'false' ?>;
        let estadoCarrito = ESTADO_INICIAL;

        function escapar(texto) {
            return String(texto ?? '').replace(/[&<>'"]/g, caracter => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
            })[caracter]);
        }

        function dinero(valor) {
            return `$${Number(valor || 0).toFixed(2)}`;
        }

        async function enviar(accion, datos = {}) {
            const cuerpo = new URLSearchParams({ accion, ...datos });
            const respuesta = await fetch('carrito.php', { method: 'POST', body: cuerpo });
            return respuesta.json();
        }

        function cargarMetodos() {
            const select = document.getElementById('metodoPago');
            METODOS.forEach(metodo => {
                const opcion = document.createElement('option');
                opcion.value = metodo.id;
                opcion.textContent = metodo.nombre;
                select.appendChild(opcion);
            });
        }

        function obtenerMetodoSeleccionado() {
            const idMetodo = Number(document.getElementById('metodoPago').value);
            return METODOS.find(metodo => Number(metodo.id) === idMetodo) || null;
        }

        function actualizarFormaPago() {
            const metodo = obtenerMetodoSeleccionado();
            const requiereTarjeta = Boolean(metodo?.requiere_tarjeta);
            document.getElementById('datosTarjeta').classList.toggle('hidden', !requiereTarjeta);
            const requiereYappy = Boolean(metodo?.requiere_yappy);
            document.getElementById('datosYappy').classList.toggle('hidden', !requiereYappy);
            document.getElementById('numeroYappy').required = requiereYappy;
            if (requiereYappy && !document.getElementById('numeroYappy').value) cargarYappyGuardado();

            ['titularTarjeta', 'numeroTarjeta', 'vencimientoTarjeta', 'cvvTarjeta'].forEach(id => {
                document.getElementById(id).required = requiereTarjeta;
            });
        }

        function formatearYappy(input) {
            const d = input.value.replace(/\D/g, '').slice(0, 8);
            input.value = d.length > 4 ? `${d.slice(0, 4)}-${d.slice(4)}` : d;
        }

        async function cargarYappyGuardado() {
            try {
                const r = await fetch('api/consumidor_datos.php', { method: 'POST', body: new URLSearchParams({ accion: 'obtener' }) });
                const d = await r.json();
                const campo = document.getElementById('numeroYappy');
                if (d && d.yappy && !campo.value) { campo.value = d.yappy; formatearYappy(campo); }
            } catch (e) { /* sin numero guardado */ }
        }

        function formatearNumeroTarjeta(input) {
            const digitos = input.value.replace(/\D/g, '').slice(0, 19);
            input.value = digitos.replace(/(.{4})/g, '$1 ').trim();
        }

        function formatearVencimiento(input) {
            const digitos = input.value.replace(/\D/g, '').slice(0, 4);
            input.value = digitos.length > 2 ? `${digitos.slice(0, 2)}/${digitos.slice(2)}` : digitos;
        }

        function renderCarrito() {
            const lista = document.getElementById('listaCarrito');
            const vacio = document.getElementById('carritoVacio');
            const vaciar = document.getElementById('vaciarBtn');
            const items = estadoCarrito.items || [];

            const contadorNav = document.getElementById('contadorNav');
            if (contadorNav) {
                contadorNav.textContent = estadoCarrito.total_unidades || 0;
                contadorNav.classList.toggle('hidden', !estadoCarrito.total_unidades);
            }
            document.getElementById('resumenUnidades').textContent = estadoCarrito.total_unidades || 0;
            document.getElementById('resumenTotal').textContent = dinero(estadoCarrito.total);
            document.getElementById('errorStock').classList.toggle('hidden', estadoCarrito.puede_comprar || items.length === 0);
            const distancia = estadoCarrito.distancia || [];
            const cumpleDist = estadoCarrito.cumple_distancia !== false;
            const avisoDist = document.getElementById('avisoDistancia');
            avisoDist.innerHTML = distancia.filter(d => d.nivel !== null && (d.minimo > 0 || d.dias > 0)).map(d => {
                const llegada = d.dias > 0 ? ` Llega unos ${d.dias} dia${d.dias > 1 ? 's' : ''} despues de la recogida.` : '';
                return d.cumple
                    ? `<p>${escapar(d.productor)}: ${escapar(d.etiqueta)}.${llegada}</p>`
                    : `<p><b>${escapar(d.productor)}</b> esta en ${escapar(d.etiqueta)}: el minimo de compra es <b>B/.${Number(d.minimo).toFixed(2)}</b> (llevas B/.${Number(d.subtotal).toFixed(2)}).</p>`;
            }).join('');
            avisoDist.classList.toggle('hidden', avisoDist.innerHTML === '');
            document.getElementById('confirmarBtn').disabled = !ES_CONSUMIDOR || !estadoCarrito.puede_comprar || !cumpleDist;

            if (items.length === 0) {
                lista.innerHTML = '';
                vacio.classList.remove('hidden');
                vaciar.classList.add('hidden');
                return;
            }

            vacio.classList.add('hidden');
            vaciar.classList.remove('hidden');
            // Mismo diseno que el carrito lateral (css/dachi-carrito-drawer.css).
            lista.innerHTML = '<ul class="cart-drawer-list cart-page-list">' + items.map(item => {
                const descuento = Number(item.descuento) || 0;
                const max = Math.min(99, Number(item.stock) || 0);
                const imagen = item.imagen
                    ? `<img alt="" loading="lazy" src="../${escapar(item.imagen)}" />`
                    : `<span class="cart-item-initial">${escapar(item.nombre).charAt(0).toUpperCase()}</span>`;
                return `
                <li class="cart-item${item.stock_suficiente ? '' : ' is-warn'}">
                    <div class="cart-item-img">${imagen}</div>
                    <div class="cart-item-info">
                        <p class="cart-item-producer">${escapar(item.productor)}</p>
                        <h3 class="cart-item-name">${escapar(item.nombre)}</h3>
                        <p class="cart-item-price">${dinero(item.precio)} c/u${descuento > 0 ? ` <del>${dinero(item.precio_original)}</del> <span class="cart-item-deal">-${Math.round(descuento)}%</span>` : ''}</p>
                        ${item.stock_suficiente ? '' : '<p class="cart-item-stock">No hay suficiente cantidad disponible</p>'}
                        <div class="cart-item-actions">
                            <div class="cart-qty" role="group" aria-label="Cantidad de ${escapar(item.nombre)}">
                                <button aria-label="Quitar uno" onclick="cambiarCantidad(${Number(item.id)}, ${Number(item.cantidad) - 1})" type="button"><span class="material-symbols-outlined">${Number(item.cantidad) <= 1 ? 'delete' : 'remove'}</span></button>
                                <span>${Number(item.cantidad)}</span>
                                <button aria-label="Agregar uno" onclick="cambiarCantidad(${Number(item.id)}, ${Number(item.cantidad) + 1})" type="button"${Number(item.cantidad) >= max ? ' disabled' : ''}><span class="material-symbols-outlined">add</span></button>
                            </div>
                            <button class="cart-item-remove" onclick="eliminarProducto(${Number(item.id)})" type="button">Quitar</button>
                        </div>
                    </div>
                    <strong class="cart-item-subtotal">${dinero(item.subtotal)}</strong>
                </li>`;
            }).join('') + '</ul>';
        }

        async function recargarResumen() {
            estadoCarrito = await enviar('resumen');
            renderCarrito();
        }

        async function cambiarCantidad(idProducto, cantidad) {
            const respuesta = cantidad <= 0
                ? await enviar('eliminar', { id_producto: idProducto })
                : await enviar('actualizar', { id_producto: idProducto, cantidad });
            if (respuesta.status === 'success') {
                estadoCarrito = respuesta;
                renderCarrito();
            } else {
                mostrarMensaje(respuesta.message, true);
                await recargarResumen();
            }
        }

        async function eliminarProducto(idProducto) {
            const respuesta = await enviar('eliminar', { id_producto: idProducto });
            if (respuesta.status === 'success') {
                estadoCarrito = respuesta;
                renderCarrito();
            }
        }

        async function vaciarCarrito() {
            const respuesta = await enviar('vaciar');
            if (respuesta.status === 'success') {
                estadoCarrito = respuesta;
                renderCarrito();
            }
        }

        async function confirmarCompra() {
            const idMetodoPago = document.getElementById('metodoPago').value;
            if (!idMetodoPago) {
                mostrarMensaje('Selecciona un metodo de pago.', true);
                return;
            }

            const metodo = obtenerMetodoSeleccionado();
            const datosPago = { id_metodo_pago: idMetodoPago };
            if (metodo?.requiere_tarjeta) {
                datosPago.titular_tarjeta = document.getElementById('titularTarjeta').value.trim();
                datosPago.numero_tarjeta = document.getElementById('numeroTarjeta').value;
                datosPago.vencimiento_tarjeta = document.getElementById('vencimientoTarjeta').value;
                datosPago.cvv_tarjeta = document.getElementById('cvvTarjeta').value;

                if (!datosPago.titular_tarjeta || !datosPago.numero_tarjeta || !datosPago.vencimiento_tarjeta || !datosPago.cvv_tarjeta) {
                    mostrarMensaje('Completa todos los datos de la tarjeta.', true);
                    return;
                }
            }

            if (metodo?.requiere_yappy) {
                datosPago.yappy = document.getElementById('numeroYappy').value;
                if (!/^[67]\d{3}-?\d{4}$/.test(datosPago.yappy)) {
                    mostrarMensaje('Escribe tu numero de Yappy (8 digitos, empieza con 6 o 7).', true);
                    return;
                }
            }

            const boton = document.getElementById('confirmarBtn');
            boton.disabled = true;
            const respuesta = await enviar('confirmar', datosPago);

            if (respuesta.status === 'success') {
                estadoCarrito = { status: 'success', carrito: {}, items: [], total: 0, total_unidades: 0, puede_comprar: false };
                renderCarrito();
                const pedidos = (respuesta.pedido && respuesta.pedido.pedidos) || [];
                const numeros = pedidos.map(p => '#' + p.id_pedido).join(', ');
                const mensajePedido = pedidos.length > 1
                    ? `Pedidos ${numeros} registrados por ${dinero(respuesta.pedido.total)}.`
                    : `Pedido ${numeros || ('#' + (respuesta.pedido.id_pedido || 0))} registrado por ${dinero(respuesta.pedido.total)}.`;
                const hayDiferidos = pedidos.some(p => p.diferido);
                const mensajeFinal = hayDiferidos
                    ? mensajePedido + ' Algunos productos se entregarán en el próximo recojo logístico.'
                    : mensajePedido;
                mostrarMensaje(mensajeFinal, false);
                if (window.DachiFactura && pedidos.length) DachiFactura.abrirVarios(pedidos.map(p => p.id_pedido));
                return;
            }

            if (respuesta.direccion_requerida) {
                mostrarMensaje(respuesta.message, true);
                document.getElementById('bloqueDireccion').classList.remove('hidden');
                document.getElementById('confirmarBtn').disabled = true;
                return;
            }

            mostrarMensaje(respuesta.message, true);
            await recargarResumen();
        }

        function geolocalizarCarrito() {
            if (!navigator.geolocation) {
                mostrarMensaje('Tu navegador no permite geolocalizacion.', true);
                return;
            }
            navigator.geolocation.getCurrentPosition(pos => {
                document.getElementById('dirLatitud').value = pos.coords.latitude.toFixed(6);
                document.getElementById('dirLongitud').value = pos.coords.longitude.toFixed(6);
                document.getElementById('dirCoordenadas').textContent = document.getElementById('dirLatitud').value + ', ' + document.getElementById('dirLongitud').value;
            }, () => {
                mostrarMensaje('No se pudo obtener tu ubicacion. Puedes continuar sin coordenadas.', true);
            });
        }

        const ubicacionCarrito = {
            provincia: document.getElementById('dirProvincia'),
            distrito: document.getElementById('dirDistrito'),
            corregimiento: document.getElementById('dirCorregimiento')
        };

        async function cargarUbicacionesCarrito(params) {
            const respuesta = await fetch('api/ubicaciones.php', { method: 'POST', body: new URLSearchParams(params) });
            const data = await respuesta.json();
            if (!respuesta.ok || data.status !== 'success') throw new Error(data.message || 'No se pudieron cargar las ubicaciones.');
            return data.items || [];
        }

        function llenarSelectUbicacion(select, items, etiqueta) {
            select.replaceChildren(new Option(etiqueta, ''), ...items.map(nombre => new Option(nombre, nombre)));
            select.disabled = items.length === 0;
        }

        async function cargarDistritosCarrito() {
            llenarSelectUbicacion(ubicacionCarrito.distrito, [], 'Elige el distrito');
            llenarSelectUbicacion(ubicacionCarrito.corregimiento, [], 'Elige el corregimiento');
            if (!ubicacionCarrito.provincia.value) return;
            llenarSelectUbicacion(ubicacionCarrito.distrito, await cargarUbicacionesCarrito({ nivel: 'distritos', provincia: ubicacionCarrito.provincia.value }), 'Elige el distrito');
        }

        async function cargarCorregimientosCarrito() {
            llenarSelectUbicacion(ubicacionCarrito.corregimiento, [], 'Elige el corregimiento');
            if (!ubicacionCarrito.distrito.value) return;
            llenarSelectUbicacion(ubicacionCarrito.corregimiento, await cargarUbicacionesCarrito({ nivel: 'corregimientos', provincia: ubicacionCarrito.provincia.value, distrito: ubicacionCarrito.distrito.value }), 'Elige el corregimiento');
        }

        ubicacionCarrito.provincia.addEventListener('change', () => cargarDistritosCarrito().catch(error => mostrarMensaje(error.message, true)));
        ubicacionCarrito.distrito.addEventListener('change', () => cargarCorregimientosCarrito().catch(error => mostrarMensaje(error.message, true)));
        cargarUbicacionesCarrito({ nivel: 'provincias' }).then(items => {
            llenarSelectUbicacion(ubicacionCarrito.provincia, items, 'Elige la provincia');
        }).catch(error => mostrarMensaje(error.message, true));

        const detalleDireccion = document.getElementById('dirDetalle');
        DachiValidar.campo(ubicacionCarrito.provincia, { etiqueta: 'la provincia', vacio: 'Elige la provincia de la lista.' });
        DachiValidar.campo(ubicacionCarrito.distrito, { etiqueta: 'el distrito', vacio: 'Elige el distrito de la lista.' });
        DachiValidar.campo(ubicacionCarrito.corregimiento, { etiqueta: 'el corregimiento', vacio: 'Elige el corregimiento de la lista.' });
        DachiValidar.campo(detalleDireccion, {
            etiqueta: 'el detalle de la dirección',
            vacio: 'Escribe el detalle de la dirección (mínimo 30 caracteres).',
            minLen: 30,
            maxLen: 250
        });
        DachiValidar.formulario('formDireccionCarrito');
        detalleDireccion.addEventListener('input', () => {
            if (detalleDireccion.value.length > 0) DachiValidar.revisar(detalleDireccion);
        });

        function datosDireccionCarrito() {
            return new URLSearchParams({
                accion: 'guardar_direccion',
                provincia: document.getElementById('dirProvincia').value.trim(),
                distrito: document.getElementById('dirDistrito').value.trim(),
                corregimiento: document.getElementById('dirCorregimiento').value.trim(),
                detalle: document.getElementById('dirDetalle').value.trim(),
                referencia: document.getElementById('dirReferencia').value.trim(),
                latitud: document.getElementById('dirLatitud').value,
                longitud: document.getElementById('dirLongitud').value
            });
        }

        async function guardarDireccionCarrito() {
            const respuesta = await fetch('seguimiento.php', { method: 'POST', body: datosDireccionCarrito() });
            const data = await respuesta.json();
            if (data.reauth) {
                document.getElementById('reauthDireccion').classList.remove('hidden');
                document.getElementById('dirContrasena').focus();
                mostrarMensaje(data.message, true);
                return false;
            }
            if (data.status !== 'success') {
                mostrarMensaje(data.message || 'No se pudo guardar la dirección.', true);
                return false;
            }
            document.getElementById('reauthDireccion').classList.add('hidden');
            document.getElementById('dirContrasena').value = '';
            mostrarMensaje('Dirección guardada. Ya puedes confirmar tu pedido.', false);
            document.getElementById('bloqueDireccion').classList.add('hidden');
            document.getElementById('confirmarBtn').disabled = false;
            document.getElementById('confirmarBtn').scrollIntoView({ behavior: 'smooth', block: 'center' });
            return true;
        }

        document.getElementById('formDireccionCarrito')?.addEventListener('submit', async function(e) {
            e.preventDefault();
            const faltante = [
                ['provincia', 'la provincia'],
                ['distrito', 'el distrito'],
                ['corregimiento', 'el corregimiento']
            ].find(([campo]) => !ubicacionCarrito[campo].value);
            if (faltante) {
                DachiValidar.error(ubicacionCarrito[faltante[0]], 'Elige ' + faltante[1] + ' de la lista.');
                ubicacionCarrito[faltante[0]].focus();
                return;
            }
            try {
                await guardarDireccionCarrito();
            } catch (error) {
                mostrarMensaje('No se pudo guardar la dirección. Revisa tu conexión e intenta de nuevo.', true);
            }
        });

        document.getElementById('verificarContrasenaDireccion')?.addEventListener('click', async function() {
            const boton = this;
            const contrasena = document.getElementById('dirContrasena').value;
            if (!contrasena) {
                document.getElementById('dirContrasena').focus();
                return;
            }
            boton.disabled = true;
            try {
                const respuesta = await fetch('api/cuenta.php', {
                    method: 'POST',
                    body: new URLSearchParams({ accion: 'reauth', contrasena })
                });
                const data = await respuesta.json();
                if (data.status !== 'success') {
                    mostrarMensaje(data.message || 'No se pudo verificar la contraseña.', true);
                    return;
                }
                await guardarDireccionCarrito();
            } catch (error) {
                mostrarMensaje('No se pudo verificar la contraseña. Revisa tu conexión e intenta de nuevo.', true);
            } finally {
                boton.disabled = false;
            }
        });

        function mostrarMensaje(mensaje, esError) {
            const elemento = document.getElementById('mensajeCompra');
            elemento.textContent = mensaje;
            elemento.className = `mt-4 text-sm rounded-lg p-3 ${esError ? 'bg-error-container text-error' : 'bg-primary-fixed text-primary'}`;
        }

        cargarMetodos();
        renderCarrito();
    </script>
</body>

</html>
