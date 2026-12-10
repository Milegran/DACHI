<?php
require_once __DIR__ . '/../../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();
require_once __DIR__ . '/../../conexion.php';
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

$contexto = obtenerContextoProductor($conn, $usuarioActual);

$conn->close();

$pageTitle = 'Inicio';
$nombreCorto = ucfirst(trim((string) ($contexto['usuario']['nombre'] ?? 'Productor')));

$hora = (int) date('G');
$saludo = $hora < 12 ? 'Buenos días' : ($hora < 19 ? 'Buenas tardes' : 'Buenas noches');

$pendientes = (int) ($contexto['pedidosPendientes'] ?? 0);
$totalProductos = (int) ($contexto['totalProductos'] ?? 0);
$stockBajo = (int) ($contexto['stockBajo'] ?? 0);
$entregas = $contexto['entregasProximasDetalle'] ?? [];
$porAprobar = $contexto['productosPorAprobar'] ?? [];
$notifs = $contexto['notificaciones'] ?? [];
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<header class="pd-head">
    <div>
        <p class="pd-head-kicker"><span class="material-symbols-outlined">wb_sunny</span><?= $saludo ?></p>
        <h1>Hola, <?= pdEsc($nombreCorto) ?></h1>
        <p>Aquí ves lo más importante de tu finca. Toca cualquier recuadro para empezar.</p>
    </div>
</header>

<?php if (empty($contexto['finca_completa'])): ?>
    <div class="pd-aviso pd-aviso-azul">
        <span class="material-symbols-outlined">location_on</span>
        <div class="pd-aviso-txt">
            <strong>Falta la ubicación de tu finca</strong>
            <p>Dinos en qué provincia, distrito y corregimiento produces. Así podemos recoger y entregar tus pedidos.</p>
        </div>
        <button type="button" class="pd-btn pd-btn-primario" onclick="openProfileModal()"><span class="material-symbols-outlined">edit_location_alt</span>Completar ahora</button>
    </div>
<?php endif; ?>

<?php if ($totalProductos === 0): ?>
    <div class="pd-aviso pd-aviso-verde">
        <span class="material-symbols-outlined">storefront</span>
        <div class="pd-aviso-txt">
            <strong>Publica tu primer producto</strong>
            <p>Para empezar a vender necesitas al menos un producto. Te guiamos paso a paso, toma solo unos minutos.</p>
        </div>
        <a class="pd-btn pd-btn-primario" href="productor.php?accion=nuevo_producto"><span class="material-symbols-outlined">add</span>Agregar producto</a>
    </div>
<?php endif; ?>

<?php if (!empty($entregas)): ?>
    <div class="pd-aviso pd-aviso-ambar">
        <span class="material-symbols-outlined">local_shipping</span>
        <div class="pd-aviso-txt">
            <strong>Tienes <?= count($entregas) ?> entrega<?= count($entregas) !== 1 ? 's' : '' ?> en los próximos días</strong>
            <?php foreach (array_slice($entregas, 0, 3) as $entrega): ?>
                <?php
                $dias = (int) $entrega['dias_restantes'];
                $cuando = $dias <= 0 ? 'hoy' : ($dias === 1 ? 'mañana' : 'en ' . $dias . ' días');
                ?>
                <p>Pedido #<?= (int) $entrega['id_pedido'] ?> (<?= pdEsc(implode(', ', $entrega['productos'])) ?>): entregar <b><?= $cuando ?></b>.</p>
            <?php endforeach; ?>
        </div>
        <a class="pd-btn pd-btn-claro" href="pedidos.php"><span class="material-symbols-outlined">visibility</span>Ver pedidos</a>
    </div>
<?php endif; ?>

<h2 class="pd-sec-title">¿Qué quieres hacer hoy?</h2>
<section class="pd-acciones">
    <a class="pd-accion pd-accion-dest" href="productor.php?accion=nuevo_producto">
        <span class="pd-accion-ico"><span class="material-symbols-outlined">add_circle</span></span>
        <strong>Agregar un producto</strong>
        <span class="pd-accion-txt">Pon a la venta algo nuevo de tu cosecha.</span>
        <span class="pd-accion-go">Empezar <span class="material-symbols-outlined">arrow_forward</span></span>
    </a>
    <a class="pd-accion" href="pedidos.php" style="--acc:#b26b00;">
        <?php if ($pendientes > 0): ?><span class="pd-accion-num" title="Pedidos por atender"><?= $pendientes ?></span><?php endif; ?>
        <span class="pd-accion-ico"><span class="material-symbols-outlined">shopping_bag</span></span>
        <strong>Ver mis pedidos</strong>
        <span class="pd-accion-txt"><?= $pendientes > 0 ? 'Tienes ' . $pendientes . ' pedido' . ($pendientes !== 1 ? 's' : '') . ' por preparar.' : 'No tienes pedidos pendientes.' ?></span>
        <span class="pd-accion-go">Abrir <span class="material-symbols-outlined">arrow_forward</span></span>
    </a>
    <a class="pd-accion" href="productor.php?accion=productos" style="--acc:#1f5f99;">
        <span class="pd-accion-ico"><span class="material-symbols-outlined">inventory_2</span></span>
        <strong>Mis productos</strong>
        <span class="pd-accion-txt">Cambia precios, cantidades o fotos.</span>
        <span class="pd-accion-go">Abrir <span class="material-symbols-outlined">arrow_forward</span></span>
    </a>
    <a class="pd-accion" href="pagos.php" style="--acc:#11663C;">
        <span class="pd-accion-ico"><span class="material-symbols-outlined">account_balance_wallet</span></span>
        <strong>Mi dinero</strong>
        <span class="pd-accion-txt">Mira cuánto has vendido y lo que te van a pagar.</span>
        <span class="pd-accion-go">Abrir <span class="material-symbols-outlined">arrow_forward</span></span>
    </a>
</section>

<h2 class="pd-sec-title">Tu finca en números</h2>
<section class="pd-cifras">
    <div class="pd-cifra" style="--c:#11663C;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined">payments</span></span>
        <div><b><?= pdDinero($contexto['ventasTotales'] ?? 0) ?></b><small>Vendido en total</small></div>
    </div>
    <div class="pd-cifra" style="--c:#1f5f99;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined">inventory_2</span></span>
        <div><b><?= $totalProductos ?></b><small>Productos publicados</small></div>
    </div>
    <div class="pd-cifra" style="--c:<?= $stockBajo > 0 ? '#b26b00' : '#11663C' ?>;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined"><?= $stockBajo > 0 ? 'warning' : 'check_circle' ?></span></span>
        <div><b><?= $stockBajo ?></b><small><?= $stockBajo > 0 ? 'Productos casi agotados' : 'Nada por agotarse' ?></small></div>
    </div>
    <div class="pd-cifra" style="--c:#e3a008;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined">star</span></span>
        <div><b><?= number_format((float) ($contexto['promedioResenas'] ?? 0), 1) ?> / 5</b><small><?= (int) ($contexto['totalResenas'] ?? 0) ?> opiniones de clientes</small></div>
    </div>
</section>

<div class="pd-grid-2" style="margin-top:28px;">
    <section class="pd-card">
        <div class="pd-card-head">
            <h2><span class="material-symbols-outlined">receipt_long</span>Últimos pedidos</h2>
            <a href="pedidos.php">Ver todos <span class="material-symbols-outlined">chevron_right</span></a>
        </div>
        <?php if (empty($contexto['pedidosRecientes'])): ?>
            <div class="pd-vacio">
                <span class="material-symbols-outlined">shopping_bag</span>
                <strong>Todavía no hay pedidos</strong>
                <p>Cuando un cliente compre tus productos, lo verás aquí.</p>
            </div>
        <?php else: ?>
            <?php
            // Una fila por pedido (la consulta trae una por producto).
            $recientes = [];
            foreach ($contexto['pedidosRecientes'] as $pr) {
                $idp = (int) $pr['id'];
                if (!isset($recientes[$idp])) {
                    $recientes[$idp] = $pr + ['productos_txt' => []];
                }
                $recientes[$idp]['productos_txt'][] = (string) ($pr['producto_nombre'] ?? 'Producto');
            }
            ?>
            <ul class="pd-lista">
                <?php foreach ($recientes as $pedido): ?>
                    <li>
                        <span class="pd-lista-ico"><span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span></span>
                        <span class="pd-lista-txt">
                            <b>Pedido #<?= (int) $pedido['id'] ?> · <?= pdEsc(implode(', ', array_unique($pedido['productos_txt']))) ?></b>
                            <small>Cliente: <?= pdEsc(trim(($pedido['comprador_nombre'] ?? '') . ' ' . ($pedido['comprador_apellido'] ?? ''))) ?></small>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="pd-card">
        <div class="pd-card-head">
            <h2><span class="material-symbols-outlined">notifications</span>Avisos recientes</h2>
            <a href="#" onclick="toggleNotifications(); return false;">Ver todos <span class="material-symbols-outlined">chevron_right</span></a>
        </div>
        <?php if (empty($notifs) && empty($porAprobar)): ?>
            <div class="pd-vacio">
                <span class="material-symbols-outlined">task_alt</span>
                <strong>Todo al día</strong>
                <p>No tienes avisos nuevos.</p>
            </div>
        <?php else: ?>
            <ul class="pd-lista">
                <?php foreach ($porAprobar as $pa): ?>
                    <?php $d = (int) $pa['dias_restantes']; ?>
                    <li>
                        <span class="pd-lista-ico" style="background:var(--pd-ambar-suave);color:var(--pd-ambar);"><span class="material-symbols-outlined">hourglass_top</span></span>
                        <span class="pd-lista-txt">
                            <b><?= pdEsc($pa['nombre']) ?> está en revisión</b>
                            <small><?= $d <= 0 ? 'Se publicará hoy.' : 'Se publicará en máximo ' . $d . ' día' . ($d !== 1 ? 's' : '') . '.' ?></small>
                        </span>
                    </li>
                <?php endforeach; ?>
                <?php foreach (array_slice($notifs, 0, 5) as $notif): ?>
                    <?php
                    $tipo = (string) ($notif['tipo'] ?? '');
                    [$ico, $col, $bg] = match ($tipo) {
                        'producto_aprobado', 'producto_autoaprobado' => ['check_circle', 'var(--pd-verde)', 'var(--pd-verde-suave)'],
                        'producto_rechazado' => ['cancel', 'var(--pd-rojo)', 'var(--pd-rojo-suave)'],
                        'pedido_nuevo' => ['shopping_bag', 'var(--pd-azul)', 'var(--pd-azul-suave)'],
                        default => ['notifications', 'var(--pd-ambar)', 'var(--pd-ambar-suave)'],
                    };
                    ?>
                    <li class="<?= (int) $notif['leida'] ? '' : 'notif-unread' ?>">
                        <button type="button" class="pd-lista-btn" onclick="leerNotificacion(<?= (int) $notif['id'] ?>, '<?= pdEsc($notif['destino'] ?? '') ?>')">
                            <span class="pd-lista-ico" style="background:<?= $bg ?>;color:<?= $col ?>;"><span class="material-symbols-outlined"><?= $ico ?></span></span>
                            <span class="pd-lista-txt">
                                <b><?= pdEsc($notif['titulo'] ?? '') ?></b>
                                <small><?= pdEsc($notif['mensaje'] ?? '') ?></small>
                            </span>
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
