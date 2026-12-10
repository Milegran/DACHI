<?php
/**
 * Menu superior del consumidor (reemplaza al menu lateral).
 * Variables esperadas:
 *   $baseMenu      ''  desde la raiz (panel.php) o '../' desde public/
 *   $paginaActiva  'inicio' | 'catalogo' | 'ofertas' | 'seguimiento' (Seguridad vive en Configuracion)
 *   $totalCarritoMenu  unidades en el carrito
 */
$baseMenu = $baseMenu ?? '';
$paginaActiva = $paginaActiva ?? 'inicio';
$totalCarritoMenu = (int) ($totalCarritoMenu ?? 0);
$enlacesMenu = [
    ['id' => 'inicio', 'href' => $baseMenu . 'panel.php', 'label' => 'Inicio', 'icon' => 'home', 'spy' => 'consumer-dashboard'],
    ['id' => 'categorias', 'href' => '', 'label' => 'Categor&iacute;as', 'icon' => 'category', 'spy' => ''],

    ['id' => 'catalogo', 'href' => $baseMenu . 'panel.php#productos', 'label' => 'Cat&aacute;logo', 'icon' => 'storefront', 'spy' => 'productos'],
    ['id' => 'ofertas', 'href' => $baseMenu . 'panel.php#ofertas', 'label' => 'Ofertas', 'icon' => 'sell', 'spy' => 'ofertas'],
    ['id' => 'seguimiento', 'href' => $baseMenu . 'public/seguimiento.php', 'label' => 'Mis pedidos', 'icon' => 'package_2', 'spy' => ''],
];
?>
<div class="dachi-topnav-bar">
    <ul class="dachi-topnav-list" aria-label="Men&uacute; principal">
        <?php foreach ($enlacesMenu as $enlace): ?>
            <?php $activo = $paginaActiva === $enlace['id']; ?>
            <?php if ($enlace['id'] === 'categorias'): ?>
                <li>
                    <button aria-controls="dachiCatMenu" aria-expanded="false" class="dachi-topnav-link" id="dachiCatToggle" type="button">
                        <span class="material-symbols-outlined" aria-hidden="true">category</span>
                        <span>Categor&iacute;as</span>
                        <span class="material-symbols-outlined dachi-topnav-caret" aria-hidden="true">expand_more</span>
                    </button>
                </li>
                <?php continue; ?>
            <?php endif; ?>
            <li>
                <a class="dachi-topnav-link<?= $activo ? ' is-active' : '' ?>"
                    href="<?= htmlspecialchars($enlace['href'], ENT_QUOTES, 'UTF-8') ?>"
                    <?= $activo ? 'aria-current="page"' : '' ?>
                    <?= $enlace['spy'] !== '' ? 'data-spy="' . htmlspecialchars($enlace['spy'], ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                    <span class="material-symbols-outlined" aria-hidden="true"><?= $enlace['icon'] ?></span>
                    <span><?= $enlace['label'] ?></span>
                    <?php if ($enlace['id'] === 'carrito' && $totalCarritoMenu > 0): ?>
                        <span class="dachi-topnav-badge" data-cart-count><?= $totalCarritoMenu ?></span>
                    <?php endif; ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <div aria-labelledby="dachiCatToggle" class="dachi-cat-menu" hidden id="dachiCatMenu" role="region">
        <div class="dachi-cat-menu-inner">
            <div class="dachi-cat-menu-head">
                <div>
                    <p class="dachi-cat-menu-title">Compra por categor&iacute;a</p>
                    <p class="dachi-cat-menu-sub">Todo lo fresco del campo paname&ntilde;o, ordenado para ti.</p>
                </div>
                <a class="dachi-cat-menu-all" data-cat-all href="<?= htmlspecialchars($baseMenu, ENT_QUOTES, 'UTF-8') ?>panel.php#productos">Ver todo el cat&aacute;logo <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            </div>
            <div class="dachi-cat-grid" id="dachiCatGrid">
                <p class="dachi-cat-loading">Cargando categor&iacute;as&hellip;</p>
            </div>
        </div>
    </div>
</div>
<script data-base="<?= htmlspecialchars($baseMenu, ENT_QUOTES, 'UTF-8') ?>" defer id="dachiCatScript" src="<?= htmlspecialchars($baseMenu, ENT_QUOTES, 'UTF-8') ?>js/dachi-categorias.js?v=20261209"></script>
