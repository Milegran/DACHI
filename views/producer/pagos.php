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
    header('Location: ../../index.php');
    exit;
}

$contexto = obtenerContextoProductor($conn, $usuarioActual);
$pagosData = obtenerPagosProductor($conn, $usuarioActual);
$conn->close();

// Totales calculados sobre los pagos (una fila por pedido), en palabras sencillas.
$recibido = 0.0;
$porCobrar = 0.0;
$vendido = 0.0;
$comision = 0.0;
$porcentaje = 0.0;
foreach ($pagosData['pagos'] as $pg) {
    $estado = strtolower((string) ($pg['estado'] ?? ''));
    $neto = (float) $pg['monto_productos'] - (float) $pg['monto_comision'];
    if ($estado === 'recibido') {
        $recibido += $neto;
    } elseif ($estado === 'pendiente') {
        $porCobrar += $neto;
    }
    if ($estado !== 'reembolsado') {
        $vendido += (float) $pg['monto_productos'];
        $comision += (float) $pg['monto_comision'];
        $porcentaje = (float) $pg['porcentaje_comision'];
    }
}
$porcentajeTxt = rtrim(rtrim(number_format($porcentaje > 0 ? $porcentaje : 5, 2), '0'), '.');

$pageTitle = 'Mi dinero';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<header class="pd-head">
    <div>
        <p class="pd-head-kicker"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span>Tus ganancias</p>
        <h1>Mi dinero</h1>
        <p>Aquí ves cuánto has ganado con tus ventas y cuánto te falta por cobrar. Los montos ya tienen descontada la comisión de DACHI.</p>
    </div>
</header>

<div class="pd-acciones-fila" style="margin-bottom:18px;">
    <a class="pd-btn pd-btn-claro" href="productor.php?accion=exportar_ventas&desde=<?= date('Y-m-01') ?>"><span class="material-symbols-outlined" aria-hidden="true">download</span>Descargar ventas de este mes</a>
    <a class="pd-btn pd-btn-claro" href="productor.php?accion=exportar_ventas"><span class="material-symbols-outlined" aria-hidden="true">table_view</span>Descargar todas mis ventas</a>
</div>

<section class="pd-dinero" aria-label="Resumen de dinero">
    <div class="pd-dinero-main">
        <small>Ganancia ya cobrada</small>
        <b><?= pdDinero($recibido) ?></b>
        <p>Es lo que ganaste de los pedidos que los clientes ya pagaron.</p>
    </div>
    <div class="pd-cifra" style="--c:#8a5300;align-items:flex-start;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined" aria-hidden="true">schedule</span></span>
        <div><b><?= pdDinero($porCobrar) ?></b><small>Por cobrar. Son pedidos que el cliente paga en efectivo al recibirlos.</small></div>
    </div>
    <div class="pd-cifra" style="--c:#1f5f99;align-items:flex-start;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined" aria-hidden="true">percent</span></span>
        <div><b><?= pdDinero($comision) ?></b><small>Comisión de DACHI (<?= $porcentajeTxt ?>% de cada venta).</small></div>
    </div>
</section>

<section class="pd-card" style="margin-top:22px;">
    <div class="pd-card-head"><h2><span class="material-symbols-outlined" aria-hidden="true">help</span>¿Cómo se calcula?</h2></div>
    <div class="pd-card-body">
        <div class="pd-explica">
            <div class="pd-explica-paso">
                <span class="material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                <b><?= pdDinero($vendido) ?></b>
                <small>Lo que vendiste</small>
            </div>
            <div class="pd-explica-paso">
                <span class="material-symbols-outlined" aria-hidden="true">remove_circle</span>
                <b><?= pdDinero($comision) ?></b>
                <small>Menos <?= $porcentajeTxt ?>% para DACHI</small>
            </div>
            <div class="pd-explica-paso" style="background:var(--pd-verde-suave);">
                <span class="material-symbols-outlined" aria-hidden="true">savings</span>
                <b><?= pdDinero($vendido - $comision) ?></b>
                <small>Lo que te queda a ti</small>
            </div>
        </div>
        <p class="pd-ayuda" style="margin-top:14px;">
            <span class="material-symbols-outlined" aria-hidden="true">info</span>
            <span>Ejemplo: si vendes B/.10.00, DACHI se queda con B/.<?= number_format(10 * ($porcentaje > 0 ? $porcentaje : 5) / 100, 2) ?> por usar la plataforma y tú recibes B/.<?= number_format(10 - 10 * ($porcentaje > 0 ? $porcentaje : 5) / 100, 2) ?>.</span>
        </p>
    </div>
</section>

<section class="pd-card" style="margin-top:22px;">
    <div class="pd-card-head">
        <h2><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>Pagos de tus pedidos</h2>
        <span class="pd-tag pd-tag-gris"><?= count($pagosData['pagos']) ?> pagos</span>
    </div>
    <?php if (empty($pagosData['pagos'])): ?>
        <div class="pd-vacio">
            <span class="material-symbols-outlined" aria-hidden="true">payments</span>
            <strong>Aún no hay pagos</strong>
            <p>Cuando un cliente compre tus productos, el pago aparecerá aquí.</p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="pd-tabla">
                <caption class="pd-sr">Pagos de tus pedidos con lo vendido, la comisión y lo que te queda</caption>
                <thead>
                    <tr>
                        <th scope="col">Pedido</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Cliente</th>
                        <th scope="col">Cómo pagó</th>
                        <th scope="col" class="num">Vendido</th>
                        <th scope="col" class="num">Comisión</th>
                        <th scope="col" class="num">Te queda</th>
                        <th scope="col">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagosData['pagos'] as $pago): ?>
                        <?php
                        $est = strtolower(trim((string) ($pago['estado'] ?? '')));
                        $tag = match ($est) {
                            'recibido' => ['pd-tag-verde', 'check_circle', 'Cobrado'],
                            'reembolsado' => ['pd-tag-rojo', 'undo', 'Devuelto'],
                            default => ['pd-tag-ambar', 'schedule', 'Por cobrar'],
                        };
                        ?>
                        <tr>
                            <th scope="row" style="text-align:left;"><b>#<?= (int) $pago['id_pedido'] ?></b></th>
                            <td><?= pdFecha($pago['fecha_pago']) ?></td>
                            <td><?= pdEsc($pago['consumidor'] ?? '—') ?></td>
                            <td><?= pdEsc($pago['metodo_pago_nombre'] ?? '—') ?></td>
                            <td class="num"><?= pdDinero($pago['monto_productos']) ?></td>
                            <td class="num">− <?= pdDinero($pago['monto_comision']) ?></td>
                            <td class="num"><b><?= pdDinero((float) $pago['monto_productos'] - (float) $pago['monto_comision']) ?></b></td>
                            <td><span class="pd-tag <?= $tag[0] ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $tag[1] ?></span><?= $tag[2] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="pd-card" style="margin-top:22px;">
    <div class="pd-card-head"><h2><span class="material-symbols-outlined" aria-hidden="true">account_balance</span>Dinero enviado a tu cuenta</h2></div>
    <?php if (empty($pagosData['transferencias'])): ?>
        <div class="pd-card-body">
            <p class="pd-ayuda"><span class="material-symbols-outlined" aria-hidden="true">info</span><span>Todavía no hay transferencias registradas. Cuando DACHI te envíe dinero a tu cuenta, lo verás aquí con la fecha.</span></p>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="pd-tabla">
                <caption class="pd-sr">Transferencias de DACHI a tu cuenta</caption>
                <thead><tr><th scope="col">Pedido</th><th scope="col">Fecha</th><th scope="col" class="num">Monto</th><th scope="col">Estado</th></tr></thead>
                <tbody>
                    <?php foreach ($pagosData['transferencias'] as $trans): ?>
                        <?php $ok = strtolower((string) ($trans['estado'] ?? '')) === 'transferido'; ?>
                        <tr>
                            <th scope="row" style="text-align:left;"><b>#<?= (int) $trans['id_pedido'] ?></b></th>
                            <td><?= pdFecha($trans['fecha']) ?></td>
                            <td class="num"><b><?= pdDinero($trans['monto']) ?></b></td>
                            <td><span class="pd-tag <?= $ok ? 'pd-tag-verde' : 'pd-tag-ambar' ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $ok ? 'check_circle' : 'schedule' ?></span><?= $ok ? 'Enviado' : 'Por enviar' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
