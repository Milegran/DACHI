<?php
require_once __DIR__ . "/../app/Security/Bootstrap.php";
SecurityBootstrap::sessionStart();

require_once __DIR__ . "/../conexion.php";
require_once __DIR__ . "/../app/Controllers/SeguimientoController.php";

if (!isset($_SESSION['usuario'])) {
    header('Location: ../index.php');
    exit;
}

$usuarioActual = $_SESSION['usuario'];
$rolActual = strtolower(trim($usuarioActual['nom_rol'] ?? ''));
if ($rolActual !== 'consumidor') {
    header('Location: ../panel.php');
    exit;
}

$idUsuario = (int) ($usuarioActual['id'] ?? 0);
$controller = new SeguimientoController(new SistemaDachiFacade($conn));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    header('Content-Type: application/json');
    if ($_POST['accion'] === 'guardar_direccion') {
        $stmtGeo = $conn->prepare(
            'SELECT 1 FROM corregimiento c JOIN provincia p ON p.codigo_provincia = c.codigo_provincia JOIN distrito d ON d.codigo_provincia = c.codigo_provincia AND d.codigo_distrito = c.codigo_distrito WHERE p.nombre_provincia = ? AND d.nombre_distrito = ? AND c.nombre_corregimiento = ? LIMIT 1'
        );
        $gp = trim((string) ($_POST['provincia'] ?? ''));
        $gd = trim((string) ($_POST['distrito'] ?? ''));
        $gc = trim((string) ($_POST['corregimiento'] ?? ''));
        $stmtGeo->bind_param('sss', $gp, $gd, $gc);
        $stmtGeo->execute();
        $geoOk = $stmtGeo->get_result()->num_rows > 0;
        $stmtGeo->close();
        if (!$geoOk) {
            echo json_encode(['status' => 'error', 'message' => 'Elige la provincia, el distrito y el corregimiento de las listas.']);
            $conn->close();
            exit;
        }
    }
    $respuesta = $controller->handle($_POST, $idUsuario);

    echo json_encode($respuesta);
    $conn->close();
    exit;
}

$estadoInicial = $controller->initialState($idUsuario);
$pedidosIniciales = $estadoInicial['orders'];
$direccionInicial = $estadoInicial['address'];
$conn->close();

$ajustes = isset($_COOKIE['dachi_ajustes']) ? json_decode($_COOKIE['dachi_ajustes'], true) : [];
$fontSize = $ajustes['fontSize'] ?? 'mediano';
$darkMode = !empty($ajustes['darkMode']);
$fontSizesPx = ['pequeno' => '14px', 'mediano' => '16px', 'grande' => '18px'];
$fontSizePx = $fontSizesPx[$fontSize] ?? $fontSizesPx['mediano'];

function valorDireccion(?array $direccion, string $campo): string
{
    return htmlspecialchars($direccion[$campo] ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html class="light<?= $darkMode ? ' dark' : '' ?>" lang="es" style="font-size:<?= $fontSizePx ?>">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Seguimiento de pedidos</title>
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
                        'surface-container-highest': '#e0e3df', 'on-surface': '#191c1a',
                        'on-surface-variant': '#414942', outline: '#717971', 'outline-variant': '#c1c9bf',
                        error: '#ba1a1a', 'error-container': '#ffdad6'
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
    </style>
    <link href="../css/dachi-botanical.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet" />
    <link href="../css/dachi-topnav.css?v=20261209g" rel="stylesheet" />
    <?= Csrf::head('../') ?>
    <?php require_once __DIR__ . '/../app/Helpers/FotoPerfilHelper.php'; echo FotoPerfilHelper::head((int) ($usuarioActual['id'] ?? 0), '../'); ?>
</head>

<body class="dachi-app bg-surface text-on-surface min-h-screen flex flex-col font-sans">
    <?php $paginaActiva = 'seguimiento'; require __DIR__ . '/partials/navigation.php'; ?>

    <main class="w-full max-w-content mx-auto px-4 md:px-12 py-10 flex-1">
        <div class="mb-10">
            <h1 class="font-serif text-[32px] leading-10 font-bold text-primary dark:text-primary-fixed">Seguimiento de pedidos</h1>
            <p class="mt-2 text-on-surface-variant dark-muted">Consulta el avance de tus compras y su historial de entrega.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1fr)_360px] gap-10 lg:gap-14 items-start">
            <section>
                <div class="flex items-center justify-between pb-4 border-b border-outline-variant/70 dark-border">
                    <h2 class="font-serif text-[24px] leading-8 font-semibold text-primary dark:text-primary-fixed">Mis pedidos</h2>
                    <span class="text-sm font-semibold text-on-surface-variant dark-muted" id="cantidadPedidos"></span>
                </div>
                <div class="space-y-6 mt-6" id="listaPedidos"></div>
                <div class="hidden py-20 text-center" id="sinPedidos">
                    <span class="material-symbols-outlined text-5xl text-outline">package_2</span>
                    <h3 class="font-serif text-2xl mt-4 dark-text">Aun no tienes pedidos</h3>
                    <p class="text-on-surface-variant dark-muted mt-2">Tus compras apareceran aqui despues de confirmarlas.</p>
                    <a class="inline-flex items-center gap-2 mt-6 px-5 py-3 bg-primary text-white rounded-lg font-semibold" href="../panel.php#productos">
                        <span class="material-symbols-outlined text-xl">grid_view</span>
                        Explorar productos
                    </a>
                </div>
                <?php $ayudaRol = 'consumidor'; $ayudaApi = 'api/mensajes.php'; $ayudaMensajes = 'mensajes.php?ver=soporte'; require __DIR__ . '/../views/shared/ayuda_pedidos.php'; ?>
            </section>

            <aside class="border border-outline-variant/70 rounded-lg p-6 bg-surface-container-lowest dark-surface dark-border lg:sticky lg:top-24">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary dark:text-primary-fixed">location_on</span>
                    <h2 class="font-serif text-[24px] leading-8 font-semibold dark-text">Direccion de entrega</h2>
                </div>
                <form class="mt-6 space-y-4" id="direccionForm" onsubmit="guardarDireccion(event)">
                    <div>
                        <label class="block text-sm font-semibold dark-text" for="provincia">Provincia</label>
                        <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="provincia" required data-valor="<?= valorDireccion($direccionInicial, 'provincia') ?>"><option value="">Elige la provincia</option></select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold dark-text" for="distrito">Distrito</label>
                        <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="distrito" required data-valor="<?= valorDireccion($direccionInicial, 'distrito') ?>"><option value="">Elige el distrito</option></select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold dark-text" for="corregimiento">Corregimiento</label>
                        <select class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="corregimiento" required data-valor="<?= valorDireccion($direccionInicial, 'corregimiento') ?>"><option value="">Elige el corregimiento</option></select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold dark-text" for="detalle">Calle, casa</label>
                        <textarea class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary resize-none" id="detalle" maxlength="250" minlength="30" required rows="2"><?= valorDireccion($direccionInicial, 'detalle') ?></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold dark-text" for="referencia">Punto de referencia (opcional)</label>
                        <input class="mt-2 w-full rounded-lg border-outline-variant bg-surface-container-lowest dark-surface dark-border focus:border-primary focus:ring-primary" id="referencia" maxlength="250" type="text" value="<?= valorDireccion($direccionInicial, 'referencia') ?>" />
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs text-on-surface-variant dark-muted" id="coordenadasDireccion"><?= !empty($direccionInicial['latitud']) ? (($direccionInicial['latitud']) . ', ' . valorDireccion($direccionInicial, 'longitud')) : 'Sin geolocalizacion' ?></span>
                        <button class="text-sm font-semibold text-primary dark:text-primary-fixed inline-flex items-center gap-1" id="btnGeolocalizar" type="button">
                            <span class="material-symbols-outlined text-base">my_location</span>
                            Usar mi ubicacion
                        </button>
                    </div>
                    <input type="hidden" id="latitud" value="<?= valorDireccion($direccionInicial, 'latitud') ?>" />
                    <input type="hidden" id="longitud" value="<?= valorDireccion($direccionInicial, 'longitud') ?>" />
                    <p class="hidden text-sm rounded-lg p-3" id="mensajeDireccion"></p>
                    <button class="w-full h-11 bg-primary text-white rounded-lg font-bold inline-flex items-center justify-center gap-2" type="submit">
                        <span class="material-symbols-outlined text-xl">save</span>
                        Guardar direccion
                    </button>
                </form>
            </aside>
        </div>
    </main>

    <div class="fixed inset-0 z-[300] hidden items-center justify-center bg-black/50 p-4" id="calificarModal" role="dialog" aria-modal="true" aria-labelledby="calificarTitulo">
        <form class="w-full max-w-md rounded-2xl bg-white dark-surface p-6 shadow-xl" id="calificarForm" onsubmit="enviarCalificacion(event)" novalidate>
            <div class="flex items-start justify-between gap-3">
                <h2 class="font-serif text-xl font-semibold dark-text" id="calificarTitulo">Calificar</h2>
                <button type="button" class="rounded-full p-2 hover:bg-black/5" aria-label="Cerrar" onclick="cerrarCalificar()"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
            </div>
            <fieldset class="mt-4">
                <legend class="text-sm font-bold dark-text">¿Cuántas estrellas le das?</legend>
                <div class="mt-2 flex gap-2" id="calificarEstrellas">
                    <?php foreach ([1 => 'Muy malo', 2 => 'Malo', 3 => 'Regular', 4 => 'Bueno', 5 => 'Excelente'] as $n => $txt): ?>
                        <label class="cursor-pointer text-center">
                            <input class="peer sr-only" type="radio" name="estrellas" value="<?= $n ?>" aria-label="<?= $n ?> estrellas, <?= $txt ?>" />
                            <span class="block rounded-xl border-2 border-outline-variant px-3 py-2 text-2xl text-outline peer-checked:border-primary peer-checked:bg-primary/10 peer-checked:text-primary peer-focus-visible:ring-4 peer-focus-visible:ring-primary/30"><?= $n ?>★</span>
                            <span class="mt-1 block text-[11px] text-on-surface-variant"><?= $txt ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="dv-msg hidden" id="calificarErrorEstrellas" role="alert"><span class="material-symbols-outlined" aria-hidden="true">error</span><span>Falta elegir las estrellas: toca un número del 1 al 5.</span></p>
            </fieldset>
            <label class="mt-4 block text-sm font-bold dark-text" for="calificarComentario">Cuéntanos más <span class="font-normal text-on-surface-variant">(opcional)</span></label>
            <textarea class="mt-1 w-full rounded-xl border border-outline-variant px-3 py-2" id="calificarComentario" rows="3" maxlength="250" placeholder="¿Qué te pareció?"></textarea>
            <button class="mt-5 w-full rounded-xl bg-primary px-4 py-3 font-bold text-white" id="calificarEnviar" type="submit">Enviar calificación</button>
        </form>
    </div>
    <div class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4" id="ayudaModal" role="dialog" aria-modal="true" aria-labelledby="ayudaTitulo">
        <form class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl dark-surface" id="ayudaForm" novalidate>
            <div class="flex items-start justify-between gap-3">
                <h2 class="font-serif text-xl font-semibold dark-text" id="ayudaTitulo">Escribir sobre el pedido</h2>
                <button type="button" class="text-2xl leading-none" id="ayudaCerrar" aria-label="Cerrar">&times;</button>
            </div>
            <p class="mt-1 text-sm text-on-surface-variant dark-muted">Tu mensaje le llega al productor y también al equipo de DACHI, que puede ayudarte si hace falta. Verás las respuestas en <a class="font-bold text-primary underline" href="mensajes.php?ver=pedidos">Mensajes</a>.</p>
            <label class="mt-4 block text-sm font-bold dark-text" for="ayudaMotivo">¿Sobre qué es?</label>
            <select class="mt-1 w-full rounded-xl border border-outline-variant px-3 py-2" id="ayudaMotivo">
                <option>Duda sobre mi pedido</option><option>Retraso en la entrega</option><option>Producto en mal estado o distinto</option><option>Cambio de dirección o de fecha</option><option>Otro tema</option>
            </select>
            <label class="mt-4 block text-sm font-bold dark-text" for="ayudaCuerpo">Tu mensaje</label>
            <textarea class="mt-1 w-full rounded-xl border border-outline-variant px-3 py-2" id="ayudaCuerpo" rows="4" maxlength="1000" placeholder="Cuéntanos qué pasó"></textarea>
            <p class="mt-2 hidden text-sm font-bold text-primary" id="ayudaOk" role="status"></p>
            <button class="mt-5 w-full rounded-xl bg-primary px-4 py-3 font-bold text-white" id="ayudaEnviar" type="submit">Enviar mensaje</button>
        </form>
    </div>
    <script>
    (function () {
        var modal = document.getElementById('ayudaModal'), form = document.getElementById('ayudaForm'), cuerpo = document.getElementById('ayudaCuerpo'), ok = document.getElementById('ayudaOk'), idPedido = 0;
        DachiValidar.campo(cuerpo, { etiqueta: 'tu mensaje', vacio: 'Escribe tu mensaje (mínimo 3 letras).', minLen: 3, maxLen: 1000 });
        window.abrirAyudaPedido = function (id) {
            idPedido = id; cuerpo.value = ''; ok.classList.add('hidden');
            document.getElementById('ayudaTitulo').textContent = 'Escribir sobre el pedido #' + id;
            modal.classList.remove('hidden'); modal.classList.add('flex'); cuerpo.focus();
        };
        function cerrar() { modal.classList.add('hidden'); modal.classList.remove('flex'); }
        document.getElementById('ayudaCerrar').addEventListener('click', cerrar);
        modal.addEventListener('click', function (e) { if (e.target === modal) cerrar(); });
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!DachiValidar.revisarTodo(form)) return;
            fetch('api/mensajes.php', { method: 'POST', body: new URLSearchParams({ accion: 'contactar_pedido', id_pedido: idPedido, motivo: document.getElementById('ayudaMotivo').value, cuerpo: cuerpo.value.trim() }) })
                .then(function (r) { return r.json().catch(function () { return null; }); })
                .then(function (d) {
                    if (d && d.status === 'success') { ok.textContent = d.message; ok.classList.remove('hidden'); cuerpo.value = ''; setTimeout(cerrar, 2200); }
                    else { DachiValidar.error(cuerpo, (d && d.message) || 'No pudimos enviar. Intenta de nuevo.'); }
                });
        });
    })();
    </script>
    <script>DachiValidar.campo('calificarComentario', { etiqueta: 'el comentario', requerido: false, maxLen: 250 });</script>

    <footer class="mt-auto border-t border-outline-variant/70 bg-surface-container-highest/50 dark-surface dark-border">
        <div class="max-w-content mx-auto px-4 md:px-12 py-5 text-sm text-on-surface-variant dark-muted">
            <span class="dachi-wordmark">DACHI</span>
            <span class="ml-2">© 2026. Cultivando confianza.</span>
        </div>
    </footer>

    <script>
        const RESPUESTA_INICIAL = <?= json_encode($pedidosIniciales, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        let pedidos = RESPUESTA_INICIAL.pedidos || [];

        function escapar(texto) {
            return String(texto ?? '').replace(/[&<>'"]/g, caracter => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
            })[caracter]);
        }

        function dinero(valor) {
            return `$${Number(valor || 0).toFixed(2)}`;
        }

        function fechaLegible(fecha) {
            if (!fecha) return '';
            return new Intl.DateTimeFormat('es-PA', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'UTC' }).format(new Date(`${fecha}T00:00:00Z`));
        }

        function estrellasTxt(n) {
            return '★'.repeat(n) + '☆'.repeat(5 - n);
        }

        // CU-18 / CU-19: calificar producto y productor cuando el pedido ya se entregó
        function renderOpiniones(pedido, item) {
            const boton = (tipo, calif, texto) => calif
                ? `<span class="inline-flex items-center gap-1 text-xs font-semibold text-primary dark:text-primary-fixed" aria-label="${texto}: ${calif} de 5 estrellas">${texto}: <span aria-hidden="true">${estrellasTxt(calif)}</span></span>`
                : `<button type="button" class="inline-flex items-center gap-1 rounded-full border border-primary/40 px-3 py-1 text-xs font-bold text-primary dark:text-primary-fixed hover:bg-primary/10" onclick="abrirCalificar(${pedido.id}, ${item.id_producto}, '${tipo}', '${escapar(item.nombre).replace(/'/g, '&#39;')}')"><span class="material-symbols-outlined text-[16px]" aria-hidden="true">star</span>${texto}</button>`;
            return `<div class="mt-2 flex flex-wrap items-center gap-2">${boton('producto', item.calif_producto, 'Calificar producto')}${boton('productor', item.calif_productor, 'Calificar al productor')}</div>`;
        }

        let calificando = null;
        function abrirCalificar(idPedido, idProducto, tipo, nombre) {
            calificando = { idPedido, idProducto, tipo };
            document.getElementById('calificarTitulo').textContent = tipo === 'producto' ? 'Calificar: ' + nombre : 'Calificar al productor de ' + nombre;
            document.getElementById('calificarEstrellas').querySelectorAll('input').forEach(i => { i.checked = false; });
            document.getElementById('calificarComentario').value = '';
            DachiValidar.limpiar(document.getElementById('calificarModal'));
            const err = document.getElementById('calificarErrorEstrellas'); err.classList.add('hidden');
            const m = document.getElementById('calificarModal'); m.classList.remove('hidden'); m.classList.add('flex');
            document.querySelector('#calificarEstrellas input')?.focus();
        }
        function cerrarCalificar() {
            const m = document.getElementById('calificarModal'); m.classList.add('hidden'); m.classList.remove('flex');
        }
        async function enviarCalificacion(e) {
            e.preventDefault();
            const sel = document.querySelector('#calificarEstrellas input:checked');
            const err = document.getElementById('calificarErrorEstrellas');
            const okTexto = DachiValidar.revisarTodo(document.getElementById('calificarForm'));
            if (!sel) { err.classList.remove('hidden'); document.querySelector('#calificarEstrellas input').focus(); } else { err.classList.add('hidden'); }
            if (!sel || !okTexto) return;
            const boton = document.getElementById('calificarEnviar'); boton.disabled = true;
            try {
                const r = await fetch('api/calificaciones.php', { method: 'POST', body: new URLSearchParams({
                    accion: 'calificar', id_pedido: calificando.idPedido, id_producto: calificando.idProducto, tipo: calificando.tipo,
                    estrellas: sel.value, comentario: document.getElementById('calificarComentario').value.trim() }) });
                const data = await r.json().catch(() => null);
                if (data && data.status === 'success') {
                    const p = pedidos.find(x => x.id === calificando.idPedido);
                    const it = p && p.items.find(x => x.id_producto === calificando.idProducto);
                    if (it) { it[calificando.tipo === 'producto' ? 'calif_producto' : 'calif_productor'] = Number(sel.value); }
                    renderPedidos(); cerrarCalificar();
                } else {
                    DachiValidar.error(document.getElementById('calificarComentario'), (data && data.message) || 'No pudimos guardar tu calificación. Intenta de nuevo.');
                }
            } finally { boton.disabled = false; }
        }

        function renderEtapas(estado) {
            const etapas = [
                { etiqueta: 'Pedido recibido', icono: 'receipt_long' },
                { etiqueta: 'En camino', icono: 'local_shipping' },
                { etiqueta: 'Entregado', icono: 'task_alt' }
            ];

            return `<div class="grid grid-cols-3 gap-2 mt-6">${etapas.map((etapa, indice) => {
                const activa = indice <= estado;
                return `<div class="relative text-center">
                    ${indice < 2 ? `<span class="absolute h-0.5 top-5 left-1/2 w-full ${indice < estado ? 'bg-primary' : 'bg-outline-variant'}"></span>` : ''}
                    <span class="relative z-10 mx-auto w-10 h-10 rounded-full inline-flex items-center justify-center ${activa ? 'bg-primary text-white' : 'bg-surface-container-highest text-outline'}">
                        <span class="material-symbols-outlined text-xl">${etapa.icono}</span>
                    </span>
                    <p class="mt-2 text-xs font-semibold ${activa ? 'text-primary dark:text-primary-fixed' : 'text-on-surface-variant dark-muted'}">${etapa.etiqueta}</p>
                </div>`;
            }).join('')}</div>`;
        }

        function renderPedidos() {
            const lista = document.getElementById('listaPedidos');
            const vacio = document.getElementById('sinPedidos');
            document.getElementById('cantidadPedidos').textContent = `${pedidos.length} ${pedidos.length === 1 ? 'pedido' : 'pedidos'}`;

            if (pedidos.length === 0) {
                lista.innerHTML = '';
                vacio.classList.remove('hidden');
                return;
            }

            vacio.classList.add('hidden');
            lista.innerHTML = pedidos.map(pedido => `
                <article class="border border-outline-variant/70 rounded-lg bg-surface-container-lowest dark-surface dark-border overflow-hidden">
                    <header class="px-5 sm:px-6 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-outline-variant/50 dark-border">
                        <div>
                            <p class="text-xs uppercase font-bold text-on-surface-variant dark-muted">Pedido #${pedido.id}</p>
                            <h3 class="font-serif text-xl font-semibold dark-text mt-1">${fechaLegible(pedido.fecha)}</h3>
                        </div>
                        <div class="sm:text-right">
                            <span class="inline-flex px-3 py-1 rounded-full text-xs font-bold uppercase ${pedido.estado === 2 ? 'bg-primary-fixed text-primary' : pedido.estado === 1 ? 'bg-secondary-container text-secondary' : 'bg-surface-container-highest text-on-surface-variant'}">${escapar(pedido.estado_label)}</span>
                            <p class="font-serif text-2xl font-bold text-primary dark:text-primary-fixed mt-2">${dinero(pedido.total)}</p>
                        </div>
                    </header>
                    <div class="p-5 sm:p-6">
                        ${renderEtapas(pedido.estado)}
                        <div class="mt-7 pt-5 border-t border-outline-variant/50 dark-border space-y-3">
                            ${pedido.items.map(item => `<div class="text-sm"><div class="flex items-start justify-between gap-4"><span class="dark-text"><strong>${item.cantidad}x</strong> ${escapar(item.nombre)}</span><span class="font-semibold dark-text">${dinero(item.subtotal)}</span></div>${pedido.entregado ? renderOpiniones(pedido, item) : ''}</div>`).join('')}
                        </div>
                        <button type="button" class="mt-5 inline-flex items-center gap-2 rounded-full border border-primary/40 px-4 py-2 text-sm font-bold text-primary dark:text-primary-fixed hover:bg-primary/10" onclick="DachiFactura.abrir(${pedido.id})"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">receipt_long</span>Ver factura</button>
                        <button type="button" class="mt-5 ml-2 inline-flex items-center gap-2 rounded-full border border-primary/40 px-4 py-2 text-sm font-bold text-primary dark:text-primary-fixed hover:bg-primary/10" onclick="abrirAyudaPedido(${pedido.id})"><span class="material-symbols-outlined text-[18px]" aria-hidden="true">forum</span>Escribir al productor</button>
                        <div class="order-delivery-meta mt-5 pt-5 border-t grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-on-surface-variant dark-muted">
                            <p><strong class="dark-text">Pago:</strong> ${escapar(pedido.metodo_pago)}</p>
                            <p><strong class="dark-text">Repartidor:</strong> ${pedido.repartidor ? escapar(pedido.repartidor) : 'Por asignar'}</p>
                            <p><strong class="dark-text">Origen:</strong> ${escapar(pedido.origen || 'Productor local')}</p>
                            <p><strong class="dark-text">Entrega estimada:</strong> ${escapar(pedido.tiempo_estimado || 'Por calcular')}</p>
                        </div>
                    </div>
                </article>
            `).join('');
        }

        // Provincia → distrito → corregimiento, leídos de la base de datos
        const geoSel = {
            provincia: document.getElementById('provincia'),
            distrito: document.getElementById('distrito'),
            corregimiento: document.getElementById('corregimiento')
        };
        const geoTextos = { distrito: 'Elige el distrito', corregimiento: 'Elige el corregimiento' };

        const detalleDireccion = document.getElementById('detalle');
        DachiValidar.campo(geoSel.provincia, { etiqueta: 'la provincia', vacio: 'Elige la provincia de la lista.' });
        DachiValidar.campo(geoSel.distrito, { etiqueta: 'el distrito', vacio: 'Elige el distrito de la lista.' });
        DachiValidar.campo(geoSel.corregimiento, { etiqueta: 'el corregimiento', vacio: 'Elige el corregimiento de la lista.' });
        DachiValidar.campo(detalleDireccion, {
            etiqueta: 'el detalle de la dirección',
            vacio: 'Escribe el detalle de la dirección (mínimo 30 caracteres).',
            minLen: 30,
            maxLen: 250
        });
        DachiValidar.formulario('direccionForm');
        detalleDireccion.addEventListener('input', () => {
            if (detalleDireccion.value.length > 0) DachiValidar.revisar(detalleDireccion);
        });

        async function geoCargar(params) {
            const r = await fetch('api/ubicaciones.php', { method: 'POST', body: new URLSearchParams(params) });
            const d = await r.json().catch(() => ({}));
            return d.items || [];
        }
        function geoLlenar(sel, items, texto, valor) {
            sel.innerHTML = '<option value="">' + texto + '</option>' + items.map(n => `<option value="${escapar(n)}">${escapar(n)}</option>`).join('');
            sel.disabled = items.length === 0;
            if (valor) {
                const m = items.find(n => n.toLowerCase() === String(valor).toLowerCase());
                if (m) sel.value = m;
            }
        }
        async function geoDistritos(valor) {
            geoLlenar(geoSel.corregimiento, [], geoTextos.corregimiento);
            if (!geoSel.provincia.value) { geoLlenar(geoSel.distrito, [], geoTextos.distrito); return; }
            geoLlenar(geoSel.distrito, await geoCargar({ nivel: 'distritos', provincia: geoSel.provincia.value }), geoTextos.distrito, valor);
        }
        async function geoCorregimientos(valor) {
            if (!geoSel.distrito.value) { geoLlenar(geoSel.corregimiento, [], geoTextos.corregimiento); return; }
            geoLlenar(geoSel.corregimiento, await geoCargar({ nivel: 'corregimientos', provincia: geoSel.provincia.value, distrito: geoSel.distrito.value }), geoTextos.corregimiento, valor);
        }
        geoSel.provincia.addEventListener('change', () => geoDistritos());
        geoSel.distrito.addEventListener('change', () => geoCorregimientos());
        (async () => {
            const guardado = { p: geoSel.provincia.dataset.valor, d: geoSel.distrito.dataset.valor, c: geoSel.corregimiento.dataset.valor };
            geoLlenar(geoSel.provincia, await geoCargar({ nivel: 'provincias' }), 'Elige la provincia', guardado.p);
            geoLlenar(geoSel.distrito, [], geoTextos.distrito);
            geoLlenar(geoSel.corregimiento, [], geoTextos.corregimiento);
            if (geoSel.provincia.value) {
                await geoDistritos(guardado.d);
                if (geoSel.distrito.value) await geoCorregimientos(guardado.c);
            }
        })();

        async function guardarDireccion(evento) {
            evento.preventDefault();
            const faltante = [['provincia', 'la provincia'], ['distrito', 'el distrito'], ['corregimiento', 'el corregimiento']].find(([id]) => !geoSel[id].value);
            if (faltante) {
                const m = document.getElementById('mensajeDireccion');
                m.textContent = 'Falta elegir ' + faltante[1] + ' en la lista.';
                m.className = 'text-sm rounded-lg p-3 bg-error-container text-on-error-container';
                geoSel[faltante[0]].focus();
                return;
            }
            const cuerpo = new URLSearchParams({
                accion: 'guardar_direccion',
                provincia: document.getElementById('provincia').value.trim(),
                distrito: document.getElementById('distrito').value.trim(),
                corregimiento: document.getElementById('corregimiento').value.trim(),
                detalle: document.getElementById('detalle').value.trim(),
                referencia: document.getElementById('referencia').value.trim(),
                latitud: document.getElementById('latitud').value,
                longitud: document.getElementById('longitud').value
            });
            const respuesta = await fetch('seguimiento.php', { method: 'POST', body: cuerpo });
            const data = await respuesta.json();
            const mensaje = document.getElementById('mensajeDireccion');
            mensaje.textContent = data.message;
            mensaje.className = `text-sm rounded-lg p-3 ${data.status === 'success' ? 'bg-primary-fixed text-primary' : 'bg-error-container text-error'}`;
            if (data.status === 'success') {
                const listaRespuesta = await fetch('seguimiento.php', {
                    method: 'POST',
                    body: new URLSearchParams({ accion: 'listar' })
                });
                const listaData = await listaRespuesta.json();
                if (listaData.status === 'success') {
                    pedidos = listaData.pedidos || [];
                    renderPedidos();
                }
            }
        }

        document.getElementById('btnGeolocalizar').addEventListener('click', () => {
            if (!navigator.geolocation) {
                const mensaje = document.getElementById('mensajeDireccion');
                mensaje.textContent = 'Tu navegador no permite geolocalizacion.';
                mensaje.className = 'text-sm rounded-lg p-3 bg-error-container text-error';
                return;
            }
            navigator.geolocation.getCurrentPosition(pos => {
                document.getElementById('latitud').value = pos.coords.latitude.toFixed(6);
                document.getElementById('longitud').value = pos.coords.longitude.toFixed(6);
                document.getElementById('coordenadasDireccion').textContent = document.getElementById('latitud').value + ', ' + document.getElementById('longitud').value;
            }, () => {
                const mensaje = document.getElementById('mensajeDireccion');
                mensaje.textContent = 'No se pudo obtener tu ubicacion. Puedes continuar sin coordenadas.';
                mensaje.className = 'text-sm rounded-lg p-3 bg-error-container text-error';
            });
        });

        renderPedidos();
    </script>
<?php if ($rolActual === 'consumidor'): ?>
    <?php $baseCarrito = '../'; require __DIR__ . '/partials/carrito_drawer.php'; ?>
<?php endif; ?>
</body>

</html>
