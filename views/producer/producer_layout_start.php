<?php
require_once __DIR__ . '/producer_panel_head.php';
$producerUserName = htmlspecialchars(trim((($contexto['usuario']['nombre'] ?? '') . ' ' . ($contexto['usuario']['apellido'] ?? ''))), ENT_QUOTES, 'UTF-8');
$producerUserEmail = htmlspecialchars($contexto['usuario']['correo'] ?? '', ENT_QUOTES, 'UTF-8');
$producerUserRole = 'Productor';
$producerUserInicial = strtoupper(mb_substr(trim(($contexto['usuario']['nombre'] ?? 'P')), 0, 1));
$producerSubmenu = null;
?>
<body class="min-h-screen" style="font-family:'DM Sans',system-ui,sans-serif;">
    <script>
if(localStorage.getItem('dachiProducerSidebarCollapsed')==='1')document.body.classList.add('sidebar-collapsed');
</script>
    <div class="fixed inset-0 bg-black/50 z-[60] hidden" id="sidebarOverlay" onclick="toggleSidebarMobile()"></div>

    <aside class="fixed left-0 top-0 h-full z-50 flex flex-col -translate-x-full lg:translate-x-0" id="sidebar" style="background:#11663C;">
        <div class="brand-area h-16 px-6 flex items-center justify-between border-b border-white/10 flex-none">
            <span class="brand-text text-xs font-semibold text-white/80 sidebar-label">Panel del Productor</span>
            <button class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-primary-container hover:text-on-primary-container transition-all text-white flex-none hidden lg:flex" onclick="toggleSidebarDesktop()" title="Colapsar menú" type="button">
                <span class="material-symbols-outlined" id="toggle-icon">left_panel_close</span>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto p-4 space-y-1">
            <a href="productor.php?accion=tablero" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 <?= $producerCurrentFile === 'tablero' ? 'active-pill' : '' ?>">
                <span class="material-symbols-outlined nav-icon transition-all group-hover:scale-105">dashboard</span>
                <span class="text-sm font-medium sidebar-label">Dashboard</span>
            </a>

            <div class="pt-2"><div class="border-t border-white/10"></div></div>

            <a href="productor.php?accion=nuevo_producto" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 <?= $producerCurrentFile === 'nuevo_producto' ? 'active-pill' : '' ?>">
                <span class="material-symbols-outlined nav-icon">add_box</span>
                <span class="text-sm font-medium sidebar-label">Agregar Producto</span>
            </a>
            <a href="productor.php?accion=productos" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 <?= $producerCurrentFile === 'productos' ? 'active-pill' : '' ?>">
                <span class="material-symbols-outlined nav-icon">inventory_2</span>
                <span class="text-sm font-medium sidebar-label">Mis Productos</span>
            </a>
            <a href="pedidos.php" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 <?= $producerCurrentFile === 'pedidos' ? 'active-pill' : '' ?>">
                <span class="material-symbols-outlined nav-icon">shopping_cart</span>
                <span class="text-sm font-medium sidebar-label">Gestión de Pedidos</span>
            </a>

            <div class="pt-2"><div class="border-t border-white/10"></div></div>

            <a href="pagos.php" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 <?= $producerCurrentFile === 'pagos' ? 'active-pill' : '' ?>">
                <span class="material-symbols-outlined nav-icon">payments</span>
                <span class="text-sm font-medium sidebar-label">Pagos y Comisiones</span>
            </a>
            <a href="reclamos.php" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 <?= $producerCurrentFile === 'reclamos' ? 'active-pill' : '' ?>">
                <span class="material-symbols-outlined nav-icon">star</span>
                <span class="text-sm font-medium sidebar-label">Calificaciones y Reclamos</span>
            </a>
        </nav>

        <div class="sidebar-footer p-4 border-t border-white/10">
            <a href="../../panel.php?logout=1" class="flex items-center gap-4 p-3 rounded-xl text-white/80 transition-all hover:translate-x-0.5 hover:bg-error-container/40" title="Cerrar sesión">
                <span class="material-symbols-outlined nav-icon">logout</span>
                <span class="text-sm font-medium sidebar-label">Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <div id="main-content" class="min-h-screen transition-all duration-300">
        <nav class="bg-surface/80 backdrop-blur-md w-full top-0 sticky z-40 border-b border-outline-variant shadow-sm topbar-blur">
            <div class="flex items-center gap-3 px-6 h-[72px]">
                <div class="flex items-center gap-4 flex-none">
                    <button class="w-10 h-10 inline-flex items-center justify-center rounded-full hover:bg-surface-container-low transition-colors lg:hidden flex-none" onclick="toggleSidebarMobile()" title="Abrir menú" type="button">
                        <span class="material-symbols-outlined text-primary">menu</span>
                    </button>
                    <img src="../../img/LG-recortado.png" alt="DACHI" class="topbar-logo h-[46px] w-auto object-contain flex-none" />
                </div>

                <div class="relative flex-1 max-w-2xl mx-auto hidden md:block">
                    <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline z-10">search</span>
                    <input type="search" placeholder="Buscar en el panel..."
                        class="w-full h-11 pl-12 pr-4 rounded-full border border-transparent bg-surface-low focus:border-primary focus:bg-surface-lowest text-sm transition-all outline-none focus:ring-2 focus:ring-primary/20" />
                </div>

                <div class="flex items-center gap-1 sm:gap-2 relative flex-none">
                    <button class="relative w-10 h-10 inline-flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" onclick="toggleDarkMode()" title="Modo oscuro" type="button">
                        <span class="material-symbols-outlined" id="darkModeIcon">dark_mode</span>
                    </button>

                    <button class="relative w-10 h-10 inline-flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" title="Configuración" type="button">
                        <span class="material-symbols-outlined cursor-pointer" onclick="openSettingsModal()">settings</span>
                    </button>

                    <div class="relative flex items-center flex-none">
                        <button class="relative w-10 h-10 inline-flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" onclick="toggleNotifications()" title="Notificaciones" type="button">
                            <span class="material-symbols-outlined">notifications</span>
                            <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-error text-white text-[10px] font-bold flex items-center justify-center hidden" id="notificationDot">0</span>
                        </button>
                        <div class="user-menu absolute right-0 top-12 w-[22rem] bg-white rounded-2xl border border-outline-variant/50 shadow-xl z-[200]" id="notificationMenu">
                            <div class="flex items-center justify-between gap-2 p-3 border-b border-outline-variant/30">
                                <p class="text-sm font-semibold text-on-surface">Notificaciones</p>
                                <button class="text-xs font-semibold text-primary hover:text-primary-dark" onclick="marcarTodasNotificaciones()" type="button">Marcar todas como leídas</button>
                            </div>
                            <div class="max-h-96 overflow-y-auto p-2 space-y-stack-sm" id="notificationList">
                                <p class="text-body-sm text-secondary p-4 text-center">Cargando...</p>
                            </div>
                        </div>
                    </div>

                    <span class="w-px h-8 bg-outline-muted mx-2 hidden sm:block"></span>

                    <div class="hidden md:block text-right mr-1">
                        <span class="font-semibold text-sm text-on-surface block"><?= $producerUserName ?></span>
                        <small class="text-on-surface-variant text-xs">Productor</small>
                    </div>

                    <div class="relative">
                        <button class="w-10 h-10 rounded-full border-2 border-primary overflow-hidden flex items-center justify-center font-bold text-primary cursor-pointer" data-foto-host onclick="toggleUserMenu()" title="Abrir perfil" type="button">
                            <span><?= $producerUserInicial ?></span>
                        </button>
                        <div class="user-menu absolute right-0 top-12 w-72 bg-white rounded-2xl border border-outline-variant/50 shadow-xl p-2 z-[200]" id="userMenu">
                            <div class="flex items-center gap-3 p-3 border-b border-outline-variant/30 mb-2">
                                <div class="w-12 h-12 rounded-full bg-primary-fixed overflow-hidden border border-outline-variant flex items-center justify-center font-bold text-primary flex-none" data-foto-host>
                                    <span><?= $producerUserInicial ?></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-on-surface truncate"><?= $producerUserName ?></p>
                                    <p class="text-xs text-on-surface-variant truncate"><?= $producerUserEmail ?></p>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-primary/10 text-primary text-[10px] font-bold uppercase tracking-wide">PRODUCTOR</span>
                                </div>
                            </div>
                            <button class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-sm text-on-surface flex items-center gap-3" onclick="location.href='../../panel.php'">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">swap_horiz</span>
                                Cambiar Cuenta
                            </button>
                            <button class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-sm text-on-surface flex items-center gap-3" onclick="openSettingsModal()">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">tune</span>
                                Configuración
                            </button>
                            <button class="w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-sm text-on-surface flex items-center gap-3" onclick="openProfileModal()">
                                <span class="material-symbols-outlined text-[18px] text-on-surface-variant">person</span>
                                Editar Perfil
                            </button>
                            <hr class="border-outline-variant/50 my-1" />
                            <a href="../../panel.php?logout=1" class="flex items-center gap-3 w-full text-left px-3 py-2 rounded-lg hover:bg-surface-container-low text-sm text-error transition-all">
                                <span class="material-symbols-outlined text-[18px]">logout</span> Cerrar Sesión
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>

        <main class="p-6 lg:p-8">
