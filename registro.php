<?php
// Registro DACHI - flujo unico con filtro de rol.
// Consumidor: formulario simple. Productor: wizard en 3 pasos (personales,
// negocio, ubicacion). La API JSON vive en public/api/auth.php;
// esta pagina solo presenta la vista y expone variables globales a js.

require_once __DIR__ . '/app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

$__config_dachi = SecurityBootstrap::config();

// Sesion activa: derivar a su panel.
if (isset($_SESSION['usuario'])) {
    $__rol_dachi = strtolower(trim($_SESSION['usuario']['nom_rol'] ?? ''));
    $__redirect_dachi = match ($__rol_dachi) {
        'administrador', 'admin' => 'admin.php',
        'logistico' => 'logistica.php',
        'productor' => 'views/producer/productor.php',
        default => 'panel.php'
    };
    header("Location: $__redirect_dachi");
    exit();
}

require_once __DIR__ . '/conexion.php';

// Catalogo geografico para el paso 3 (ubicacion) del productor.
$__geo_provincias = [];
$__geo_distritos = [];
$__geo_corregimientos = [];
$__resProv = $conn->query("SELECT codigo_provincia, nombre_provincia FROM provincia ORDER BY nombre_provincia ASC");
if ($__resProv) {
    while ($__fila = $__resProv->fetch_assoc()) {
        $__geo_provincias[] = $__fila;
    }
}
$__resDist = $conn->query(
    "SELECT codigo_provincia, codigo_distrito, TRIM(nombre_distrito) AS nombre_distrito FROM distrito ORDER BY nombre_distrito ASC"
);
if ($__resDist) {
    while ($__fila = $__resDist->fetch_assoc()) {
        $__geo_distritos[] = $__fila;
    }
}
$__resCorr = $conn->query(
    "SELECT codigo_provincia, codigo_distrito, codigo_corregimiento, TRIM(nombre_corregimiento) AS nombre_corregimiento FROM corregimiento ORDER BY nombre_corregimiento ASC"
);
if ($__resCorr) {
    while ($__fila = $__resCorr->fetch_assoc()) {
        $__geo_corregimientos[] = $__fila;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Crear Cuenta</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Work+Sans:wght@400;500;600&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"
        integrity="sha384-nWN3KqaaVcbEsCjLSV+2jMjh62Iny/+mN3srM8TZeM8N6aj7eDl5wwYggjAJ4/sJ" crossorigin="anonymous" rel="stylesheet" />
    <link href="css/dachi-auth.css?v=20261209b" rel="stylesheet" />
    <link href="css/dachi-validar.css?v=20261209a" rel="stylesheet" />
</head>

<body class="auth-page auth-page--split">

    <!-- BLOQUE VISUAL (izquierda) -->
    <section class="auth-visual auth-visual--fresco" aria-hidden="true">
        <div class="auth-visual-bg"></div>
        <div class="auth-visual-overlay"></div>
        <div class="auth-visual-inner">
            <div class="auth-visual-copy">
                <div class="auth-visual-brand">DACHI</div>
                <h2 class="font-headline-xl text-white">Del campo directo a tu mesa, sin intermediarios</h2>
                <p class="font-body-lg auth-visual-lead">Frescura garantizada: recolectamos y despachamos cada día para
                    que llegue a tu hogar recién cosechado.</p>
                <ul class="auth-fresh-list">
                    <li><span class="material-symbols-outlined material-symbols--fill">check_circle</span> Productos
                        recién cosechados, directo del productor</li>
                    <li><span class="material-symbols-outlined material-symbols--fill">check_circle</span> Productores
                        locales verificados por la comunidad</li>
                    <li><span class="material-symbols-outlined material-symbols--fill">check_circle</span> Entrega en
                        menos de 24 horas</li>
                </ul>
            </div>
            <div class="auth-badges">
                <div class="auth-badge">100% Orgánico</div>
                <div class="auth-badge">Logística de Precisión</div>
            </div>
        </div>
    </section>

    <!-- BLOQUE AUTH (derecha) -->
    <section class="auth-panel auth-panel--right">
        <div class="auth-scrollable">
            <div class="auth-card auth-card--full">

                <div class="auth-heading">
                    <h1 class="font-headline-lg">Crea tu cuenta en DACHI</h1>
                    <p class="font-body-md text-on-surface-variant">Únete para gestionar tus compras y cosechas</p>
                </div>

                <!-- FILTRO DE ROL -->
                <p class="auth-field-label auth-role-question">¿Qué quieres hacer en Dachi?</p>
                <div class="auth-role-filter">
                    <label class="auth-role-card" data-rol="consumidor">
                        <input type="radio" name="rol" value="consumidor" checked />
                        <span class="auth-role-icon-b"><i class="bi bi-basket2-fill"></i></span>
                        <span class="auth-role-name">Consumidor</span>
                        <span class="auth-role-desc">Compro productos del campo</span>
                    </label>
                    <label class="auth-role-card" data-rol="productor">
                        <input type="radio" name="rol" value="productor" />
                        <span class="auth-role-icon-b"><i class="bi bi-flower1"></i></span>
                        <span class="auth-role-name">Productor</span>
                        <span class="auth-role-desc">Vendo lo que produzco</span>
                    </label>
                </div>

                <!-- FORM CONSUMIDOR -->
                <form class="auth-form rg-view" id="rg-form" onsubmit="DACHI_registro(event)" novalidate
                    data-view="consumidor">
                    <?php
                    $__googleMsgDachi = match ((string) ($_GET['google'] ?? '')) {
                        'no' => 'El acceso con Google aún no está configurado.',
                        'denegado' => 'Cancelaste el acceso con Google. Puedes continuar normalmente.',
                        'error' => 'No se pudo completar el acceso con Google. Inténtalo de nuevo.',
                        default => '',
                    };
                    if ($__googleMsgDachi !== '') {
                        echo '<div id="rg-google-notice" class="auth-alert auth-alert--error">'
                            . htmlspecialchars($__googleMsgDachi, ENT_QUOTES, 'UTF-8') . '</div>';
                    }
                    ?>
                    <div id="rg-error" class="auth-alert auth-alert--error auth-hidden"></div>

                    <div class="auth-row-2">
                        <div class="auth-field">
                            <label class="auth-field-label" for="rg-nombre">Nombre</label>
                            <input class="auth-input" id="rg-nombre" type="text" name="nombre" placeholder="Juan"
                                maxlength="15" autocomplete="given-name" required />
                        </div>
                        <div class="auth-field">
                            <label class="auth-field-label" for="rg-apellido">Apellido</label>
                            <input class="auth-input" id="rg-apellido" type="text" name="apellido" placeholder="Pérez"
                                maxlength="15" autocomplete="family-name" required />
                        </div>
                    </div>

                    <div class="auth-row-2">
                        <div class="auth-field">
                            <label class="auth-field-label" for="rg-nombre2">Segundo nombre <span
                                    class="auth-optional">(opcional)</span></label>
                            <input class="auth-input" id="rg-nombre2" type="text" name="segundo_nombre"
                                placeholder="Carlos" maxlength="15" autocomplete="additional-name" />
                        </div>
                        <div class="auth-field">
                            <label class="auth-field-label" for="rg-apellido2">Segundo apellido <span
                                    class="auth-optional">(opcional)</span></label>
                            <input class="auth-input" id="rg-apellido2" type="text" name="segundo_apellido"
                                placeholder="Gómez" maxlength="15" autocomplete="additional-name" />
                        </div>
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="rg-email">Correo Electrónico</label>
                        <input class="auth-input" id="rg-email" type="email" name="email"
                            placeholder="consumidor@dachi.com" autocomplete="email" maxlength="150" required />
                    </div>

                    <div class="auth-field">
                        <label class="auth-field-label" for="rg-telefono">Teléfono</label>
                        <input class="auth-input" id="rg-telefono" type="tel" name="telefono"
                            placeholder="6XX-XXXX-XXXX" autocomplete="tel" maxlength="12" />
                    </div>

                    <div class="auth-row-2">
                        <div class="auth-field">
                            <label class="auth-field-label" for="rg-password">Contraseña</label>
                            <input class="auth-input" id="rg-password" type="password" name="password" minlength="8"
                                placeholder="Mínimo 8 caracteres" autocomplete="new-password" required />
                            <div class="auth-password-meter">
                                <div class="auth-strength-track">
                                    <div class="auth-strength-fill" id="rg-strength-fill"></div>
                                </div>
                                <p class="auth-strength-label" id="rg-strength-label"></p>
                            </div>
                            <ul class="auth-pass-checks" id="rg-pass-checks">
                                <li data-rule="len"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Mínimo 8 caracteres</li>
                                <li data-rule="upper"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Una letra mayúscula</li>
                                <li data-rule="lower"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Una letra minúscula</li>
                                <li data-rule="num"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Un número</li>
                                <li data-rule="sym"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Un carácter especial</li>
                            </ul>
                        </div>
                        <div class="auth-field">
                            <label class="auth-field-label" for="rg-password2">Confirmar contraseña</label>
                            <input class="auth-input" id="rg-password2" type="password" name="confirmar_contrasena"
                                minlength="8" placeholder="Repite la contraseña" autocomplete="new-password" required />
                        </div>
                    </div>

                    <div class="auth-legal">
                        <label class="auth-check">
                            <input type="checkbox" id="rg-terms" required />
                            <span class="auth-check-box"><i class="bi bi-check-lg"></i></span>
                            <span class="auth-check-text">Acepto los <a class="auth-link" href="public/terminos.php"
                                    target="_blank" rel="noopener">Términos de uso</a> y la <a class="auth-link"
                                    href="public/privacidad.php" target="_blank" rel="noopener">Política de
                                    privacidad</a></span>
                        </label>
                    </div>

                    <div id="rg-captcha" class="auth-captcha auth-hidden"></div>

                    <button type="submit" class="btn btn-primary auth-mt-8">Crear cuenta</button>

                    <div class="auth-divider">
                        <div class="auth-divider-line"></div>
                        <div class="auth-divider-word"><span>O</span></div>
                    </div>

                    <button type="button" class="btn btn-google" onclick="DACHI_google('rg-error')">
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                fill="#4285F4" />
                            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                fill="#34A853" />
                            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                                fill="#FBBC05" />
                            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                                fill="#EA4335" />
                        </svg>
                        Continuar con Google
                    </button>

                    <p class="auth-bottom-link font-body-md text-on-surface-variant">¿Ya tienes una cuenta? <a
                            class="auth-link" href="login.php">Inicia sesión</a></p>
                </form>

                <!-- WIZARD PRODUCTOR (4 pasos) -->
                <div class="rg-view auth-hidden" id="rg-productor" data-view="productor">

                    <div class="rg-steps" aria-label="Progreso del registro">
                        <div class="rg-step rg-step--active" data-step="1">
                            <span class="rg-step-ico"><i class="bi bi-person"></i></span>
                            <span class="rg-step-txt">Datos</span>
                        </div>
                        <div class="rg-step-line"></div>
                        <div class="rg-step" data-step="2">
                            <span class="rg-step-ico"><i class="bi bi-shop"></i></span>
                            <span class="rg-step-txt">Negocio</span>
                        </div>
                        <div class="rg-step-line"></div>
                        <div class="rg-step" data-step="3">
                            <span class="rg-step-ico"><i class="bi bi-geo-alt"></i></span>
                            <span class="rg-step-txt">Ubicación</span>
                        </div>
                    </div>

                    <div id="rg-prod-error" class="auth-alert auth-alert--error auth-hidden"></div>

                    <!-- PASO 1: DATOS PERSONALES -->
                    <section class="rg-pane rg-pane--active" data-pane="1">
                        <h2 class="rg-pane-title">Cuenta y datos personales</h2>
                        <p class="font-body-md text-on-surface-variant rg-pane-sub">Tus datos de acceso y tu cédula para
                            validar tu perfil de productor.</p>
                        <div class="auth-form">
                            <div class="auth-row-2">
                                <div class="auth-field">
                                    <label class="auth-field-label" for="rp-nombre">Nombre</label>
                                    <input class="auth-input" id="rp-nombre" type="text" maxlength="15"
                                        autocomplete="given-name" placeholder="Juan" />
                                </div>
                                <div class="auth-field">
                                    <label class="auth-field-label" for="rp-apellido">Apellido</label>
                                    <input class="auth-input" id="rp-apellido" type="text" maxlength="15"
                                        autocomplete="family-name" placeholder="Pérez" />
                                </div>
                            </div>
                            <div class="auth-row-2">
                                <div class="auth-field">
                                    <label class="auth-field-label" for="rp-nombre2">Segundo nombre <span
                                            class="auth-optional">(opcional)</span></label>
                                    <input class="auth-input" id="rp-nombre2" type="text" maxlength="15"
                                        autocomplete="additional-name" placeholder="Carlos" />
                                </div>
                                <div class="auth-field">
                                    <label class="auth-field-label" for="rp-apellido2">Segundo apellido <span
                                            class="auth-optional">(opcional)</span></label>
                                    <input class="auth-input" id="rp-apellido2" type="text" maxlength="15"
                                        autocomplete="additional-name" placeholder="Gómez" />
                                </div>
                            </div>
                            <div class="auth-field">
                                <label class="auth-field-label" for="rp-cedula">Cédula</label>
                                <input class="auth-input" id="rp-cedula" type="text" maxlength="15"
                                    placeholder="8-123-456" inputmode="numeric" autocomplete="off" />
                                <p class="auth-input-hint">Solo números y guiones, hasta 13 dígitos.</p>
                            </div>
                            <div class="auth-field">
                                <label class="auth-field-label" for="rp-email">Correo Electrónico</label>
                                <input class="auth-input" id="rp-email" type="email" autocomplete="email"
                                    maxlength="150" placeholder="productor@dachi.com" />
                            </div>
                            <div class="auth-field">
                                <label class="auth-field-label" for="rp-telefono">Teléfono</label>
                                <input class="auth-input" id="rp-telefono" type="tel" autocomplete="tel"
                                    maxlength="12" placeholder="6XX-XXXX-XXXX" />
                            </div>
                            <div class="auth-row-2">
                                <div class="auth-field">
                                    <label class="auth-field-label" for="rp-password">Contraseña</label>
                                    <input class="auth-input" id="rp-password" type="password" minlength="8"
                                        autocomplete="new-password" placeholder="Mínimo 8 caracteres" />
                                    <div class="auth-password-meter">
                                        <div class="auth-strength-track">
                                            <div class="auth-strength-fill" id="rp-strength-fill"></div>
                                        </div>
                                        <p class="auth-strength-label" id="rp-strength-label"></p>
                                    </div>
                                    <ul class="auth-pass-checks" id="rp-pass-checks">
                                        <li data-rule="len"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Mínimo 8 caracteres</li>
                                        <li data-rule="upper"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Una letra mayúscula</li>
                                        <li data-rule="lower"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Una letra minúscula</li>
                                        <li data-rule="num"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Un número</li>
                                        <li data-rule="sym"><span class="auth-check-box-mini"><span class="auth-check-mark">✓</span></span> Un carácter especial</li>
                                    </ul>
                                </div>
                                <div class="auth-field">
                                    <label class="auth-field-label" for="rp-password2">Confirmar contraseña</label>
                                    <input class="auth-input" id="rp-password2" type="password" minlength="8"
                                        autocomplete="new-password" placeholder="Repite la contraseña" />
                                </div>
                            </div>
                            <div class="auth-legal">
                                <label class="auth-check">
                                    <input type="checkbox" id="rp-terms" />
                                    <span class="auth-check-box"><i class="bi bi-check-lg"></i></span>
                                    <span class="auth-check-text">Acepto los <a class="auth-link"
                                            href="public/terminos.php" target="_blank" rel="noopener">Términos de
                                            uso</a> y la <a class="auth-link" href="public/privacidad.php"
                                            target="_blank" rel="noopener">Política de privacidad</a></span>
                                </label>
                            </div>
                        </div>
                        <button type="button" class="btn btn-primary auth-mt-8" onclick="DACHI_prodPasoSiguiente()">
                            Continuar <i class="bi bi-arrow-right"></i>
                        </button>
                    </section>

                    <!-- PASO 2: NEGOCIO -->
                    <section class="rg-pane" data-pane="2">
                        <h2 class="rg-pane-title">Tu negocio</h2>
                        <p class="font-body-md text-on-surface-variant rg-pane-sub">Cuéntanos a qué te dedicas y qué
                            productos ofreces.</p>
                        <div class="auth-form">
                            <div class="auth-field">
                                <label class="auth-field-label" for="rp-negocio">Nombre del negocio</label>
                                <input class="auth-input" id="rp-negocio" type="text" maxlength="120"
                                    placeholder="Finca La Esperanza" />
                            </div>
                            <div class="auth-field">
                                <label class="auth-field-label" for="rp-tipo-productor">Tipo de productor</label>
                                <select class="auth-input auth-select" id="rp-tipo-productor">
                                    <option value="">Selecciona tu tipo</option>
                                    <option>Agricultor</option>
                                    <option>Ganadero</option>
                                    <option>Apicultor</option>
                                    <option>Lácteos</option>
                                    <option>Embutidos</option>
                                    <option>Horticultor</option>
                                    <option>Otro</option>
                                </select>
                            </div>
                            <div class="auth-field">
                                <span class="auth-field-label">Tipos de producto que ofreces</span>
                                <div class="auth-chip-grid">
                                    <label class="auth-chip"><input type="checkbox" value="Café y Cacao" /><span><i
                                                class="bi bi-cup-hot"></i>Café y Cacao</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Carnes y Embutidos" /><span><i
                                                class="bi bi-meat"></i>Carnes y Embutidos</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Frutas" /><span><i
                                                class="bi bi-apple"></i>Frutas</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Granos y Semillas" /><span><i
                                                class="bi bi-grain"></i>Granos y Semillas</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Hierbas y Especias" /><span><i
                                                class="bi bi-tree"></i>Hierbas y Especias</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Lácteos" /><span><i
                                                class="bi bi-cup-straw"></i>Lácteos</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Miel y Derivados" /><span><i
                                                class="bi bi-droplet-half"></i>Miel y Derivados</span></label>
                                    <label class="auth-chip"><input type="checkbox" value="Tubérculos" /><span><i
                                                class="bi bi-carrot"></i>Tubérculos</span></label>
                                    <label class="auth-chip"><input type="checkbox"
                                            value="Verduras y Hortaliza" /><span><i class="bi bi-flower2"></i>Verduras
                                            y Hortaliza</span></label>
                                </div>
                            </div>
                            <div class="auth-field">
                                <label class="auth-field-label" for="rp-descripcion">Descripción del negocio</label>
                                <textarea class="auth-input auth-textarea" id="rp-descripcion" rows="4"
                                    maxlength="60" placeholder="Cuéntanos qué produces y qué distingue tu negocio"></textarea>
                                <div class="auth-description-guide">
                                    <div class="auth-description-marks" id="rp-descripcion-marks" aria-hidden="true">
                                        <span data-meta="10">10</span><span data-meta="20">20</span>
                                        <span data-meta="30">30</span><span data-meta="40">40</span>
                                        <span data-meta="50">50</span><span data-meta="60">60</span>
                                    </div>
                                    <div class="auth-description-info">
                                        <span id="rp-descripcion-sugerencia" aria-live="polite" aria-atomic="true">Mínimo 20 caracteres. Cada marca te guía de 10 en 10.</span>
                                        <strong><span id="rp-descripcion-contador">0</span>/60 caracteres</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="rg-nav row">
                            <button type="button" class="btn btn-outline" onclick="DACHI_prodPasoAtras()"><i
                                    class="bi bi-arrow-left"></i> Atrás</button>
                            <button type="button" class="btn btn-primary" onclick="DACHI_prodPasoSiguiente()">
                                Continuar <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </section>

                    <!-- PASO 3: UBICACION -->
                    <section class="rg-pane" data-pane="3">
                        <h2 class="rg-pane-title">Ubicación de producción y despacho</h2>
                        <p class="font-body-md text-on-surface-variant rg-pane-sub">Indica dónde está tu finca y desde
                            dónde despacharás los pedidos.</p>
                        <div class="auth-form">
                            <div class="auth-field">
                                <label class="auth-field-label">Ubicación de la finca</label>
                                <div class="auth-row-3">
                                    <select class="auth-input auth-select" id="rp-finca-prov">
                                        <option value="">Selecciona provincia</option>
                                        <?php foreach ($__geo_provincias as $__p) : ?>
                                            <option value="<?php echo htmlspecialchars($__p['codigo_provincia']); ?>"><?php echo htmlspecialchars($__p['nombre_provincia']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select class="auth-input auth-select" id="rp-finca-dist">
                                        <option value="">Selecciona distrito</option>
                                    </select>
                                    <select class="auth-input auth-select" id="rp-finca-corr">
                                        <option value="">Selecciona corregimiento</option>
                                    </select>
                                </div>
                                <input class="auth-input auth-mt-2" id="rp-finca-direccion" type="text" maxlength="250"
                                    placeholder="Dirección o referencia de la finca" />
                                <div class="auth-geo">
                                    <span class="auth-geo-coords" id="rp-finca-coords">Sin coordenadas</span>
                                    <button type="button" class="btn btn-outline btn-small"
                                        onclick="DACHI_geolocalizar('finca')"><i class="bi bi-crosshair"></i> Usar mi
                                        ubicación</button>
                                </div>
                                <input type="hidden" id="rp-finca-lat" />
                                <input type="hidden" id="rp-finca-lng" />
                            </div>

                            <div class="auth-field">
                                <label class="auth-field-label">Dirección de despacho</label>
                                <input class="auth-input" id="rp-despacho-direccion" type="text" maxlength="250"
                                    placeholder="Dirección desde donde se envía (opcional)" />
                                <div class="auth-geo">
                                    <span class="auth-geo-coords" id="rp-despacho-coords">Sin coordenadas</span>
                                    <button type="button" class="btn btn-outline btn-small"
                                        onclick="DACHI_geolocalizar('despacho')"><i class="bi bi-crosshair"></i> Usar mi
                                        ubicación</button>
                                </div>
                                <input type="hidden" id="rp-despacho-lat" />
                                <input type="hidden" id="rp-despacho-lng" />
                            </div>

                            <p class="auth-input-hint"><i class="bi bi-info-circle"></i> La geolocalización permite que
                                los repartidores te encuentren con precisión. Es opcional.</p>
                        </div>

                        <div id="rg-prod-captcha" class="auth-captcha auth-hidden"></div>

                        <div class="rg-nav row">
                            <button type="button" class="btn btn-outline" onclick="DACHI_prodPasoAtras()"><i
                                    class="bi bi-arrow-left"></i> Atrás</button>
                            <button type="button" class="btn btn-primary" onclick="DACHI_registroProductor()">
                                <i class="bi bi-check2-circle"></i> Crear cuenta de productor
                            </button>
                        </div>
                    </section>

                    <p class="auth-bottom-link font-body-md text-on-surface-variant">¿Ya tienes una cuenta? <a
                            class="auth-link" href="login.php">Inicia sesión</a></p>
                </div>

                <div class="auth-footer">
                    <p>© 2024 DACHI. Cultivando confianza en Panamá.</p>
                </div>
            </div>
        </div>
    </section>

    <script>
        window.DACHI_CSRF = <?php echo json_encode(Csrf::token()); ?>;
        window.DACHI_API = "public/api/auth.php";
        window.DACHI_TURNSTILE_KEY = <?php echo json_encode($__config_dachi['captcha']['site_key'] ?? ''); ?>;
        window.DACHI_GOOGLE_URL = <?php echo json_encode(
            !empty($__config_dachi['google']['client_id'] ?? '')
                && !empty($__config_dachi['google']['client_secret'] ?? '')
                ? 'public/auth/google.php'
                : ''
        ); ?>;
        window.DACHI_GEO = <?php echo json_encode([
            'provincias' => $__geo_provincias,
            'distritos' => $__geo_distritos,
            'corregimientos' => $__geo_corregimientos,
        ]); ?>;
    </script>
    <script src="js/dachi-validar.js?v=20261209a"></script>
    <script src="js/dachi-auth.js?v=20261209c"></script>
</body>

</html>
