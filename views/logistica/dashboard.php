<?php
/** @var array $usuarioActual */
/** @var bool $darkMode */
/** @var string $fontSize */
/** @var array $fontSizesPx */
/** @var int $notificationCount */
/** @var array $pedidos */
?>
<!DOCTYPE html>
<html class="light<?= $darkMode ? ' dark' : '' ?>" lang="es" style="font-size:<?= $fontSizesPx[$fontSize] ?>">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Panel de Logística</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script id="tailwind-config">
        try {
            tailwind.config = {
                darkMode: "class",
                theme: {
                    extend: {
                        "colors": {
                            "primary": "#11663c", "primary-container": "#0b4a2b", "on-primary-container": "#83b691",
                            "primary-fixed": "#e8f3ec", "primary-fixed-dim": "#dcebe1", "on-primary-fixed": "#18231d",
                            "on-primary-fixed-variant": "#3d4a42", "secondary": "#8a5300", "secondary-container": "#ffc641",
                            "on-secondary-container": "#4a3a00", "secondary-fixed": "#ffdfa0", "secondary-fixed-dim": "#f6be39",
                            "on-secondary-fixed": "#261a00", "tertiary": "#491a21", "tertiary-container": "#642f36",
                            "on-tertiary-container": "#e0979f", "surface": "#f7faf5",
                            "surface-dim": "#d8dbd6", "surface-bright": "#f7faf5", "surface-container-lowest": "#ffffff",
                            "surface-container-low": "#f1f4f0", "surface-container": "#ecefea", "surface-container-high": "#e6e9e4",
                            "surface-container-highest": "#e0e3df", "on-surface": "#191c1a", "on-surface-variant": "#414942",
                            "outline": "#717971", "outline-variant": "#c1c9bf", "background": "#f7faf5", "on-background": "#191c1a",
                            "error": "#ba1a1a", "error-container": "#ffdad6", "on-error": "#ffffff"
                        },
                        "borderRadius": { "DEFAULT": "0.25rem", "lg": "0.5rem", "xl": "0.75rem", "2xl": "1rem", "3xl": "1.5rem", "full": "9999px" },
                        "spacing": { "stack-sm": "8px", "stack-md": "16px", "margin-mobile": "16px", "stack-lg": "32px", "stack-xl": "64px", "container-max": "1280px", "gutter": "24px", "base": "8px", "margin-desktop": "48px" },
                            "fontFamily": { "headline-sm": ["Outfit"], "label-md": ["DM Sans"], "display-lg-mobile": ["Outfit"], "body-lg": ["DM Sans"], "headline-md": ["Outfit"], "display-lg": ["Outfit"], "body-md": ["DM Sans"], "label-sm": ["DM Sans"] },
                        "fontSize": { "headline-sm": ["24px", { "lineHeight": "32px", "fontWeight": "600" }], "label-md": ["14px", { "lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "600" }], "display-lg-mobile": ["40px", { "lineHeight": "48px", "letterSpacing": "-0.01em", "fontWeight": "700" }], "body-lg": ["18px", { "lineHeight": "28px", "fontWeight": "400" }], "headline-md": ["32px", { "lineHeight": "40px", "fontWeight": "600" }], "display-lg": ["56px", { "lineHeight": "64px", "letterSpacing": "-0.02em", "fontWeight": "700" }], "body-md": ["16px", { "lineHeight": "24px", "fontWeight": "400" }], "label-sm": ["12px", { "lineHeight": "16px", "fontWeight": "500" }] }
                    }
                }
            }
        } catch (_e) { }
    </script>
    <link href="css/sky.css" rel="stylesheet" />
    <style>
        html.dark body { background-color: #10140f !important; color: #e5e9e2 !important; }
        html.dark .glass-card { background: #1a1f18 !important; border-color: rgba(255,255,255,0.08) !important; }
        html.dark .text-on-surface { color: #e5e9e2 !important; }
        html.dark .text-on-surface-variant { color: #a7b0a4 !important; }
        html.dark .bg-surface-container-low,
        html.dark .bg-surface-container,
        html.dark .bg-surface-container-high,
        html.dark .bg-surface-container-lowest,
        html.dark .bg-white { background-color: #1c211b !important; }
        html.dark input,
        html.dark textarea,
        html.dark select { background-color: #20261f !important; color: #e5e9e2 !important; border-color: rgba(148,158,143,0.2) !important; }
        html.dark .border-outline-variant\/20,
        html.dark .border-outline-variant\/30,
        html.dark .border-outline-variant\/40,
        html.dark .border-outline-variant\/50 { border-color: rgba(148,158,143,0.15) !important; }
        html.dark .hover\:bg-surface-container-low:hover { background-color: #262c24 !important; }
        html.dark ::-webkit-scrollbar-thumb { background: #33513e !important; }
        html.dark #sidebarNav .nav-item { color: rgba(255,255,255,0.82) !important; }
        html.dark .bg-surface\/60 { background-color: rgba(16,20,15,0.75) !important; }
        html.dark .text-primary { color: #9ed3ac !important; }
        html.dark .text-primary\/60,
        html.dark .text-primary\/50 { color: rgba(158,211,172,0.6) !important; }
        html.dark .bg-primary\/10 { background-color: rgba(158,211,172,0.12) !important; }
        html.dark .bg-outline-variant\/30,
        html.dark .bg-outline-variant\/50 { background-color: rgba(148,158,143,0.15) !important; }
        html.dark .bg-outline-variant { background-color: #4a544c !important; }
    </style>
    <link href="css/dachi-productor.css?v=20261210a" rel="stylesheet" />
    <link href="css/dachi-logistica.css?v=20261212d" rel="stylesheet" />
    <?= Csrf::head('') ?>
</head>
<body class="min-h-screen pd-body">
    <a href="#contenido" class="pd-saltar">Saltar al contenido</a>
    <script>if (localStorage.getItem('dachiLogisticaSidebarCollapsed') === '1') document.body.classList.add('sidebar-collapsed');</script>
    <div class="fixed inset-0 bg-black/50 z-[60] hidden" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    <aside class="fixed left-0 top-0 h-full z-[70] -translate-x-full lg:translate-x-0 flex flex-col" id="sidebar">
        <div class="brand-area px-5 flex items-center justify-between border-b border-white/10 flex-none">
            <span class="brand-text sidebar-label text-sm font-bold text-white">Mi logística en DACHI</span>
            <button class="w-10 h-10 flex items-center justify-center rounded-full hover:bg-white/10 transition-all text-white flex-none hidden lg:flex" onclick="toggleSidebarCollapse()" title="Achicar o agrandar el menú" aria-label="Achicar o agrandar el menú" type="button">
                <span class="material-symbols-outlined" id="toggle-icon">left_panel_close</span>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto" id="sidebarNav" aria-label="Menú de logística">
            <p class="pd-nav-sec sidebar-label">Operación</p>
        </nav>
        <div class="sidebar-footer p-4 border-t border-white/10">
            <a href="logistica.php?logout=1" class="nav-item flex items-center gap-4 p-3 rounded-xl text-white/85 transition-all" title="Salir de mi cuenta">
                <span class="material-symbols-outlined nav-icon">logout</span>
                <span class="sidebar-label">Salir</span>
            </a>
        </div>
    </aside>
    <div id="main-content" class="min-h-screen transition-all duration-300">
        <nav class="w-full top-0 sticky z-40 border-b topbar-blur backdrop-blur-md">
            <div class="flex items-center gap-3 px-4 sm:px-6 h-[68px]">
                <button class="w-11 h-11 inline-flex items-center justify-center rounded-full hover:bg-surface-container-low transition-colors lg:hidden flex-none" onclick="toggleSidebar()" title="Abrir menú" aria-label="Abrir menú" aria-controls="sidebar" type="button">
                    <span class="material-symbols-outlined text-primary">menu</span>
                </button>
                <img alt="DACHI" class="topbar-logo h-[42px] w-auto object-contain flex-none" src="img/LG-recortado.png" />
                <span class="pd-topbar-title hidden sm:block" id="navPageTitle"></span>
                <div class="flex-1"></div>

            <div class="flex items-center gap-2 sm:gap-3 flex-none">
                <button class="w-11 h-11 flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" onclick="toggleDarkModeQuick()" title="Modo oscuro" aria-label="Cambiar a modo oscuro o claro" type="button">
                    <span class="material-symbols-outlined" id="darkModeIcon"><?= $darkMode ? 'light_mode' : 'dark_mode' ?></span>
                </button>

                <div class="relative">
                    <button class="relative w-11 h-11 inline-flex items-center justify-center rounded-full text-muted hover:bg-surface-low hover:text-primary transition-all" id="notificationButton" onclick="toggleNotificationMenu()" title="Avisos" aria-label="Ver avisos" aria-haspopup="true" aria-controls="notificationMenu" type="button">
                        <span class="material-symbols-outlined">notifications</span>
                        <?php if ($notificationCount > 0): ?>
                        <span class="absolute -top-1.5 -right-1.5 min-w-[20px] h-5 bg-error text-white text-[10px] font-bold flex items-center justify-center rounded-full px-1 ring-2 ring-surface"><?= $notificationCount ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="user-menu absolute right-0 top-14 w-80 bg-white dark:bg-surface-container-highest rounded-3xl border border-outline-variant/30 shadow-2xl p-4 z-[200]" id="notificationMenu">
                        <div class="flex justify-between items-center mb-4 pb-2 border-b border-outline-variant/30">
                            <h4 class="font-bold text-primary">Notificaciones</h4>
                            <span class="text-[10px] bg-primary/10 text-primary px-2 py-0.5 rounded-full font-bold" id="notifCountTag"><?= $notificationCount ?> NUEVAS</span>
                        </div>
                        <div class="space-y-3" id="notificationList">
                            <!-- Populado por JS -->
                        </div>
                    </div>
                </div>

                <div class="h-8 w-[1px] bg-outline-variant/30 mx-1 hidden sm:block"></div>

                <div class="relative">
                    <button class="flex items-center gap-3 rounded-full pl-1 pr-1 sm:pr-3 py-1 hover:bg-surface-low transition-all group" id="userAvatarBtn" onclick="toggleUserMenu()" title="Mi cuenta" aria-label="Abrir menú de mi cuenta" aria-haspopup="true" aria-controls="userMenu" type="button">
                        <span class="hidden sm:block text-right leading-tight">
                            <span class="text-[14px] font-bold text-on-surface block" id="panelUserName"><?= htmlspecialchars($usuarioActual['nombre'] ?? '') ?></span>
                            <small class="text-[11px] text-on-surface-variant font-medium uppercase tracking-wider">Logístico</small>
                        </span>
                        <span class="w-10 h-10 rounded-full border-2 border-primary bg-primary-fixed/20 flex items-center justify-center overflow-hidden transition-transform group-hover:scale-105">
                            <span class="avatar-initial font-bold text-primary text-[16px]"><?= strtoupper(substr($usuarioActual['nombre'] ?? '', 0, 1)) ?></span>
                        </span>
                    </button>
                    <div class="user-menu absolute right-0 top-14 w-72 bg-white dark:bg-surface-container-highest rounded-[32px] border border-outline-variant/30 shadow-2xl p-6 z-[200]" id="userMenu">
                        <div class="flex items-center gap-4 mb-6">
                            <div class="w-14 h-14 rounded-2xl bg-primary flex items-center justify-center text-white">
                                <span class="avatar-initial font-bold text-[24px]"><?= strtoupper(substr($usuarioActual['nombre'] ?? '', 0, 1)) ?></span>
                            </div>
                            <div>
                                <p class="font-bold text-on-surface" id="userMenuName"><?= htmlspecialchars(trim(($usuarioActual['nombre'] ?? '') . ' ' . ($usuarioActual['apellido'] ?? ''))) ?></p>
                                <p class="text-[12px] text-on-surface-variant truncate w-40" id="userMenuEmail"><?= htmlspecialchars($usuarioActual['correo'] ?? '') ?></p>
                            </div>
                        </div>
                        <div class="space-y-1">
                            <button class="w-full text-left px-4 py-3 rounded-2xl hover:bg-surface-container-low flex items-center gap-3 transition-colors text-[14px] font-medium" onclick="location.href='logistica.php?logout=1'">
                                <span class="material-symbols-outlined text-on-surface-variant">swap_horiz</span> Cambiar Cuenta
                            </button>
                            <button class="w-full text-left px-4 py-3 rounded-2xl hover:bg-surface-container-low flex items-center gap-3 transition-colors text-[14px] font-medium" onclick="openProfileModal()">
                                <span class="material-symbols-outlined text-on-surface-variant">person_edit</span> Editar Perfil
                            </button>
                            <button class="w-full text-left px-4 py-3 rounded-2xl hover:bg-surface-container-low flex items-center gap-3 transition-colors text-[14px] font-medium" onclick="openSettingsModal()">
                                <span class="material-symbols-outlined text-on-surface-variant">settings</span> Configuración
                            </button>
                            <div class="h-[1px] bg-outline-variant/30 my-3"></div>
                            <a class="w-full text-left px-4 py-3 rounded-2xl hover:bg-error-container/20 text-error flex items-center gap-3 transition-colors text-[14px] font-bold" href="logistica.php?logout=1">
                                <span class="material-symbols-outlined">logout</span> Salir
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
        <main class="p-6 lg:p-8" id="contenido" tabindex="-1">
            <header class="pd-head">
                <div>
                    <span class="pd-head-kicker"><span class="material-symbols-outlined" aria-hidden="true">local_shipping</span>Panel de logística</span>
                    <h1 id="panelTitle">Resumen general</h1>
                    <p id="roleSubtitle">Pedidos, entregas y zonas en un solo lugar.</p>
                </div>
            </header>

            <!-- DASHBOARD -->
            <section class="space-y-10" id="sec-dashboard">
                <!-- BLOQUE BANNER RESUMEN -->
                <div class="pd-hero logistica-hero relative overflow-hidden">
                    <div class="absolute -right-10 -top-10 w-52 h-52 rounded-full bg-white/5"></div>
                    <div class="absolute right-16 bottom-[-40px] w-32 h-32 rounded-full bg-secondary/20"></div>
                    <div class="relative flex flex-col sm:flex-row sm:items-end justify-between gap-6">
                        <div>
                            <p class="pd-hero-kicker" id="bannerFecha">—</p>
                            <h1>Hola, <?= htmlspecialchars($usuarioActual['nombre'] ?? 'Logístico') ?></h1>
                            <p class="pd-hero-sub" id="bannerResumen">Cargando resumen del día...</p>
                        </div>
                        <div class="logistica-hero-metrics flex gap-8">
                            <div class="text-center sm:text-right">
                                <p class="logistica-hero-label text-[10px] font-bold uppercase tracking-widest">Valor activo</p>
                                <p class="logistica-hero-metric font-bold text-[24px]" id="bannerValorActivo">$0.00</p>
                            </div>
                            <div class="text-center sm:text-right">
                                <p class="logistica-hero-label text-[10px] font-bold uppercase tracking-widest">Total pedidos</p>
                                <p class="logistica-hero-metric font-bold text-[24px]" id="bannerTotalPedidos">0</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BLOQUE KPIS -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="glass-card logistica-kpi p-6">
                        <div class="logistica-kpi-icon bg-secondary-fixed/30 flex items-center justify-center text-secondary"><span class="material-symbols-outlined text-[26px]">local_shipping</span></div>
                        <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">En Ruta</p>
                        <h2 class="text-[32px] font-bold text-primary leading-none mb-1" id="kpiEnRuta">0</h2>
                        <p class="text-[11px] text-on-surface-variant" id="kpiEnRutaCaption">Sin pedidos en tránsito.</p>
                    </div>
                    <div class="glass-card logistica-kpi p-6">
                        <div class="logistica-kpi-icon bg-primary-container/10 flex items-center justify-center text-primary"><span class="material-symbols-outlined text-[26px]">pending_actions</span></div>
                        <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Pendientes</p>
                        <h2 class="text-[32px] font-bold text-primary leading-none mb-1" id="kpiPendientesLog">0</h2>
                        <p class="text-[11px] text-on-surface-variant" id="kpiPendientesCaption">Al día.</p>
                    </div>
                    <div class="glass-card logistica-kpi p-6">
                        <div class="logistica-kpi-icon bg-tertiary-fixed/30 flex items-center justify-center text-tertiary"><span class="material-symbols-outlined text-[26px]">task_alt</span></div>
                        <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Entregados Hoy</p>
                        <h2 class="text-[32px] font-bold text-primary leading-none mb-1" id="kpiEntregadosHoy">0</h2>
                        <p class="text-[11px] text-on-surface-variant" id="kpiEntregadosCaption">Nada entregado aún hoy.</p>
                    </div>
                    <div class="glass-card logistica-kpi p-6">
                        <div class="logistica-kpi-icon bg-error-container/30 flex items-center justify-center text-error"><span class="material-symbols-outlined text-[26px]">cancel</span></div>
                        <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Cancelados</p>
                        <h2 class="text-[32px] font-bold text-primary leading-none mb-1" id="kpiCancelados">0</h2>
                        <p class="text-[11px] text-on-surface-variant" id="kpiCanceladosCaption">Sin cancelaciones.</p>
                    </div>
                </div>

                <!-- BLOQUE DISTRIBUCION Y ZONAS -->
                <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
                    <div class="glass-card rounded-[40px] p-8 shadow-sm border border-outline-variant/20 lg:col-span-3">
                        <h3 class="font-headline-sm text-primary text-[18px] mb-6">Distribución de Pedidos por Estado</h3>
                        <div class="space-y-5" id="distribucionEstados"></div>
                    </div>
                    <div class="glass-card rounded-[40px] p-8 shadow-sm border border-outline-variant/20 lg:col-span-2">
                        <h3 class="font-headline-sm text-primary text-[18px] mb-6">Pedidos por Zona</h3>
                        <div class="space-y-4" id="distribucionZonas"></div>
                    </div>
                </div>

                <div class="glass-card rounded-[40px] shadow-sm overflow-hidden border border-outline-variant/20">
                    <div class="p-8 flex justify-between items-center border-b border-outline-variant/10">
                        <h3 class="font-headline-sm text-primary">Pedidos Recientes</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="logistica-table w-full text-left">
                            <thead class="bg-surface-container-low/50">
                                <tr class="text-[11px] font-bold uppercase tracking-widest text-on-surface-variant">
                                    <th class="px-8 py-5">ID Pedido</th><th class="px-8 py-5">Cliente</th><th class="px-8 py-5">Estado</th><th class="px-8 py-5">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/10" id="recentOrdersBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- LOGISTICA -->
            <section class="space-y-8 hidden" id="sec-logistica-admin">
                <div class="flex flex-col sm:flex-row justify-between sm:items-end gap-3">
                    <h3 class="font-headline-sm text-primary text-[24px]">Tablero de Entregas</h3>
                    <p class="text-[13px] text-on-surface-variant">Haz clic en un pedido para ver el detalle y cambiar su estado.</p>
                </div>

                <!-- BLOQUE FRANJA DE ESTADISTICAS RAPIDAS -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Total Pedidos</p>
                        <p class="text-[24px] font-bold text-primary" id="statTotalPedidos">0</p>
                    </div>
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Valor Total</p>
                        <p class="text-[24px] font-bold text-primary" id="statValorTotal">$0.00</p>
                    </div>
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Activos</p>
                        <p class="text-[24px] font-bold text-secondary" id="statActivos">0</p>
                    </div>
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Completados</p>
                        <p class="text-[24px] font-bold text-primary" id="statCompletados">0</p>
                    </div>
                </div>

                <!-- BLOQUE TABLERO KANBAN -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 px-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-outline-variant"></span>
                            <h4 class="font-bold text-on-surface-variant text-[12px] uppercase tracking-widest">Pendiente</h4>
                            <span class="text-[11px] font-bold text-on-surface-variant bg-surface-container-high px-2 py-0.5 rounded-full ml-auto" id="countPendiente">0</span>
                        </div>
                        <div class="space-y-4 min-h-[80px]" id="kanbanPendiente"></div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 px-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-outline-variant"></span>
                            <h4 class="font-bold text-on-surface-variant text-[12px] uppercase tracking-widest">En Preparación</h4>
                            <span class="text-[11px] font-bold text-on-surface-variant bg-surface-container-high px-2 py-0.5 rounded-full ml-auto" id="countPreparacion">0</span>
                        </div>
                        <div class="space-y-4 min-h-[80px]" id="kanbanPreparacion"></div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 px-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-secondary"></span>
                            <h4 class="font-bold text-on-surface-variant text-[12px] uppercase tracking-widest">En Tránsito</h4>
                            <span class="text-[11px] font-bold text-secondary bg-secondary/10 px-2 py-0.5 rounded-full ml-auto" id="countTransito">0</span>
                        </div>
                        <div class="space-y-4 min-h-[80px]" id="kanbanTransito"></div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-center gap-2 px-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
                            <h4 class="font-bold text-on-surface-variant text-[12px] uppercase tracking-widest">Entregado</h4>
                            <span class="text-[11px] font-bold text-primary bg-primary/10 px-2 py-0.5 rounded-full ml-auto" id="countEntregado">0</span>
                        </div>
                        <div class="space-y-4 min-h-[80px]" id="kanbanEntregado"></div>
                    </div>
                </div>

            </section>

            <!-- MIS ENTREGAS -->
            <section class="space-y-8 hidden" id="sec-mis-entregas">
                <div class="flex flex-col sm:flex-row justify-between sm:items-end gap-3">
                    <h3 class="font-headline-sm text-primary text-[24px]">Historial de Entregas</h3>
                    <p class="text-[13px] text-on-surface-variant">Pedidos entregados y cancelados, con su fecha de entrega.</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Total</p>
                        <p class="text-[24px] font-bold text-primary" id="meStatTotal">0</p>
                    </div>
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Entregados</p>
                        <p class="text-[24px] font-bold text-primary" id="meStatEntregados">0</p>
                    </div>
                    <div class="glass-card rounded-3xl p-5 border border-outline-variant/20">
                        <p class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest mb-1">Cancelados</p>
                        <p class="text-[24px] font-bold text-error" id="meStatCancelados">0</p>
                    </div>
                </div>

                <div class="glass-card rounded-[32px] p-6 border border-outline-variant/20 flex flex-col md:flex-row gap-4 md:items-center">
                    <div class="flex gap-2" id="meFiltroEstado">
                        <button class="me-filtro-btn px-4 py-2 rounded-2xl text-[12px] font-bold uppercase tracking-wide bg-primary text-white" data-filtro="todos" onclick="filtrarMisEntregas('todos', this)" type="button">Todos</button>
                        <button class="me-filtro-btn px-4 py-2 rounded-2xl text-[12px] font-bold uppercase tracking-wide bg-surface-container-high text-on-surface-variant" data-filtro="entregado" onclick="filtrarMisEntregas('entregado', this)" type="button">Entregados</button>
                        <button class="me-filtro-btn px-4 py-2 rounded-2xl text-[12px] font-bold uppercase tracking-wide bg-surface-container-high text-on-surface-variant" data-filtro="cancelado" onclick="filtrarMisEntregas('cancelado', this)" type="button">Cancelados</button>
                    </div>
                    <div class="relative flex-1">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-outline text-[20px]">search</span>
                        <input class="w-full h-11 pl-11 pr-4 rounded-2xl border border-outline-variant/40 bg-surface-container-low/50 focus:ring-2 focus:ring-primary outline-none text-[13px]" id="meBuscar" oninput="filtrarMisEntregas(null, null)" placeholder="Buscar por cliente o número de pedido..." type="search" />
                    </div>
                </div>

                <div class="glass-card rounded-[40px] shadow-sm overflow-hidden border border-outline-variant/20">
                    <div class="overflow-x-auto">
                        <table class="logistica-table w-full text-left">
                            <thead class="bg-surface-container-low/50">
                                <tr class="text-[11px] font-bold uppercase tracking-widest text-on-surface-variant">
                                    <th class="px-8 py-5">ID Pedido</th><th class="px-8 py-5">Cliente</th><th class="px-8 py-5">Zona</th><th class="px-8 py-5">Estado</th><th class="px-8 py-5">Fecha de Entrega</th><th class="px-8 py-5 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-outline-variant/10" id="misEntregasBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- ZONAS DE COBERTURA -->
            <section class="space-y-8 hidden" id="sec-zonas-cobertura">
                <div class="flex flex-col sm:flex-row justify-between sm:items-end gap-3">
                    <h3 class="font-headline-sm text-primary text-[24px]">Zonas de Cobertura</h3>
                    <p class="text-[13px] text-on-surface-variant">Volumen de pedidos por zona, ordenado de mayor a menor.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6" id="zonasCoberturaGrid"></div>
            </section>

            <nav class="pd-bottomnav" aria-label="Menú rápido">
                <a href="#" onclick="showSection('sec-dashboard', this, false); return false" data-section="sec-dashboard" class="is-on">
                    <span class="material-symbols-outlined">grid_view</span><span>Inicio</span>
                </a>
                <a href="#" onclick="showSection('sec-logistica-admin', this, false); return false" data-section="sec-logistica-admin">
                    <span class="material-symbols-outlined">local_shipping</span><span>Logística</span>
                </a>
                <a href="#" onclick="showSection('sec-mis-entregas', this, false); return false" data-section="sec-mis-entregas">
                    <span class="material-symbols-outlined">task_alt</span><span>Entregas</span>
                </a>
                <a href="#" onclick="showSection('sec-zonas-cobertura', this, false); return false" data-section="sec-zonas-cobertura">
                    <span class="material-symbols-outlined">map</span><span>Zonas</span>
                </a>
                <a href="#" onclick="openSettingsModal(); return false">
                    <span class="material-symbols-outlined">settings</span><span>Ajustes</span>
                </a>
            </nav>
        </main>
    </div>

    <!-- MODAL DETALLE DE PEDIDO -->
    <div class="fixed inset-0 bg-primary/60 backdrop-blur-md z-[300] hidden items-center justify-center p-6" id="pedidoModal">
        <div class="bg-white dark:bg-surface-container-highest rounded-[40px] w-full max-w-2xl max-h-[90vh] overflow-y-auto custom-scrollbar p-10 shadow-2xl">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest">Detalle del Pedido</p>
                    <h3 class="font-headline-sm text-primary text-[32px]" id="pedidoModalTitulo">#0</h3>
                </div>
                <button class="w-12 h-12 rounded-2xl hover:bg-surface-container-high transition-colors" onclick="cerrarDetallePedido()" type="button"><span class="material-symbols-outlined">close</span></button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
                <div class="p-5 rounded-3xl bg-surface-container-low/50 min-w-0">
                    <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-2">Cliente</p>
                    <p class="font-bold text-on-surface break-words" id="pedidoModalCliente">—</p>
                    <p class="text-[13px] text-on-surface-variant break-words" id="pedidoModalCorreo">—</p>
                    <p class="text-[13px] text-on-surface-variant break-words" id="pedidoModalTelefono">—</p>
                </div>
                <div class="p-5 rounded-3xl bg-surface-container-low/50 min-w-0">
                    <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-2">Dirección de Entrega</p>
                    <p class="text-[13px] text-on-surface break-words" id="pedidoModalDireccion">—</p>
                </div>
                <div class="p-5 rounded-3xl bg-surface-container-low/50 min-w-0">
                    <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-2">Método de Pago</p>
                    <p class="text-[13px] text-on-surface break-words" id="pedidoModalPago">—</p>
                </div>
                <div class="p-5 rounded-3xl bg-surface-container-low/50 min-w-0">
                    <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-2">Fecha del Pedido</p>
                    <p class="text-[13px] text-on-surface break-words" id="pedidoModalFecha">—</p>
                </div>
            </div>

            <p class="text-[11px] font-bold text-on-surface-variant uppercase tracking-widest mb-3">Productos</p>
            <div class="rounded-3xl border border-outline-variant/20 overflow-hidden mb-6">
                <table class="logistica-table w-full text-left text-[13px]">
                    <thead class="bg-surface-container-low/50">
                        <tr class="text-[10px] font-bold uppercase tracking-widest text-on-surface-variant">
                            <th class="px-5 py-3">Producto</th><th class="px-5 py-3">Cant.</th><th class="px-5 py-3">Precio</th><th class="px-5 py-3 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/10" id="pedidoModalItems"></tbody>
                </table>
            </div>

            <div class="flex justify-between items-center mb-8 px-2">
                <p class="font-bold text-on-surface-variant uppercase text-[12px] tracking-widest">Total</p>
                <p class="font-bold text-primary text-[24px]" id="pedidoModalTotal">$0.00</p>
            </div>

            <div class="space-y-3">
                <label class="text-[12px] font-bold text-on-surface-variant uppercase ml-2">Estado del Pedido</label>
                <select class="w-full px-5 py-4 rounded-3xl border border-outline-variant/40 bg-surface-container-low/30 focus:ring-2 focus:ring-primary outline-none font-bold text-primary" id="pedidoModalEstado">
                    <option value="pendiente">Pendiente</option>
                    <option value="en_preparacion">En Preparación</option>
                    <option value="en_transito">En Tránsito</option>
                    <option value="entregado">Entregado</option>
                    <option value="cancelado">Cancelado</option>
                </select>
                <button class="w-full py-5 bg-primary text-white rounded-[32px] font-bold shadow-xl hover:shadow-2xl transition-all" onclick="guardarEstadoPedido()" type="button">GUARDAR CAMBIO DE ESTADO</button>
            </div>
        </div>
    </div>

    <!-- MODAL PERFIL -->
    <div class="fixed inset-0 bg-primary/60 backdrop-blur-md z-[300] hidden items-center justify-center p-6" id="profileModal">
        <div class="bg-white rounded-[40px] w-full max-w-xl p-10 shadow-2xl">
            <div class="flex justify-between items-center mb-8">
                <h3 class="font-headline-sm text-primary text-[32px]">Editar Perfil</h3>
                <button class="w-12 h-12 rounded-2xl hover:bg-surface-container-high transition-colors" onclick="closeProfileModal()"><span class="material-symbols-outlined">close</span></button>
            </div>
            <form class="space-y-6" id="profileForm">
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-on-surface-variant uppercase ml-2">Nombre</label>
                        <input class="w-full px-5 py-4 rounded-3xl border border-outline-variant/40 bg-surface-container-low/30 focus:ring-2 focus:ring-primary outline-none" id="profileNombre" required type="text" value="<?= htmlspecialchars($usuarioActual['nombre'] ?? '') ?>" />
                    </div>
                    <div class="space-y-2">
                        <label class="text-[12px] font-bold text-on-surface-variant uppercase ml-2">Apellido</label>
                        <input class="w-full px-5 py-4 rounded-3xl border border-outline-variant/40 bg-surface-container-low/30 focus:ring-2 focus:ring-primary outline-none" id="profileApellido" type="text" value="<?= htmlspecialchars($usuarioActual['apellido'] ?? '') ?>" />
                    </div>
                </div>
                <div class="space-y-2">
                    <label class="text-[12px] font-bold text-on-surface-variant uppercase ml-2">Teléfono</label>
                    <input class="w-full px-5 py-4 rounded-3xl border border-outline-variant/40 bg-surface-container-low/30 focus:ring-2 focus:ring-primary outline-none" id="profileTelefono" type="tel" value="<?= htmlspecialchars($usuarioActual['telefono'] ?? '') ?>" />
                </div>
                <button class="w-full py-5 bg-primary text-white rounded-[32px] font-bold shadow-xl hover:shadow-2xl transition-all" type="submit">ACTUALIZAR PERFIL</button>
            </form>
        </div>
    </div>

    <script>
        // BLOQUE DATOS DESDE PHP (nada hardcodeado, todo viene de la BD)
        const SESSION = <?= json_encode([
            'id' => (int) $usuarioActual['id'],
            'nombre' => $usuarioActual['nombre'] ?? '',
            'apellido' => $usuarioActual['apellido'] ?? '',
            'correo' => $usuarioActual['correo'] ?? '',
            'telefono' => $usuarioActual['telefono'] ?? '',
        ]) ?>;
        const AJUSTES_ACTUALES = <?= json_encode(['fontSize' => $fontSize, 'darkMode' => $darkMode]) ?>;
        const DB_PEDIDOS = <?= json_encode($pedidos) ?>;

        const NAV_LOGISTICA = [
            { id: 'sec-dashboard', label: 'Dashboard', icon: 'grid_view' },
            { id: 'sec-logistica-admin', label: 'Logística', icon: 'local_shipping' },
            { id: 'sec-mis-entregas', label: 'Mis Entregas', icon: 'task_alt' },
            { id: 'sec-zonas-cobertura', label: 'Zonas de Cobertura', icon: 'map' }
        ];

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('sidebarOverlay').classList.toggle('hidden');
        }

        function toggleSidebarCollapse() {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('dachiLogisticaSidebarCollapsed', collapsed ? '1' : '0');
            const icon = document.getElementById('toggle-icon');
            if (icon) icon.textContent = collapsed ? 'left_panel_open' : 'left_panel_close';
        }

        function openLogisticaSettings() {
            const sidebar = document.getElementById('sidebar');
            if (window.innerWidth < 1024 && !sidebar.classList.contains('-translate-x-full')) toggleSidebar();
            openSettingsModal();
        }

        function showSection(id, el, closeMobileMenu = true) {
            const section = document.getElementById(id);
            if (!section) return;
            document.querySelectorAll('#contenido > section').forEach(s => s.classList.add('hidden'));
            section.classList.remove('hidden');
            sessionStorage.setItem('dachiSeccionActiva', id);

            const navItem = NAV_LOGISTICA.find(n => n.id === id);
            if (navItem) {
                document.getElementById('navPageTitle').textContent = navItem.label === 'Dashboard' ? '' : navItem.label;
                document.getElementById('panelTitle').textContent = navItem.label === 'Dashboard' ? 'Resumen general' : navItem.label;
            }
            document.querySelectorAll('#sidebarNav .nav-item').forEach(link => {
                link.classList.remove('active-pill');
                link.removeAttribute('aria-current');
            });
            document.querySelectorAll('.pd-bottomnav [data-section]').forEach(link => link.classList.remove('is-on'));
            document.querySelectorAll(`[data-section="${id}"]`).forEach(link => link.classList.add('is-on'));
            const sidebarLink = document.querySelector(`#sidebarNav [data-section="${id}"]`);
            if (sidebarLink) {
                sidebarLink.classList.add('active-pill');
                sidebarLink.setAttribute('aria-current', 'page');
            }
            if (el && el.closest('#sidebarNav')) {
                el.classList.add('active-pill');
                el.setAttribute('aria-current', 'page');
            }
            if (closeMobileMenu && window.innerWidth < 1024 && !document.getElementById('sidebar').classList.contains('-translate-x-full')) toggleSidebar();
        }

        function buildSidebar() {
            document.getElementById('sidebarNav').innerHTML = '<p class="pd-nav-sec sidebar-label">Operación</p>' + NAV_LOGISTICA.map((item, i) => `
                <button type="button" onclick="showSection('${item.id}', this)" data-section="${item.id}" class="nav-item w-full flex items-center gap-4 p-3 rounded-xl text-white/85 transition-all group ${i === 0 ? 'active-pill' : ''}" ${i === 0 ? 'aria-current="page"' : ''}>
                    <span class="material-symbols-outlined nav-icon transition-transform group-hover:scale-110">${item.icon}</span>
                    <span class="sidebar-label">${item.label}</span>
                </button>
            `).join('') + `
                <p class="pd-nav-sec sidebar-label">Mi cuenta</p>
                <button type="button" onclick="openLogisticaSettings()" class="nav-item w-full flex items-center gap-4 p-3 rounded-xl text-white/85 transition-all group" title="Configuración">
                    <span class="material-symbols-outlined nav-icon">settings</span>
                    <span class="sidebar-label">Configuración</span>
                </button>
            `;
        }

        function toggleUserMenu() {
            document.getElementById('userMenu').classList.toggle('open');
            document.getElementById('notificationMenu').classList.remove('open');
        }
        function toggleNotificationMenu() {
            document.getElementById('notificationMenu').classList.toggle('open');
            document.getElementById('userMenu').classList.remove('open');
        }

        function openProfileModal() {
            document.getElementById('profileModal').classList.remove('hidden');
            document.getElementById('profileModal').classList.add('flex');
            document.getElementById('userMenu').classList.remove('open');
            document.getElementById('notificationMenu').classList.remove('open');
        }
        function closeProfileModal() { document.getElementById('profileModal').classList.add('hidden'); document.getElementById('profileModal').classList.remove('flex'); }

        // El boton del tema sincroniza con el modal compartido del panel productor.
        function toggleDarkModeQuick() {
            const nuevoDarkMode = !document.documentElement.classList.contains('dark');
            const ajustes = window.DACHI_PREFS || { fontSize: AJUSTES_ACTUALES.fontSize || 'mediano' };
            ajustes.darkMode = nuevoDarkMode;
            window.DACHI_PREFS = ajustes;
            document.cookie = 'dachi_ajustes=' + encodeURIComponent(JSON.stringify(ajustes)) + ';path=/;max-age=' + (60 * 60 * 24 * 365) + ';SameSite=Lax';
            document.documentElement.classList.toggle('dark', nuevoDarkMode);
            document.getElementById('darkModeIcon').textContent = nuevoDarkMode ? 'light_mode' : 'dark_mode';
        }

        // BLOQUE PERFIL - conectado a accion=guardar_perfil
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const body = new URLSearchParams({
                accion: 'guardar_perfil',
                nombre: document.getElementById('profileNombre').value.trim(),
                apellido: document.getElementById('profileApellido').value.trim(),
                telefono: document.getElementById('profileTelefono').value.trim()
            });
            await fetch('logistica.php', { method: 'POST', body });
            location.reload();
        });

        // BLOQUE ESTADO ACTUAL DEL MODAL (pedido abierto)
        let pedidoModalActualId = null;

        function renderData() {
            const enRuta = DB_PEDIDOS.filter(o => o.estado_detallado === 'en_transito').length;
            const pendientes = DB_PEDIDOS.filter(o => o.estado_detallado === 'pendiente' || o.estado_detallado === 'en_preparacion').length;
            const hoy = new Date().toISOString().slice(0, 10);
            const entregadosHoy = DB_PEDIDOS.filter(o => o.estado_detallado === 'entregado' && (o.fecha || '').startsWith(hoy)).length;
            const cancelados = DB_PEDIDOS.filter(o => o.estado_detallado === 'cancelado').length;
            const entregadosTotal = DB_PEDIDOS.filter(o => o.estado_detallado === 'entregado').length;
            const activos = DB_PEDIDOS.filter(o => ['pendiente', 'en_preparacion', 'en_transito'].includes(o.estado_detallado)).length;
            const valorActivo = DB_PEDIDOS.filter(o => ['pendiente', 'en_preparacion', 'en_transito'].includes(o.estado_detallado)).reduce((s, o) => s + parseFloat(o.total_compra), 0);
            const valorTotal = DB_PEDIDOS.reduce((s, o) => s + parseFloat(o.total_compra), 0);

            document.getElementById('kpiEnRuta').textContent = enRuta;
            document.getElementById('kpiPendientesLog').textContent = pendientes;
            document.getElementById('kpiEntregadosHoy').textContent = entregadosHoy;
            document.getElementById('kpiCancelados').textContent = cancelados;

            document.getElementById('kpiEnRutaCaption').textContent = enRuta > 0 ? `${enRuta} pedido(s) camino al cliente.` : 'Sin pedidos en tránsito.';
            document.getElementById('kpiPendientesCaption').textContent = pendientes > 0 ? `${pendientes} esperando preparación o despacho.` : 'Al día.';
            document.getElementById('kpiEntregadosCaption').textContent = entregadosHoy > 0 ? `${entregadosHoy} completado(s) hoy.` : 'Nada entregado aún hoy.';
            document.getElementById('kpiCanceladosCaption').textContent = cancelados > 0 ? `${cancelados} pedido(s) cancelado(s).` : 'Sin cancelaciones.';

            document.getElementById('bannerFecha').textContent = new Date().toLocaleDateString('es-PA', { weekday: 'long', day: 'numeric', month: 'long' });
            document.getElementById('bannerResumen').textContent = `Tienes ${activos} pedido(s) activo(s) por gestionar hoy.`;
            document.getElementById('bannerValorActivo').textContent = `$${valorActivo.toFixed(2)}`;
            document.getElementById('bannerTotalPedidos').textContent = DB_PEDIDOS.length;

            document.getElementById('statTotalPedidos').textContent = DB_PEDIDOS.length;
            document.getElementById('statValorTotal').textContent = `$${valorTotal.toFixed(2)}`;
            document.getElementById('statActivos').textContent = activos;
            document.getElementById('statCompletados').textContent = entregadosTotal;

            renderDistribucionEstados();
            renderDistribucionZonas();

            document.getElementById('recentOrdersBody').innerHTML = DB_PEDIDOS.slice(0, 8).map(o => `
                <tr class="hover:bg-surface-container-low transition-colors">
                    <td class="px-8 py-5 font-bold text-primary">#${o.id}</td>
                    <td class="px-8 py-5 text-on-surface-variant">${o.comprador_nombre}</td>
                    <td class="px-8 py-5">${estadoBadge(o.estado_detallado)}</td>
                    <td class="px-8 py-5 font-bold text-primary">$${parseFloat(o.total_compra).toFixed(2)}</td>
                </tr>
            `).join('') || '<tr><td class="px-8 py-5 text-on-surface-variant" colspan="4">Sin pedidos registrados.</td></tr>';

            renderKanban();
            renderMisEntregas();
            renderZonasCobertura();

            const notifs = [];
            DB_PEDIDOS.filter(o => o.estado_detallado === 'pendiente' || o.estado_detallado === 'en_preparacion').slice(0, 5).forEach(o => notifs.push(`
                <div class="p-3 rounded-2xl hover:bg-surface-container-low transition-colors flex gap-3">
                    <div class="w-8 h-8 rounded-full bg-secondary/10 flex items-center justify-center shrink-0"><span class="material-symbols-outlined text-secondary text-[18px]">local_shipping</span></div>
                    <div><p class="text-[13px] font-bold">Pedido pendiente</p><p class="text-[11px] text-on-surface-variant">Pedido #${o.id} de ${o.comprador_nombre} sin entregar.</p></div>
                </div>`));
            document.getElementById('notificationList').innerHTML = notifs.join('') || '<p class="text-on-surface-variant text-[13px] p-3">Sin notificaciones nuevas.</p>';
            document.getElementById('notifCountTag').textContent = `${notifs.length} NUEVAS`;
        }

        // BLOQUE DISTRIBUCION DE PEDIDOS POR ESTADO (barras)
        function renderDistribucionEstados() {
            const etiquetas = { pendiente: 'Pendiente', en_preparacion: 'En Preparación', en_transito: 'En Tránsito', entregado: 'Entregado', cancelado: 'Cancelado' };
            const colores = { pendiente: 'bg-outline-variant', en_preparacion: 'bg-outline-variant', en_transito: 'bg-secondary', entregado: 'bg-primary', cancelado: 'bg-error' };
            const total = DB_PEDIDOS.length || 1;

            document.getElementById('distribucionEstados').innerHTML = Object.keys(etiquetas).map(estado => {
                const cantidad = DB_PEDIDOS.filter(o => (o.estado_detallado || 'pendiente') === estado).length;
                const porcentaje = Math.round((cantidad / total) * 100);
                return `
                    <div>
                        <div class="flex justify-between items-center mb-2 text-[12px]">
                            <span class="font-bold text-on-surface-variant">${etiquetas[estado]}</span>
                            <span class="font-bold text-primary">${cantidad}</span>
                        </div>
                        <div class="w-full h-3 rounded-full bg-surface-container-high overflow-hidden">
                            <div class="h-full rounded-full ${colores[estado]} transition-all" style="width: ${porcentaje}%"></div>
                        </div>
                    </div>`;
            }).join('');
        }

        // BLOQUE PEDIDOS POR ZONA
        function renderDistribucionZonas() {
            const conteoZonas = {};
            DB_PEDIDOS.forEach(o => {
                const zona = o.zona || 'Sin zona registrada';
                conteoZonas[zona] = (conteoZonas[zona] || 0) + 1;
            });
            const zonasOrdenadas = Object.entries(conteoZonas).sort((a, b) => b[1] - a[1]);

            document.getElementById('distribucionZonas').innerHTML = zonasOrdenadas.map(([zona, cantidad]) => `
                <div class="flex items-center justify-between p-3 rounded-2xl bg-surface-container-low/50">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-primary-container/10 flex items-center justify-center text-primary"><span class="material-symbols-outlined text-[18px]">location_on</span></div>
                        <span class="text-[13px] font-semibold text-on-surface">${zona}</span>
                    </div>
                    <span class="text-[12px] font-bold text-primary bg-primary/10 px-3 py-1 rounded-full">${cantidad}</span>
                </div>
            `).join('') || '<p class="text-on-surface-variant text-[13px]">Sin datos de zona.</p>';
        }

        // BLOQUE TABLERO KANBAN
        function renderKanban() {
            const columnas = {
                pendiente: 'kanbanPendiente',
                en_preparacion: 'kanbanPreparacion',
                en_transito: 'kanbanTransito',
                entregado: 'kanbanEntregado'
            };
            const contadores = {
                pendiente: 'countPendiente',
                en_preparacion: 'countPreparacion',
                en_transito: 'countTransito',
                entregado: 'countEntregado'
            };

            Object.keys(columnas).forEach(estado => {
                const grupo = DB_PEDIDOS.filter(o => (o.estado_detallado || 'pendiente') === estado);
                document.getElementById(columnas[estado]).innerHTML = grupo.map(tarjetaPedido).join('') || '<p class="text-on-surface-variant text-[12px] px-2">Sin pedidos.</p>';
                document.getElementById(contadores[estado]).textContent = grupo.length;
            });
        }

        function tarjetaPedido(o) {
            const productos = (o.items || []).map(it => `${it.producto_nombre} x${it.cantidad}`).join(', ') || 'Sin productos';
            const coloresBorde = {
                pendiente: 'border-l-outline-variant',
                en_preparacion: 'border-l-outline-variant',
                en_transito: 'border-l-secondary',
                entregado: 'border-l-primary',
                cancelado: 'border-l-error'
            };
            const borde = coloresBorde[o.estado_detallado] || coloresBorde.pendiente;
            return `
                <div class="glass-card rounded-3xl p-5 shadow-sm border border-outline-variant/20 border-l-4 ${borde} cursor-pointer hover:shadow-md hover:-translate-y-0.5 transition-all" onclick="abrirDetallePedido(${o.id})">
                    <div class="flex justify-between items-start mb-2">
                        <span class="font-bold text-primary text-[15px]">#${o.id}</span>
                        <span class="font-bold text-on-surface text-[13px]">$${parseFloat(o.total_compra).toFixed(2)}</span>
                    </div>
                    <p class="text-[13px] font-semibold text-on-surface truncate">${o.comprador_nombre} ${o.comprador_apellido || ''}</p>
                    <p class="text-[11px] text-on-surface-variant mb-2 flex items-center gap-1"><span class="material-symbols-outlined text-[13px]">location_on</span>${o.zona || 'Zona sin registrar'}</p>
                    <p class="text-[11px] text-on-surface-variant line-clamp-2">${productos}</p>
                </div>`;
        }

        function estadoBadge(estado) {
            const estilos = {
                pendiente: 'bg-outline-variant/30 text-on-surface-variant',
                en_preparacion: 'bg-outline-variant/30 text-on-surface-variant',
                en_transito: 'bg-secondary/20 text-secondary',
                entregado: 'bg-primary/10 text-primary',
                cancelado: 'bg-error/10 text-error'
            };
            return `<span class="px-3 py-1 rounded-full text-[10px] font-bold uppercase ${estilos[estado] || estilos.pendiente}">${(estado || 'pendiente').replace('_', ' ')}</span>`;
        }

        // BLOQUE MIS ENTREGAS (entregados + cancelados en una sola pantalla)
        let meFiltroActual = 'todos';

        function filtrarMisEntregas(filtro, boton) {
            if (filtro !== null) {
                meFiltroActual = filtro;
                document.querySelectorAll('.me-filtro-btn').forEach(b => {
                    b.classList.remove('bg-primary', 'text-white');
                    b.classList.add('bg-surface-container-high', 'text-on-surface-variant');
                });
                if (boton) {
                    boton.classList.remove('bg-surface-container-high', 'text-on-surface-variant');
                    boton.classList.add('bg-primary', 'text-white');
                }
            }
            renderMisEntregas();
        }

        function renderMisEntregas() {
            const busqueda = (document.getElementById('meBuscar')?.value || '').trim().toLowerCase();
            const base = DB_PEDIDOS.filter(o => o.estado_detallado === 'entregado' || o.estado_detallado === 'cancelado');

            document.getElementById('meStatTotal').textContent = base.length;
            document.getElementById('meStatEntregados').textContent = base.filter(o => o.estado_detallado === 'entregado').length;
            document.getElementById('meStatCancelados').textContent = base.filter(o => o.estado_detallado === 'cancelado').length;

            let filtrados = meFiltroActual === 'todos' ? base : base.filter(o => o.estado_detallado === meFiltroActual);
            if (busqueda) {
                filtrados = filtrados.filter(o =>
                    String(o.id).includes(busqueda) ||
                    `${o.comprador_nombre || ''} ${o.comprador_apellido || ''}`.toLowerCase().includes(busqueda)
                );
            }
            filtrados = filtrados.slice().sort((a, b) => new Date(b.fecha_entrega || b.fecha || 0) - new Date(a.fecha_entrega || a.fecha || 0));

            document.getElementById('misEntregasBody').innerHTML = filtrados.map(o => `
                <tr class="hover:bg-surface-container-low transition-colors cursor-pointer" onclick="abrirDetallePedido(${o.id})">
                    <td class="px-8 py-5 font-bold text-primary">#${o.id}</td>
                    <td class="px-8 py-5 text-on-surface-variant">${o.comprador_nombre || ''} ${o.comprador_apellido || ''}</td>
                    <td class="px-8 py-5 text-on-surface-variant">${o.zona || 'Sin zona registrada'}</td>
                    <td class="px-8 py-5">${estadoBadge(o.estado_detallado)}</td>
                    <td class="px-8 py-5 text-on-surface-variant">${o.fecha_entrega ? new Date(o.fecha_entrega).toLocaleDateString('es-PA', { day: 'numeric', month: 'short', year: 'numeric' }) : 'Sin registrar'}</td>
                    <td class="px-8 py-5 text-right font-bold text-primary">$${parseFloat(o.total_compra).toFixed(2)}</td>
                </tr>
            `).join('') || '<tr><td class="px-8 py-5 text-on-surface-variant" colspan="6">No hay entregas que coincidan con el filtro.</td></tr>';
        }

        // BLOQUE ZONAS DE COBERTURA
        function renderZonasCobertura() {
            const zonas = {};
            DB_PEDIDOS.forEach(o => {
                const zona = o.zona || 'Sin zona registrada';
                if (!zonas[zona]) zonas[zona] = { total: 0, pendiente: 0, en_preparacion: 0, en_transito: 0, entregado: 0, cancelado: 0 };
                zonas[zona].total++;
                const estado = o.estado_detallado || 'pendiente';
                if (zonas[zona][estado] !== undefined) zonas[zona][estado]++;
            });
            const ordenadas = Object.entries(zonas).sort((a, b) => b[1].total - a[1].total);

            const etiquetas = { pendiente: 'Pendiente', en_preparacion: 'En Prep.', en_transito: 'En Tránsito', entregado: 'Entregado', cancelado: 'Cancelado' };
            const colores = { pendiente: 'bg-outline-variant/20 text-on-surface-variant', en_preparacion: 'bg-outline-variant/20 text-on-surface-variant', en_transito: 'bg-secondary/15 text-secondary', entregado: 'bg-primary/10 text-primary', cancelado: 'bg-error/10 text-error' };

            document.getElementById('zonasCoberturaGrid').innerHTML = ordenadas.map(([zona, datos]) => `
                <div class="glass-card rounded-[32px] p-7 border border-outline-variant/20">
                    <div class="flex items-center justify-between mb-5">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-primary-container/10 flex items-center justify-center text-primary"><span class="material-symbols-outlined text-[20px]">location_on</span></div>
                            <h4 class="font-bold text-on-surface text-[15px]">${zona}</h4>
                        </div>
                        <span class="text-[13px] font-bold text-primary bg-primary/10 px-3 py-1.5 rounded-full">${datos.total} pedido${datos.total === 1 ? '' : 's'}</span>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        ${Object.keys(etiquetas).filter(e => datos[e] > 0).map(e => `
                            <span class="px-3 py-1.5 rounded-full text-[11px] font-bold ${colores[e]}">${etiquetas[e]}: ${datos[e]}</span>
                        `).join('') || '<span class="text-[12px] text-on-surface-variant">Sin pedidos registrados.</span>'}
                    </div>
                </div>
            `).join('') || '<p class="text-on-surface-variant text-[13px]">Sin datos de zona todavía.</p>';
        }

        function abrirDetallePedido(idPedido) {
            const pedido = DB_PEDIDOS.find(o => String(o.id) === String(idPedido));
            if (!pedido) return;
            pedidoModalActualId = pedido.id;

            document.getElementById('pedidoModalTitulo').textContent = `#${pedido.id}`;
            document.getElementById('pedidoModalCliente').textContent = `${pedido.comprador_nombre} ${pedido.comprador_apellido || ''}`.trim();
            document.getElementById('pedidoModalCorreo').textContent = pedido.comprador_correo || 'Sin correo registrado';
            document.getElementById('pedidoModalTelefono').textContent = pedido.comprador_telefono || 'Sin teléfono registrado';

            const partesDireccion = [pedido.zona, pedido.distrito, pedido.corregimiento, pedido.direccion_detalle].filter(Boolean);
            document.getElementById('pedidoModalDireccion').textContent = partesDireccion.length ? partesDireccion.join(', ') : 'Sin dirección registrada';

            document.getElementById('pedidoModalPago').textContent = pedido.metodo_pago_nombre || 'No especificado';
            document.getElementById('pedidoModalFecha').textContent = pedido.fecha || '—';

            document.getElementById('pedidoModalItems').innerHTML = (pedido.items || []).map(it => `
                <tr>
                    <td class="px-5 py-3">${it.producto_nombre}</td>
                    <td class="px-5 py-3">${it.cantidad}</td>
                    <td class="px-5 py-3">$${parseFloat(it.precio_unitario).toFixed(2)}</td>
                    <td class="px-5 py-3 text-right font-bold text-primary">$${parseFloat(it.subtotal).toFixed(2)}</td>
                </tr>
            `).join('') || '<tr><td class="px-5 py-3 text-on-surface-variant" colspan="4">Sin productos registrados.</td></tr>';

            document.getElementById('pedidoModalTotal').textContent = `$${parseFloat(pedido.total_compra).toFixed(2)}`;
            document.getElementById('pedidoModalEstado').value = pedido.estado_detallado || 'pendiente';

            document.getElementById('pedidoModal').classList.remove('hidden');
            document.getElementById('pedidoModal').classList.add('flex');
        }

        function cerrarDetallePedido() {
            document.getElementById('pedidoModal').classList.add('hidden');
            document.getElementById('pedidoModal').classList.remove('flex');
            pedidoModalActualId = null;
        }

        // BLOQUE GUARDAR CAMBIO DE ESTADO - conectado a accion=registrar_entrega
        async function guardarEstadoPedido() {
            if (!pedidoModalActualId) return;
            const nuevoEstado = document.getElementById('pedidoModalEstado').value;
            const body = new URLSearchParams({ accion: 'registrar_entrega', id_pedido: pedidoModalActualId, estado: nuevoEstado });
            await fetch('logistica.php', { method: 'POST', body });
            location.reload();
        }

        window.onload = () => {
            buildSidebar();
            document.getElementById('toggle-icon').textContent = document.body.classList.contains('sidebar-collapsed') ? 'left_panel_open' : 'left_panel_close';
            renderData();

            const seccionGuardada = sessionStorage.getItem('dachiSeccionActiva');
            if (seccionGuardada && document.getElementById(seccionGuardada)) {
                showSection(seccionGuardada, null, false);
            }

            window.addEventListener('click', (e) => {
                if (!document.getElementById('userAvatarBtn').contains(e.target) && !document.getElementById('userMenu').contains(e.target)) {
                    document.getElementById('userMenu').classList.remove('open');
                }
                if (!document.getElementById('notificationButton').contains(e.target) && !document.getElementById('notificationMenu').contains(e.target)) {
                    document.getElementById('notificationMenu').classList.remove('open');
                }
            });
        };
    </script>
    <?php
    require_once __DIR__ . '/../../app/Helpers/AjustesHelper.php';
    echo AjustesHelper::render('', 'logistica.php?logout=1');
    ?>
</body>
</html>
