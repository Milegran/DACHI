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
$pedidosData = obtenerPedidosProductor($conn, $usuarioActual);
$conn->close();

/**
 * Etapa de un pedido en palabras sencillas.
 * 0 nuevo · 1 preparando · 2 en camino · 3 entregado · cancelado (estado_detallado).
 */
function pdEtapaPedido(array $pedido): array
{
    // La fuente de verdad es estado_detallado (lo cambian productor, logística y admin).
    $det = (string) ($pedido['estado_detallado'] ?? '');
    if ($det === 'cancelado' || (int) ($pedido['estado'] ?? 0) === 4) {
        return ['cancelado', -1, 'pd-tag-rojo', 'cancel', 'Cancelado'];
    }
    $n = ['pendiente' => 0, 'en_preparacion' => 1, 'en_transito' => 2, 'entregado' => 3][$det] ?? (int) ($pedido['estado'] ?? 0);
    return match ($n) {
        1 => ['atender', 1, 'pd-tag-ambar', 'inventory', 'Preparando'],
        2 => ['camino', 2, 'pd-tag-azul', 'local_shipping', 'En camino'],
        3 => ['entregado', 3, 'pd-tag-verde', 'check_circle', 'Entregado'],
        default => ['atender', 0, 'pd-tag-ambar', 'fiber_new', 'Nuevo'],
    };
}

$pedidos = $pedidosData['pedidos'];
$conteo = ['todos' => count($pedidos), 'atender' => 0, 'camino' => 0, 'entregado' => 0, 'cancelado' => 0];
foreach ($pedidos as $p) {
    $conteo[pdEtapaPedido($p)[0]]++;
}

$pageTitle = 'Mis pedidos';
?>

<?php require_once __DIR__ . '/producer_layout_start.php'; ?>

<header class="pd-head">
    <div>
        <p class="pd-head-kicker"><span class="material-symbols-outlined">shopping_bag</span>Lo que te compraron</p>
        <h1>Mis pedidos</h1>
        <p>Cada tarjeta es una compra de un cliente. Revisa qué productos pidió y para cuándo hay que entregarlos.</p>
    </div>
</header>

<?php if (!empty($_GET['ok'])): ?>
    <div class="pd-aviso pd-aviso-verde" role="status"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span><div class="pd-aviso-txt"><strong><?= pdEsc($_GET['ok']) ?></strong></div></div>
<?php endif; ?>
<?php if (!empty($_GET['error'])): ?>
    <div class="pd-aviso pd-aviso-rojo" role="alert"><span class="material-symbols-outlined" aria-hidden="true">error</span><div class="pd-aviso-txt"><strong><?= pdEsc($_GET['error']) ?></strong></div></div>
<?php endif; ?>

<div class="pd-acciones-fila" style="margin-bottom:18px;">
    <a class="pd-btn pd-btn-claro" href="productor.php?accion=exportar_ventas&desde=<?= date('Y-m-01') ?>"><span class="material-symbols-outlined" aria-hidden="true">download</span>Descargar ventas de este mes</a>
    <a class="pd-btn pd-btn-claro" href="productor.php?accion=exportar_ventas"><span class="material-symbols-outlined" aria-hidden="true">table_view</span>Descargar todas mis ventas</a>
</div>

<section class="pd-cifras" style="margin-bottom:22px;">
    <div class="pd-cifra" style="--c:#8a5300;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined">pending_actions</span></span>
        <div><b><?= (int) $pedidosData['pendientes'] ?></b><small>Por preparar</small></div>
    </div>
    <div class="pd-cifra" style="--c:#1f5f99;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined">today</span></span>
        <div><b><?= (int) $pedidosData['pedidosHoy'] ?></b><small>Pedidos de hoy</small></div>
    </div>
    <div class="pd-cifra" style="--c:#11663C;">
        <span class="pd-cifra-ico"><span class="material-symbols-outlined">payments</span></span>
        <div><b><?= pdDinero($pedidosData['ingresosMes']) ?></b><small>Vendido este mes</small></div>
    </div>
</section>

<?php if ($conteo['todos'] > 0): ?>
<div class="pd-chips" role="group" aria-label="Filtrar pedidos">
    <?php
    $chips = [
        'todos' => ['apps', 'Todos'],
        'atender' => ['pending_actions', 'Por preparar'],
        'camino' => ['local_shipping', 'En camino'],
        'entregado' => ['check_circle', 'Entregados'],
        'cancelado' => ['cancel', 'Cancelados'],
    ];
    ?>
    <?php foreach ($chips as $clave => [$ico, $txt]): ?>
        <button type="button" class="pd-chip <?= $clave === 'todos' ? 'is-on' : '' ?>" data-filtro="<?= $clave ?>" aria-pressed="<?= $clave === 'todos' ? 'true' : 'false' ?>">
            <span class="material-symbols-outlined" style="font-size:19px;" aria-hidden="true"><?= $ico ?></span><?= $txt ?> <em><?= $conteo[$clave] ?></em>
        </button>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (empty($pedidos)): ?>
    <div class="pd-card pd-vacio">
        <span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span>
        <strong>Todavía no tienes pedidos</strong>
        <p>Cuando un cliente compre tus productos, su pedido aparecerá aquí y te llegará un aviso.</p>
        <a href="productor.php?accion=productos" class="pd-btn pd-btn-claro"><span class="material-symbols-outlined" aria-hidden="true">inventory_2</span>Revisar mis productos</a>
    </div>
<?php else: ?>
    <section class="pd-pedidos" id="listaPedidos" aria-live="polite">
        <?php foreach ($pedidos as $pedido): ?>
            <?php
            [$grupo, $paso, $tagClase, $tagIco, $tagTxt] = pdEtapaPedido($pedido);
            if ($grupo === 'entregado') { continue; }
            $cliente = trim(($pedido['comprador_nombre'] ?? '') . ' ' . ($pedido['comprador_apellido'] ?? ''));
            $limite = $pedido['fecha_limite_entrega'] ?? null;
            $avisoEntrega = null;
            if ($limite && $paso >= 0 && $paso < 3) {
                // "Hoy" en hora de Panamá (PHP del servidor está configurado en otra zona horaria).
                $hoyPa = new DateTimeImmutable('today', new DateTimeZone('America/Panama'));
                $dias = (int) $hoyPa->diff(new DateTimeImmutable(substr((string) $limite, 0, 10), new DateTimeZone('America/Panama')))->format('%r%a');
                if ($dias < 0) {
                    $avisoEntrega = ['pd-aviso-rojo', 'error', 'Entrega atrasada ' . abs($dias) . ' día' . (abs($dias) !== 1 ? 's' : '')];
                } elseif ($dias === 0) {
                    $avisoEntrega = ['pd-aviso-ambar', 'alarm', 'Hay que entregarlo hoy'];
                } elseif ($dias <= 3) {
                    $avisoEntrega = ['pd-aviso-ambar', 'schedule', 'Entregar en ' . $dias . ' día' . ($dias !== 1 ? 's' : '')];
                }
            }
            $pasos = ['Nuevo', 'Preparando', 'En camino', 'Entregado'];
            ?>
            <article class="pd-card pd-pedido <?= $grupo === 'cancelado' ? 'is-cancelado' : '' ?>" data-grupo="<?= $grupo ?>" aria-labelledby="ped<?= (int) $pedido['id'] ?>">
                <div class="pd-pedido-top">
                    <div>
                        <h2 class="pd-pedido-num" id="ped<?= (int) $pedido['id'] ?>">Pedido #<?= (int) $pedido['id'] ?></h2>
                        <p class="pd-pedido-fecha">Comprado el <?= pdFecha($pedido['fecha']) ?></p>
                    </div>
                    <span class="pd-tag <?= $tagClase ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= $tagIco ?></span><?= $tagTxt ?></span>
                </div>

                <?php if ($paso >= 0): ?>
                    <ol class="pd-pasos" aria-label="Avance del pedido: <?= $tagTxt ?>">
                        <?php foreach ($pasos as $i => $nombrePaso): ?>
                            <li class="pd-paso <?= $i < $paso || $paso === 3 ? 'is-hecho' : ($i === $paso ? 'is-actual' : '') ?>" <?= $i === $paso ? 'aria-current="step"' : '' ?>>
                                <i aria-hidden="true"></i><span><?= $nombrePaso ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <div class="pd-pedido-cuerpo">
                    <div>
                        <p class="mb-2 font-bold" style="color:var(--pd-tinta);">Productos que pidió</p>
                        <ul class="pd-pedido-lista">
                            <?php foreach ($pedido['productos'] as $prod): ?>
                                <li class="pd-pedido-item">
                                    <span><b><?= pdEsc(rtrim(rtrim(number_format((float) $prod['cantidad'], 2), '0'), '.')) ?> ×</b> <?= pdEsc($prod['producto_nombre']) ?></span>
                                    <span><?= pdDinero($prod['subtotal'] ?? 0) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="pd-pedido-lado">
                        <p class="pd-pedido-fila"><span class="material-symbols-outlined" aria-hidden="true">person</span><span>Cliente: <b style="color:var(--pd-tinta);"><?= pdEsc($cliente !== '' ? $cliente : '—') ?></b></span></p>
                        <?php if ($limite): ?>
                            <p class="pd-pedido-fila"><span class="material-symbols-outlined" aria-hidden="true">event</span><span>Entregar a más tardar el <b style="color:var(--pd-tinta);"><?= pdFecha($limite) ?></b></span></p>
                        <?php endif; ?>
                        <?php if (!empty($pedido['fecha_estimada_entrega']) && $paso >= 0 && $paso < 3): ?>
                            <p class="pd-pedido-fila"><span class="material-symbols-outlined" aria-hidden="true">local_shipping</span><span>Le llega al cliente aprox. el <b style="color:var(--pd-tinta);"><?= pdFecha($pedido['fecha_estimada_entrega']) ?></b></span></p>
                        <?php endif; ?>
                        <?php if ($avisoEntrega): ?>
                            <div class="pd-aviso <?= $avisoEntrega[0] ?>" style="margin:0;padding:12px 14px;">
                                <span class="material-symbols-outlined" aria-hidden="true"><?= $avisoEntrega[1] ?></span>
                                <div class="pd-aviso-txt"><strong><?= $avisoEntrega[2] ?></strong></div>
                            </div>
                        <?php endif; ?>
                        <div class="pd-pedido-total"><small>Total para ti</small><b><?= pdDinero($pedido['total_compra']) ?></b></div>
                    </div>
                </div>

                <?php $det = (string) ($pedido['estado_detallado'] ?? ''); ?>
                <div class="pd-pedido-acciones pd-pedido-factura"><button type="button" class="pd-btn pd-btn-claro" onclick="DachiFactura.abrir(<?= (int) $pedido['id'] ?>)"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>Ver factura</button></div>
                <?php if ($det === 'pendiente'): ?>
                    <div class="pd-pedido-acciones pd-pedido-respuesta">
                        <p class="pd-pedido-pregunta"><span class="material-symbols-outlined" aria-hidden="true">help</span>Este pedido espera tu respuesta: ¿puedes entregarlo?</p>
                        <div class="pd-acciones-fila">
                            <form method="post" action="productor.php">
                                <input type="hidden" name="accion" value="confirmar_pedido" />
                                <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id'] ?>" />
                                <button type="submit" class="pd-btn pd-btn-primario"><span class="material-symbols-outlined" aria-hidden="true">check</span>Confirmar pedido</button>
                            </form>
                            <details class="pd-rechazo">
                                <summary class="pd-btn pd-btn-peligro"><span class="material-symbols-outlined" aria-hidden="true">close</span>Rechazar</summary>
                                <form method="post" action="productor.php" class="pd-rechazo-form pd-form js-rechazo" novalidate>
                                    <input type="hidden" name="accion" value="rechazar_pedido" />
                                    <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id'] ?>" />
                                    <label for="motivo<?= (int) $pedido['id'] ?>" style="font-weight:700;">¿Por qué no puedes entregarlo?</label>
                                    <textarea id="motivo<?= (int) $pedido['id'] ?>" name="motivo" rows="2" maxlength="250" placeholder="Ej. Se me acabó la cosecha de este producto."></textarea>
                                    <button type="submit" class="pd-btn pd-btn-peligro">Rechazar y avisar al cliente</button>
                                </form>
                            </details>
                        </div>
                    </div>
                <?php elseif ($det === 'en_preparacion'): ?>
                    <div class="pd-pedido-acciones pd-pedido-entrega">
                        <?php if (empty($pedido['fecha_entrega_logistica'])): ?>
                            <p class="pd-pedido-pregunta"><span class="material-symbols-outlined" aria-hidden="true">inventory</span>Cuando tengas el pedido listo, entrégalo al proveedor logístico y avísanos aquí.</p>
                            <form method="post" action="productor.php">
                                <input type="hidden" name="accion" value="entregar_logistica" />
                                <input type="hidden" name="id_pedido" value="<?= (int) $pedido['id'] ?>" />
                                <button type="submit" class="pd-btn pd-btn-primario"><span class="material-symbols-outlined" aria-hidden="true">local_shipping</span>Ya se lo entregué a logística</button>
                            </form>
                        <?php else: ?>
                            <p class="pd-pedido-pregunta"><span class="material-symbols-outlined" aria-hidden="true">task_alt</span>Entregado a logística el <?= pdFecha($pedido['fecha_entrega_logistica']) ?>. Ellos lo llevan al cliente.</p>
                        <?php endif; ?>
                    </div>
                <?php elseif ($det === 'cancelado' && !empty($pedido['motivo_rechazo'])): ?>
                    <div class="pd-pedido-acciones"><p class="pd-pedido-pregunta"><span class="material-symbols-outlined" aria-hidden="true">info</span>Motivo del rechazo: <?= pdEsc($pedido['motivo_rechazo']) ?></p></div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
        <?php $entregados = array_values(array_filter($pedidos, static fn($p) => pdEtapaPedido($p)[0] === 'entregado')); ?>
        <?php if ($entregados): ?>
            <div class="pd-entregados" data-grupo="entregado">
                <h2 class="pd-entregados-titulo"><span class="pd-punto" aria-hidden="true"></span>Entregados <em><?= count($entregados) ?></em></h2>
                <div class="pd-entregados-grid">
                    <?php foreach ($entregados as $pedido): ?>
                        <?php
                        $cli = trim(($pedido['comprador_nombre'] ?? '') . ' ' . ($pedido['comprador_apellido'] ?? ''));
                        $resumen = implode(', ', array_map(static fn($pr) => pdEsc($pr['producto_nombre']) . ' x' . rtrim(rtrim(number_format((float) $pr['cantidad'], 2), '0'), '.'), $pedido['productos']));
                        ?>
                        <article class="pd-card pd-ent-card" aria-labelledby="ent<?= (int) $pedido['id'] ?>">
                            <div class="pd-ent-top">
                                <b class="pd-ent-num" id="ent<?= (int) $pedido['id'] ?>">#<?= (int) $pedido['id'] ?></b>
                                <b class="pd-ent-total"><?= pdDinero($pedido['total_compra']) ?></b>
                            </div>
                            <p class="pd-ent-cliente"><?= pdEsc($cli !== '' ? $cli : 'Cliente') ?></p>
                            <p class="pd-ent-fecha"><span class="material-symbols-outlined" aria-hidden="true">event</span>Comprado el <?= pdFecha($pedido['fecha']) ?></p>
                            <p class="pd-ent-prods"><?= $resumen ?></p>
                            <div class="pd-ent-pie">
                                <span class="pd-tag pd-tag-verde"><span class="material-symbols-outlined" aria-hidden="true">check_circle</span>Entregado</span>
                                <button type="button" class="pd-btn pd-btn-claro" onclick="DachiFactura.abrir(<?= (int) $pedido['id'] ?>)"><span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>Ver factura</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
    <div class="pd-card pd-vacio hidden" id="pedidosSinFiltro">
        <span class="material-symbols-outlined" aria-hidden="true">filter_alt_off</span>
        <strong>No hay pedidos en este grupo</strong>
        <p>Toca "Todos" para ver todos tus pedidos.</p>
    </div>
    <script>
    document.querySelectorAll('.js-rechazo').forEach(function (f) {
        var t = f.querySelector('textarea');
        DachiValidar.campo(t, { etiqueta: 'el motivo', vacio: 'Escribe por qué rechazas el pedido (mínimo 5 letras).', minLen: 5, maxLen: 250 });
        DachiValidar.formulario(f);
    });
    </script>
    <script>
    (function () {
        var chips = document.querySelectorAll('.pd-chip[data-filtro]');
        var tarjetas = document.querySelectorAll('#listaPedidos [data-grupo]');
        var vacio = document.getElementById('pedidosSinFiltro');
        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                var f = chip.dataset.filtro, visibles = 0;
                chips.forEach(function (c) { var on = c === chip; c.classList.toggle('is-on', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); });
                tarjetas.forEach(function (t) { var ver = f === 'todos' || t.dataset.grupo === f; t.hidden = !ver; if (ver) visibles++; });
                vacio.classList.toggle('hidden', visibles > 0);
            });
        });
    })();
    </script>
<?php endif; ?>

<?php $ayudaRol = 'productor'; $ayudaApi = '../../public/api/mensajes.php'; $ayudaMensajes = 'productor.php?accion=mensajes'; require __DIR__ . '/../shared/ayuda_pedidos.php'; ?>

<?php require_once __DIR__ . '/producer_layout_end.php'; ?>
