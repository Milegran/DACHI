<?php
if (!function_exists('pdDinero')) {
    /** Monto en balboas con formato fijo: B/.1,234.50 */
    function pdDinero($monto): string
    {
        return 'B/.' . number_format((float) $monto, 2, '.', ',');
    }
    function pdEsc($texto): string
    {
        return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
    }
    /** Fecha corta en español: 15 jul 2026 */
    function pdFecha($fecha): string
    {
        if (empty($fecha)) {
            return '—';
        }
        $t = strtotime((string) $fecha);
        if ($t === false) {
            return '—';
        }
        $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
        return date('j', $t) . ' ' . $meses[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
    }
}
$producerPageTitle = $pageTitle ?? 'Panel del Productor';
$producerCurrentFile = $producerVista ?? basename($_SERVER['PHP_SELF']);
$mapaVistasProducer = [
    'productor_tablero.php' => 'tablero',
    'productor_prod.php' => 'productos',
    'productor_prod_nuevo.php' => 'nuevo_producto',
    'pedidos.php' => 'pedidos',
    'pagos.php' => 'pagos',
    'reclamos.php' => 'reclamos',
    'mensajes.php' => 'mensajes',
];
if (isset($mapaVistasProducer[$producerCurrentFile])) {
    $producerCurrentFile = $mapaVistasProducer[$producerCurrentFile];
}
?>
<!DOCTYPE html>
<html class="light" lang="es">
<head>
    <script>
        try { if (localStorage.getItem('dachiAdminDarkMode') === '1') document.documentElement.classList.add('dark'); } catch (e) {}
    </script>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | <?= htmlspecialchars($producerPageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="../../css/dachi-producer.css" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#11663C",
                        "primary-dark": "#001a15",
                        "primary-container": "#1a3c34",
                        "on-primary-container": "#83a69c",
                        "primary-fixed": "#c5eadf",
                        "primary-fixed-dim": "#aacec3",
                        surface: "#f9faf7",
                        "surface-low": "#f3f4f1",
                        "surface-container": "#edeeeb",
                        "surface-high": "#e7e8e6",
                        "surface-highest": "#e2e3e0",
                        "surface-lowest": "#ffffff",
                        "on-surface": "#191c1b",
                        "surface-dim": "#d9dad8",
                        "surface-bright": "#f9faf7",
                        "surface-variant": "#e2e3e0",
                        muted: "#57615b",
                        outline: "#717976",
                        "outline-variant": "#c1c8c4",
                        "outline-muted": "rgba(113,121,118,0.2)",
                        error: "#ba1a1a",
                        "error-container": "#ffdad6",
                        "on-error-container": "#93000a",
                        secondary: "#57615b",
                        "secondary-container": "#dbe5dd",
                        "success-badge-bg": "#E8F2EA",
                        "success-badge-text": "#1a3c34",
                        tertiary: "#1a231e",
                        "tertiary-container": "#2f3833",
                    },
                    borderRadius: {
                        DEFAULT: "0.375rem",
                        lg: "0.5rem",
                        xl: "0.75rem",
                        "2xl": "1rem",
                        full: "9999px",
                    },
                    fontFamily: {
                        headline: ['"Outfit"', "DM Sans", "sans-serif"],
                        "headline-lg": ['"Outfit"', "DM Sans", "sans-serif"],
                        "headline-md": ['"Outfit"', "DM Sans", "sans-serif"],
                        "headline-sm": ['"Outfit"', "DM Sans", "sans-serif"],
                        body: ["DM Sans", "sans-serif"],
                        "body-md": ["DM Sans", "sans-serif"],
                        "body-sm": ["DM Sans", "sans-serif"],
                        "label-sm": ["DM Sans", "sans-serif"],
                        "label-bold": ["DM Sans", "sans-serif"],
                        "pill-text": ["DM Sans", "sans-serif"],
                    },
                    fontSize: {
                        "headline-lg": ["40px", { lineHeight: "1.2", letterSpacing: "-0.02em", fontWeight: "700" }],
                        "headline-md": ["28px", { lineHeight: "1.3", fontWeight: "600" }],
                        "headline-sm": ["22px", { lineHeight: "1.4", fontWeight: "600" }],
                        "body-md": ["16px", { lineHeight: "1.5", fontWeight: "400" }],
                        "body-sm": ["14px", { lineHeight: "1.5", fontWeight: "400" }],
                        "label-sm": ["12px", { lineHeight: "1.2", fontWeight: "600" }],
                        "label-bold": ["14px", { lineHeight: "1.2", letterSpacing: "0.02em", fontWeight: "600" }],
                        "pill-text": ["11px", { lineHeight: "1.0", letterSpacing: "0.05em", fontWeight: "700" }],
                    },
                    spacing: {
                        gutter: "24px",
                        "stack-sm": "8px",
                        "stack-md": "16px",
                        "stack-lg": "32px",
                        "stack-xl": "64px",
                    },
                },
            },
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.6.3/dist/chart.umd.min.js" integrity="sha384-15+MaZPOQzB6LgzespevqKOM2SRE6r5627BhWsFOtm0OQQS0adbw35Gsmt3mxPVE" crossorigin="anonymous" defer></script>
    <style>
        :root { --sidebar-width: 260px; }
        body.sidebar-collapsed { --sidebar-width: 80px; }
        body {
            background: #f9faf7;
            color: #191c1b;
            font-family: "DM Sans", system-ui, sans-serif;
            overflow-x: hidden;
        }
        html { background-color: #f9faf7; color-scheme: light; }
        html.dark { background-color: #10140f; color-scheme: dark; }
        @keyframes dachiPageIn { from { opacity: 0; } }
        body { animation: dachiPageIn 0.18s ease both; }
        @media (prefers-reduced-motion: reduce) { body { animation: none; } }
        @view-transition { navigation: auto; }
        ::view-transition-old(root) { animation: dachiPageOut 0.16s ease both; }
        ::view-transition-new(root) { animation: dachiPageIn 0.22s ease both; }
        @keyframes dachiPageOut { to { opacity: 0; } }
        @media (prefers-reduced-motion: reduce) {
            ::view-transition-old(root),
            ::view-transition-new(root) { animation: none; }
        }
        .material-symbols-outlined {
            font-variation-settings: "FILL" 0, "wght" 400, "GRAD" 0, "opsz" 24;
        }
        #sidebar {
            width: var(--sidebar-width) !important;
            transition: width 0.24s cubic-bezier(0.4, 0, 0.2, 1), transform 0.24s cubic-bezier(0.4, 0, 0.2, 1);
        }
        #main-content {
            margin-left: var(--sidebar-width) !important;
            width: calc(100% - var(--sidebar-width)) !important;
            transition: margin-left 0.24s cubic-bezier(0.4, 0, 0.2, 1), width 0.24s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .sidebar-label {
            transition: opacity 0.2s ease;
            white-space: nowrap;
        }
        .sidebar-collapsed .sidebar-label {
            opacity: 0;
            width: 0;
            overflow: hidden;
            pointer-events: none;
        }
        .sidebar-collapsed .sidebar-chevron {
            opacity: 0;
            width: 0;
            overflow: hidden;
        }
        .sidebar-collapsed #sidebar .nav-item {
            justify-content: center;
            gap: 0 !important;
            padding: 12px !important;
            border-radius: 12px !important;
        }
        .sidebar-collapsed #sidebar .nav-item .nav-icon {
            margin: 0 !important;
        }
        .sidebar-collapsed #sidebar .brand-area {
            justify-content: center !important;
            padding: 12px !important;
            min-height: 72px;
            border-bottom: none !important;
        }
        .sidebar-collapsed #sidebar .brand-area .brand-text {
            display: none;
        }
        .sidebar-collapsed #sidebar .sidebar-footer {
            padding: 10px !important;
        }
        .sidebar-collapsed #sidebar .sidebar-footer a {
            justify-content: center;
            gap: 0 !important;
            padding: 12px !important;
            border-radius: 12px !important;
        }
        .topbar-logo { display: none; }
        @media (max-width: 1023px) {
            .topbar-logo { display: block !important; }
        }
        .sidebar-collapsed .topbar-logo { display: block !important; }
        .sidebar-collapsed #sidebar .nav-item:hover {
            background: rgba(131, 166, 156, 0.12) !important;
            color: #c5eadf !important;
        }
        .sidebar-collapsed #sidebar .nav-item:hover .material-symbols-outlined {
            color: #c5eadf !important;
        }
        .rotate-180 { transform: rotate(180deg); }
        .user-menu {
            transform: translateY(-8px);
            opacity: 0;
            pointer-events: none;
            transition: all 0.15s ease;
        }
        .user-menu.open {
            transform: translateY(0);
            opacity: 1;
            pointer-events: auto;
        }
        .notif-unread { background: rgba(232, 242, 234, 0.55); }
        html.dark .notif-unread { background: rgba(197, 234, 223, 0.12); }
        #notificationMenu .text-on-surface,
        #notificationMenu .text-secondary { color: inherit; }
        .estado-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .estado-aprobado { background: #E8F2EA; color: #1a3c34; }
        .estado-pendiente { background: #ffdfa0; color: #5c4300; }
        .estado-rechazado { background: #ffdad6; color: #93000a; }
        .estado-inactivo { background: #e2e3e0; color: #57615b; }
        .botanical-shadow { box-shadow: 0 10px 30px -5px rgba(1, 38, 31, 0.05); }
        .table-row-hover:hover { background-color: rgba(241, 245, 242, 0.5); }
        .nav-item.active-pill {
            background: rgba(131, 166, 156, 0.12) !important;
            color: #c5eadf !important;
        }
        .nav-item.active-pill .material-symbols-outlined {
            font-variation-settings: "FILL" 1, "wght" 400, "GRAD" 0, "opsz" 24;
            color: #c5eadf !important;
        }
        #sidebar .nav-item:hover,
        #sidebar .nav-toggle:hover {
            background: rgba(131, 166, 156, 0.12) !important;
            color: #c5eadf !important;
        }
        #sidebar .nav-item:hover .material-symbols-outlined,
        #sidebar .nav-toggle:hover .material-symbols-outlined {
            color: #c5eadf !important;
        }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #d1d9d4; border-radius: 10px; }
        html.dark body {
            background-color: #10140f;
            color: #e2e3e0;
        }
        html.dark .topbar-blur {
            background: rgba(15, 21, 18, 0.8) !important;
            border-color: rgba(174, 187, 179, 0.14) !important;
        }
        html.dark .estado-aprobado { background: rgba(197, 234, 223, 0.2); color: #c5eadf; }
        html.dark .estado-pendiente { background: rgba(255, 223, 160, 0.2); color: #ffdfa0; }
        html.dark .estado-rechazado { background: rgba(255, 218, 214, 0.15); color: #ffb4ab; }
        html.dark .estado-inactivo { background: rgba(226, 227, 224, 0.15); color: #aeb7ad; }
        html.dark .user-menu#userMenu {
            background: #1c211b !important;
            border-color: rgba(51, 60, 48, 0.5) !important;
        }
        html.dark #notificationMenu {
            background: #1c211b !important;
            border-color: rgba(51, 60, 48, 0.5) !important;
        }
        html.dark .user-menu#userMenu .text-on-surface {
            color: #e5e9e2 !important;
        }
        html.dark .user-menu .border-outline-variant\/30,
        html.dark .user-menu .border-outline-variant\/50 {
            border-color: rgba(51, 60, 48, 0.5) !important;
        }
        html.dark .hover\:bg-surface-container-low:hover {
            background-color: #20261f !important;
        }
        .modal-overlay {
            transition: opacity .2s ease;
        }
        html.dark .modal-overlay > div {
            background: #1c211b !important;
        }
        html.dark #confirmModal .text-on-surface,
        html.dark #detailsPanel .text-on-surface { color: #e5e9e2 !important; }
        html.dark #confirmModal .text-secondary,
        html.dark #detailsPanel .text-secondary { color: #a5aea7 !important; }
        html.dark #detailsPanel { background: #1c211b !important; }

        /* --- DARK MODE: Producer dashboard --- */

        html.dark .bg-surface { background-color: #0f1512 !important; }
        html.dark .bg-surface\/80 { background-color: rgba(15,21,18,0.85) !important; }
        html.dark .bg-surface-low { background-color: #151d19 !important; }
        html.dark .bg-surface-low\/50 { background-color: rgba(21,29,25,0.5) !important; }
        html.dark .bg-surface-lowest { background-color: #18211c !important; }
        html.dark .bg-surface-container { background-color: #1a231e !important; }
        html.dark .bg-surface-container-low { background-color: #1c211b !important; }
        html.dark .bg-surface-container-low\/50 { background-color: rgba(26,35,30,0.5) !important; }
        html.dark .bg-surface-container-low\/60 { background-color: rgba(26,35,30,0.6) !important; }
        html.dark .bg-surface-container-highest { background-color: #28342d !important; }
        html.dark .bg-primary-fixed { background-color: #245f45 !important; }
        html.dark .bg-primary-container { background-color: #1a4d38 !important; }
        html.dark .bg-primary-container\/40 { background-color: rgba(26,77,56,0.4) !important; }
        html.dark .bg-primary-container\/30 { background-color: rgba(26,77,56,0.3) !important; }
        html.dark .bg-success-badge-bg { background-color: rgba(197,234,223,0.2) !important; }
        html.dark .bg-outline-muted { background-color: rgba(174,187,179,0.14) !important; }
        html.dark .bg-error-container { background-color: rgba(147,0,10,0.25) !important; }
        html.dark .bg-error-container\/20 { background-color: rgba(147,0,10,0.2) !important; }
        html.dark .bg-error-container\/40 { background-color: rgba(147,0,10,0.4) !important; }
        html.dark .bg-error\/20 { background-color: rgba(255,180,171,0.2) !important; }
        html.dark .bg-white { background-color: #18211c !important; }

        html.dark .text-primary { color: #83db9f !important; }
        html.dark .text-primary-fixed { color: #c5eadf !important; }
        html.dark .text-primary-fixed-dim { color: #aacec3 !important; }
        html.dark .text-primary-fixed-dim\/70 { color: rgba(170,206,195,0.7) !important; }
        html.dark .text-primary-fixed-dim\/80 { color: rgba(170,206,195,0.8) !important; }
        html.dark .text-secondary { color: #aebbb3 !important; }
        html.dark .text-on-surface { color: #e7eee9 !important; }
        html.dark .text-on-surface-variant { color: #9fab9a !important; }
        html.dark .text-muted { color: #aebbb3 !important; }
        html.dark .text-muted\/60 { color: rgba(174,187,179,0.6) !important; }
        html.dark .text-outline { color: #8c9a92 !important; }
        html.dark .text-outline\/40 { color: rgba(140,154,146,0.4) !important; }
        html.dark .text-error { color: #ffb4ab !important; }
        html.dark .text-on-error-container { color: #ffb4ab !important; }
        html.dark .text-success-badge-text { color: #c5eadf !important; }
        html.dark .text-on-primary-container { color: #c5eadf !important; }

        html.dark .border-outline-muted { border-color: rgba(174,187,179,0.14) !important; }
        html.dark .border-outline-variant { border-color: #34443b !important; }
        html.dark .border-outline-variant\/30 { border-color: rgba(52,68,59,0.3) !important; }
        html.dark .border-outline-variant\/50 { border-color: rgba(52,68,59,0.5) !important; }
        html.dark .border-primary { border-color: #83db9f !important; }
        html.dark .border-primary\/10 { border-color: rgba(131,219,159,0.1) !important; }
        html.dark .border-primary\/20 { border-color: rgba(131,219,159,0.2) !important; }
        html.dark .border-primary\/30 { border-color: rgba(131,219,159,0.3) !important; }
        html.dark .border-primary-fixed { border-color: #245f45 !important; }
        html.dark .border-error\/20 { border-color: rgba(255,180,171,0.2) !important; }
        html.dark .border-error\/50 { border-color: rgba(255,180,171,0.5) !important; }

        html.dark .divide-outline-muted > * + * { border-color: rgba(174,187,179,0.14) !important; }

        html.dark .hover\:bg-surface:hover { background-color: #0f1512 !important; }
        html.dark .hover\:bg-surface-low:hover { background-color: #151d19 !important; }
        html.dark .hover\:bg-surface-low\/50:hover { background-color: rgba(21,29,25,0.5) !important; }
        html.dark .hover\:bg-surface-container:hover { background-color: #1a231e !important; }
        html.dark .hover\:bg-primary:hover { background-color: #3a7a55 !important; }
        html.dark .hover\:bg-primary\/90:hover { background-color: rgba(58,122,85,0.9) !important; }
        html.dark .hover\:bg-primary\/10:hover { background-color: rgba(131,219,159,0.1) !important; }
        html.dark .hover\:bg-primary-container:hover { background-color: #1a4d38 !important; }
        html.dark .hover\:bg-error-container\/20:hover { background-color: rgba(147,0,10,0.2) !important; }
        html.dark .hover\:bg-error-container\/40:hover { background-color: rgba(147,0,10,0.4) !important; }

        html.dark .hover\:text-primary:hover { color: #83db9f !important; }
        html.dark .hover\:text-error:hover { color: #ffb4ab !important; }

        html.dark input,
        html.dark select,
        html.dark textarea {
            background-color: #18211c !important;
            color: #e7eee9 !important;
            border-color: #34443b !important;
        }
        html.dark input::placeholder,
        html.dark textarea::placeholder { color: #8c9a92 !important; }

        html.dark ::-webkit-scrollbar-track { background: #0f1512 !important; }
        html.dark ::-webkit-scrollbar-thumb { background: #34443b !important; }

        html.dark .table-row-hover:hover { background-color: rgba(255,255,255,0.04) !important; }

        html.dark .botanical-shadow { box-shadow: 0 10px 30px -5px rgba(0,0,0,0.35) !important; }

        html.dark .bg-primary { background-color: #1a4d38 !important; }
        html.dark .bg-primary-container { background-color: #1a4d38 !important; }
        html.dark .bg-surface-container-low\/30 { background-color: rgba(28,33,27,0.3) !important; }

        html.dark .hover\:bg-primary-dark:hover { background-color: #3a7a55 !important; }
        html.dark .hover\:text-white:hover { color: #e7eee9 !important; }

        html.dark .border-secondary { border-color: #aebbb3 !important; }

        html.dark .focus\:ring-primary\/20:focus { --tw-ring-color: rgba(131,219,159,0.2) !important; }
    </style>
    <?= Csrf::head('../../') ?>
    <link href="../../css/dachi-fuente-catalogo.css?v=20261209" rel="stylesheet" />
    <link href="../../css/dachi-productor.css?v=20261212c" rel="stylesheet" />
    <link href="../../css/dachi-validar.css?v=20261211a" rel="stylesheet" />
    <script src="../../js/dachi-validar.js?v=20261211a"></script>
    <link href="../../css/dachi-factura.css?v=1" rel="stylesheet" />
    <script src="../../js/dachi-factura.js?v=1"></script>

    <?php require_once __DIR__ . '/../../app/Helpers/FotoPerfilHelper.php'; echo FotoPerfilHelper::head((int) ($contexto['usuario']['id'] ?? 0), '../../'); ?>
</head>
