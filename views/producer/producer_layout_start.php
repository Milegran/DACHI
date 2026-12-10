<?php
require_once __DIR__ . '/producer_panel_head.php';
$producerUserName = htmlspecialchars(trim((($contexto['usuario']['nombre'] ?? '') . ' ' . ($contexto['usuario']['apellido'] ?? ''))), ENT_QUOTES, 'UTF-8');
$producerUserEmail = htmlspecialchars($contexto['usuario']['correo'] ?? '', ENT_QUOTES, 'UTF-8');
$producerUserRole = 'Productor';
$producerUserInicial = strtoupper(mb_substr(trim(($contexto['usuario']['nombre'] ?? 'P')), 0, 1));
$producerSubmenu = null;
$pdPendientesNav = (int) ($contexto['pedidosPendientes'] ?? 0);

// Menú: nombres cortos y claros, cada opción con su icono.
$pdMenu = [
    ['tablero', 'productor.php?accion=tablero', 'home', 'Inicio'],
    ['productos', 'productor.php?accion=productos', 'inventory_2', 'Mis productos'],
    ['pedidos', 'pedidos.php', 'shopping_bag', 'Mis pedidos'],
    ['pagos', 'pagos.php', 'account_balance_wallet', 'Mi dinero'],
    ['reclamos', 'reclamos.php', 'star', 'Opiniones'],
    ['mensajes', 'productor.php?accion=mensajes', 'forum', 'Mensajes'],
];
?>
<body class="min-h-screen pd-body" style="font-family:'DM Sans',system-ui,sans-serif;">
    <a href="#contenido" class="pd-saltar">Saltar al contenido</a>
    <script>
if(localStorage.getItem('dachiProducerSidebarCollapsed')==='1')document.body.classList.add('sidebar-collapsed');
</script>
    <div class="fixed inset-0 bg-black/50 z-[60] hidden" id="sidebarOverlay" onclick="toggleSidebarMobile()"></div>

    <aside class="fixed left-0 top-0 h-full z-50 flex flex-col -translate-x-full lg:translate-x-0" id="sidebar">
        <div class="brand-area h-16 px-5 flex items-center justify-between border-b border-white/10 flex-none">
            <span class="brand-text text-sm font-bold text-white sidebar-label">Mi finca en DACHI</span>
            <button class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-white/10 transition-all text-white flex-none hidden lg:flex" onclick="toggleSidebarDesktop()" title="Achicar o agrandar el menú" aria-label="Achicar o agrandar el menú" type="button">
                <span class="material-symbols-outlined" id="toggle-icon">left_panel_close</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto p-4 space-y-1" aria-label="Menú del productor">
            <a href="productor.php?accion=nuevo_producto" class="pd-nav-cta" title="Agregar un producto para vender">
                <span class="material-symbols-outlined">add_circle</span>
                <span class="sidebar-label">Agregar producto</span>
            </a>
            <?php foreach ($pdMenu as [$clave, $url, $icono, $texto]): ?>
                <a href="<?= $url ?>" class="nav-item flex items-center gap-4 p-3 text-white/85 transition-all <?= $producerCurrentFile === $clave ? 'active-pill' : '' ?>" title="<?= $texto ?>" <?= $producerCurrentFile === $clave ? 'aria-current="page"' : '' ?>>
                    <span class="material-symbols-outlined nav-icon"><?= $icono ?></span>
                    <span class="sidebar-label"><?= $texto ?></span>
                    <?php if ($clave === 'pedidos' && $pdPendientesNav > 0): ?>
                        <span class="pd-nav-badge" title="Pedidos por atender"><?= $pdPendientesNav ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>

            <p class="pd-nav-sec sidebar-label">Mi cuenta</p>
            <a href="#" onclick="openProfileModal(); return false;" class="nav-item flex items-center gap-4 p-3 text-white/85 transition-all" title="Mis datos y mi finca">
                <span class="material-symbols-outlined nav-icon">person</span>
                <span class="sidebar-label">Mis datos y finca</span>
            </a>
            <a href="#" onclick="openSettingsModal(); return false;" class="nav-item flex items-center gap-4 p-3 text-white/85 transition-all" title="Configuración">
                <span class="material-symbols-outlined nav-icon">settings</span>
                <span class="sidebar-label">Configuración</span>
            </a>
        </nav>

        <div class="sidebar-footer p-4 border-t border-white/10">
            <a href="../../panel.php?logout=1" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/85 transition-all" title="Salir de mi cuenta">
                <span class="material-symbols-outlined nav-icon">logout</span>
                <span class="sidebar-label">Salir</span>
            </a>
        </div>
    </aside>

    <div id="main-content" class="min-h-screen transition-all duration-300">
        <nav class="w-full top-0 sticky z-40 border-b topbar-blur backdrop-blur-md">
            <div class="flex items-center gap-3 px-4 sm:px-6 h-[68px]">
                <button class="w-11 h-11 inline-flex items-center justify-center rounded-full hover:bg-surface-container-low transition-colors lg:hidden flex-none" onclick="toggleSidebarMobile()" title="Abrir menú" aria-label="Abrir menú" aria-controls="sidebar" type="button">
                    <span class="material-symbols-outlined text-primary">menu</span>
                </button>
                <img src="../../img/LG-recortado.png" alt="DACHI" class="topbar-logo h-[42px] w-auto object-contain flex-none" />
                <span class="pd-topbar-title hidden sm:block"><?= pdEsc($pageTitle ?? '') ?></span>

                <div class="flex items-center gap-1 sm:gap-2 relative flex-none ml-auto">
                    <button class="relative w-11 h-11 inline-flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" onclick="toggleDarkMode()" title="Cambiar a modo oscuro o claro" aria-label="Cambiar a modo oscuro o claro" type="button">
                        <span class="material-symbols-outlined" id="darkModeIcon">dark_mode</span>
                    </button>

                    <div class="relative flex items-center flex-none">
                        <button class="relative w-11 h-11 inline-flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" onclick="toggleNotifications()" title="Avisos" aria-label="Ver avisos" aria-haspopup="true" aria-controls="notificationMenu" type="button">
                            <span class="material-symbols-outlined">notifications</span>
                            <span class="absolute -top-0.5 -right-0.5 min-w-[20px] h-[20px] px-1 rounded-full bg-error text-white text-[11px] font-bold flex items-center justify-center hidden" id="notificationDot">0</span>
                        </button>
                        <div class="user-menu absolute right-0 top-12 w-[22rem] max-w-[calc(100vw-2rem)] bg-white rounded-2xl border border-outline-variant/50 shadow-xl z-[200]" id="notificationMenu">
                            <div class="flex items-center justify-between gap-2 p-3 border-b border-outline-variant/30">
                                <p class="text-base font-bold text-on-surface">Avisos</p>
                                <button class="text-sm font-semibold text-primary hover:text-primary-dark" onclick="marcarTodasNotificaciones()" type="button">Marcar todos como vistos</button>
                            </div>
                            <div class="max-h-96 overflow-y-auto p-2 space-y-stack-sm" id="notificationList">
                                <p class="text-body-sm text-secondary p-4 text-center">Cargando...</p>
                            </div>
                        </div>
                    </div>

                    <span class="w-px h-8 bg-outline-muted mx-1 hidden sm:block"></span>

                    <div class="relative">
                        <button class="flex items-center gap-3 rounded-full pl-1 pr-1 sm:pr-3 py-1 hover:bg-surface-low transition-all" onclick="toggleUserMenu()" title="Mi cuenta" aria-label="Abrir menú de mi cuenta" aria-haspopup="true" aria-controls="userMenu" type="button">
                            <span class="w-10 h-10 rounded-full border-2 border-primary overflow-hidden flex items-center justify-center font-bold text-primary flex-none" data-foto-host><span><?= $producerUserInicial ?></span></span>
                            <span class="hidden md:block text-left leading-tight">
                                <span class="font-semibold text-sm text-on-surface block"><?= $producerUserName ?></span>
                                <small class="text-on-surface-variant text-xs">Productor</small>
                            </span>
                        </button>
                        <div class="user-menu absolute right-0 top-14 w-72 bg-white rounded-2xl border border-outline-variant/50 shadow-xl p-2 z-[200]" id="userMenu">
                            <div class="flex items-center gap-3 p-3 border-b border-outline-variant/30 mb-2">
                                <div class="w-12 h-12 rounded-full bg-primary-fixed overflow-hidden border border-outline-variant flex items-center justify-center font-bold text-primary flex-none" data-foto-host>
                                    <span><?= $producerUserInicial ?></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-on-surface truncate"><?= $producerUserName ?></p>
                                    <p class="text-xs text-on-surface-variant truncate"><?= $producerUserEmail ?></p>
                                </div>
                            </div>
                            <button class="w-full text-left px-3 py-3 rounded-lg hover:bg-surface-container-low text-base text-on-surface flex items-center gap-3" onclick="openProfileModal()">
                                <span class="material-symbols-outlined text-[20px] text-on-surface-variant">person</span>
                                Mis datos y finca
                            </button>
                            <button class="w-full text-left px-3 py-3 rounded-lg hover:bg-surface-container-low text-base text-on-surface flex items-center gap-3" onclick="openSettingsModal()">
                                <span class="material-symbols-outlined text-[20px] text-on-surface-variant">settings</span>
                                Configuración
                            </button>
                            <button class="w-full text-left px-3 py-3 rounded-lg hover:bg-surface-container-low text-base text-on-surface flex items-center gap-3" onclick="location.href='../../panel.php'">
                                <span class="material-symbols-outlined text-[20px] text-on-surface-variant">swap_horiz</span>
                                Cambiar de cuenta
                            </button>
                            <hr class="border-outline-variant/50 my-1" />
                            <a href="../../panel.php?logout=1" class="flex items-center gap-3 w-full text-left px-3 py-3 rounded-lg hover:bg-surface-container-low text-base text-error transition-all">
                                <span class="material-symbols-outlined text-[20px]">logout</span> Salir
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <nav class="pd-bottomnav" aria-label="Menú rápido">
            <a href="productor.php?accion=tablero" class="<?= $producerCurrentFile === 'tablero' ? 'is-on' : '' ?>"><span class="material-symbols-outlined">home</span>Inicio</a>
            <a href="productor.php?accion=productos" class="<?= $producerCurrentFile === 'productos' ? 'is-on' : '' ?>"><span class="material-symbols-outlined">inventory_2</span>Productos</a>
            <a href="productor.php?accion=nuevo_producto" class="pd-bn-add <?= $producerCurrentFile === 'nuevo_producto' ? 'is-on' : '' ?>"><span class="material-symbols-outlined">add</span>Agregar</a>
            <a href="pedidos.php" class="<?= $producerCurrentFile === 'pedidos' ? 'is-on' : '' ?>"><span class="material-symbols-outlined">shopping_bag</span>Pedidos<?php if ($pdPendientesNav > 0): ?><span class="pd-bn-dot"><?= $pdPendientesNav ?></span><?php endif; ?></a>
            <a href="pagos.php" class="<?= $producerCurrentFile === 'pagos' ? 'is-on' : '' ?>"><span class="material-symbols-outlined">account_balance_wallet</span>Dinero</a>
        </nav>

        <main class="p-6 lg:p-8" id="contenido" tabindex="-1">
