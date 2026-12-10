<?php
/**
 * Carrito lateral (drawer) del consumidor.
 * Variables esperadas:
 *   $baseCarrito  ''  desde la raiz (panel.php) o '../' desde public/
 * Los datos se piden por fetch a public/carrito.php (accion=resumen), que
 * ya valida sesion, rol y CSRF; aqui solo hay marcado.
 */
$baseCarrito = $baseCarrito ?? '';
$baseCarritoAttr = htmlspecialchars($baseCarrito, ENT_QUOTES, 'UTF-8');
?>
<link href="<?= $baseCarritoAttr ?>css/dachi-carrito-drawer.css?v=20261209" rel="stylesheet" />
<div class="cart-drawer-overlay" data-cart-close hidden id="cartDrawerOverlay"></div>
<aside aria-hidden="true" aria-labelledby="cartDrawerTitle" aria-modal="true" class="cart-drawer" id="cartDrawer" role="dialog" tabindex="-1">
    <header class="cart-drawer-head">
        <div>
            <h2 id="cartDrawerTitle">Tu carrito</h2>
            <p id="cartDrawerCount">0 productos</p>
        </div>
        <button aria-label="Cerrar carrito" class="cart-drawer-x" data-cart-close type="button">
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
        </button>
    </header>

    <div class="cart-drawer-body" id="cartDrawerBody">
        <div class="cart-drawer-loading" id="cartDrawerLoading">
            <span></span><span></span><span></span>
        </div>
        <ul class="cart-drawer-list" id="cartDrawerList"></ul>
        <div class="cart-drawer-empty" hidden id="cartDrawerEmpty">
            <span class="material-symbols-outlined" aria-hidden="true">shopping_basket</span>
            <h3>Tu carrito est&aacute; vac&iacute;o</h3>
            <p>Agrega productos frescos del campo paname&ntilde;o.</p>
            <a class="cart-drawer-btn is-primary" data-cart-close href="<?= $baseCarritoAttr ?>panel.php#productos">Explorar productos</a>
        </div>
    </div>

    <footer class="cart-drawer-foot" hidden id="cartDrawerFoot">
        <p class="cart-drawer-warn" hidden id="cartDrawerWarn">
            <span class="material-symbols-outlined" aria-hidden="true">error</span>
            Un producto supera el stock disponible. Ajusta la cantidad.
        </p>
        <div class="cart-drawer-row"><span>Subtotal</span><strong id="cartDrawerTotal">$0.00</strong></div>
        <div class="cart-drawer-row is-muted"><span>Env&iacute;o</span><span>Por coordinar</span></div>
        <a class="cart-drawer-btn is-primary" href="<?= $baseCarritoAttr ?>public/carrito.php" id="cartDrawerCheckout">
            <span class="material-symbols-outlined" aria-hidden="true">lock</span>
            Ir a pagar
        </a>
        <button class="cart-drawer-btn is-ghost" data-cart-close type="button">Seguir comprando</button>
    </footer>
    <p aria-live="polite" class="sr-only" id="cartDrawerLive"></p>
</aside>
<script data-base="<?= $baseCarritoAttr ?>" defer id="cartDrawerScript" src="<?= $baseCarritoAttr ?>js/dachi-carrito-drawer.js?v=20261209"></script>
