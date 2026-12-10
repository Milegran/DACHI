<?php
// Login DACHI - Diseno v3 (un archivo separado de la logica de la API).
// La API JSON vive en public/api/auth.php; esta pagina solo presenta la
// vista y expone las variables globales a js/dachi-auth.js.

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
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>DACHI | Iniciar Sesión</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&family=Work+Sans:wght@400;500;600&display=swap"
        rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap"
        rel="stylesheet" />
    <link href="css/dachi-auth.css" rel="stylesheet" />
</head>

<body class="auth-page auth-page--fixed">

    <!-- BLOQUE VISUAL (solo escritorio) -->
    <section class="auth-visual" aria-hidden="true">
        <div class="auth-visual-bg"></div>
        <div class="auth-visual-overlay"></div>
        <div class="auth-visual-inner">
            <h2 class="font-headline-lg text-white">Del campo directo a tu mesa, sin intermediarios</h2>
            <p class="font-body-lg" style="color: rgba(255,255,255,0.9); margin-bottom: 48px;">Conectando productores
                locales con tecnología de vanguardia para garantizar frescura y calidad.</p>
            <div class="auth-badges">
                <div class="auth-badge">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">verified</span>
                    <span>100% Orgánico</span>
                </div>
                <div class="auth-badge">
                    <span class="material-symbols-outlined">local_shipping</span>
                    <span>Logística de Precisión</span>
                </div>
            </div>
        </div>
    </section>

    <!-- BLOQUE AUTH -->
    <section class="auth-panel">
        <div class="auth-card">
            <div class="auth-heading">
                <h1 class="font-headline-lg">Bienvenido de vuelta a DACHI</h1>
                <p class="font-body-md text-on-surface-variant">Inicia sesión para gestionar tus compras</p>
            </div>

            <!-- FORMULARIO LOGIN -->
            <form class="auth-form" id="lg-form" onsubmit="DACHI_login(event)" novalidate>
                <?php
                $__googleMsgDachi = match ((string) ($_GET['google'] ?? '')) {
                    'no' => 'El acceso con Google aún no está configurado.',
                    'denegado' => 'Cancelaste el acceso con Google. Puedes continuar normalmente.',
                    'error' => 'No se pudo completar el acceso con Google. Inténtalo de nuevo.',
                    default => '',
                };
                if ($__googleMsgDachi !== '') {
                    echo '<div id="lg-google-notice" class="auth-alert auth-alert--error">'
                        . htmlspecialchars($__googleMsgDachi, ENT_QUOTES, 'UTF-8') . '</div>';
                }
                ?>
                <div id="lg-success" class="auth-alert auth-alert--success auth-hidden"></div>
                <div id="lg-error" class="auth-alert auth-alert--error auth-hidden"></div>

                <div class="auth-field">
                    <label class="auth-field-label" for="lg-email">Correo Electrónico</label>
                    <input class="auth-input" id="lg-email" type="email" name="email"
                        placeholder="consumidor@dachi.com" autocomplete="username" maxlength="150" required />
                </div>

                <div class="auth-field">
                    <label class="auth-field-label" for="lg-password">Contraseña</label>
                    <div class="auth-password-wrap">
                        <input class="auth-input auth-input--password" id="lg-password" type="password"
                            name="password" placeholder="••••••••••••" autocomplete="current-password" required />
                        <button type="button" class="auth-toggle-pass"
                            onclick="DACHI_togglePassword('lg-password','lg-toggle-label')">
                            <span id="lg-toggle-label">Mostrar</span>
                        </button>
                    </div>
                </div>

                <div class="auth-remember">
                    <span class="auth-remember-text">Recordar detalles de inicio de sesión</span>
                    <label class="auth-switch">
                        <input type="checkbox" id="lg-remember" checked />
                        <span class="auth-switch-track"></span>
                    </label>
                </div>

                <div id="lg-captcha" class="auth-captcha auth-hidden"></div>

                <button type="submit" class="btn btn-primary auth-mt-8">Iniciar sesión</button>
                <a class="auth-link auth-link-row" href="#"
                    onclick="DACHI_showRecovery(); return false;">¿Olvidaste tu contraseña?</a>

                <div class="auth-divider">
                    <div class="auth-divider-line"></div>
                    <div class="auth-divider-word"><span>O</span></div>
                </div>

                <button type="button" class="btn btn-google" onclick="DACHI_google('lg-error')">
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

                <p class="auth-bottom-link font-body-md text-on-surface-variant">¿No tienes una cuenta? <a
                        class="auth-link" href="registro.php">Regístrate aquí</a></p>
            </form>

            <!-- RECUPERACIÓN DE CONTRASEÑA -->
            <div id="lg-recovery" class="auth-hidden">
                <div class="auth-recovery-header">
                    <h2 class="font-headline-lg">Recuperar contraseña</h2>
                </div>
                <div id="lg-recovery-error" class="auth-alert auth-alert--error auth-hidden"></div>

                <!-- PASO 1: SOLICITAR CÓDIGO -->
                <div id="lg-recovery-request">
                    <p class="auth-recovery-subtitle font-body-md text-on-surface-variant">Ingrese su correo para
                        enviarle un código de verificación.</p>
                    <form class="auth-form" onsubmit="DACHI_recuperarSolicitud(event)" novalidate>
                        <div class="auth-field">
                            <label class="auth-field-label" for="lg-recovery-email">Correo Electrónico</label>
                            <input class="auth-input" id="lg-recovery-email" type="email"
                                placeholder="ejemplo@dachi.pa" autocomplete="email" maxlength="150" required />
                        </div>
                        <div id="lg-captcha-recovery" class="auth-captcha auth-hidden"></div>
                        <button type="submit" class="btn btn-primary">ENVIAR CÓDIGO</button>
                    </form>
                </div>

                <!-- PASO 2: CONFIRMAR CÓDIGO Y NUEVA CONTRASEÑA -->
                <div id="lg-recovery-confirm" class="auth-hidden">
                    <div class="auth-alert auth-alert--success" id="lg-recovery-feedback">Le enviamos un correo. Llegará en menos de 5 minutos; revise también la carpeta de correo no deseado.</div>
                    <form class="auth-form" onsubmit="DACHI_recuperarConfirmar(event)" novalidate>
                        <div class="auth-field">
                            <label class="auth-field-label" for="lg-recovery-code">Código de verificación</label>
                            <input class="auth-input" id="lg-recovery-code" type="text" inputmode="numeric"
                                maxlength="6" pattern="[0-9]{6}" placeholder="123456" autocomplete="one-time-code"
                                required />
                        </div>
                        <div class="auth-field">
                            <label class="auth-field-label" for="lg-recovery-newpass">Nueva Contraseña</label>
                            <input class="auth-input" id="lg-recovery-newpass" type="password" minlength="8"
                                placeholder="Mínimo 8 caracteres" autocomplete="new-password" required />
                            <p class="auth-input-hint">Debe incluir mayúscula, minúscula y número.</p>
                        </div>
                        <button type="submit" class="btn btn-primary">CAMBIAR CONTRASEÑA</button>
                        <button type="button" class="auth-link auth-link-row" id="lg-recovery-resend" onclick="DACHI_reenviarRecovery()"
                            style="background:none;border:none;cursor:pointer;margin-top:0;">Reenviar correo</button>
                        <button type="button" class="auth-link auth-link-row" onclick="DACHI_volverASolicitudRecovery()"
                            style="background:none;border:none;cursor:pointer;margin-top:0;">Usar otro correo</button>
                    </form>
                </div>
            </div>

            <!-- VERIFICACION EN DOS PASOS (MFA / TOTP) -->
            <div id="lg-mfa" class="auth-hidden">
                <div class="auth-recovery-header">
                    <button type="button" class="auth-back-button" onclick="DACHI_cancelarMfa()"
                        aria-label="Volver a iniciar sesión">arrow_back</button>
                    <h2 class="font-headline-lg">Verificación en dos pasos</h2>
                </div>
                <p class="auth-recovery-subtitle font-body-md text-on-surface-variant">Abre tu app autenticadora
                    (Google Authenticator, Microsoft Authenticator, Authy…) y escribe el código de 6 dígitos de DACHI.</p>
                <div id="lg-mfa-error" class="auth-alert auth-alert--error auth-hidden"></div>
                <form class="auth-form" id="lg-mfa-form" onsubmit="DACHI_verificarMfa(event)" novalidate>
                    <div class="auth-field">
                        <label class="auth-field-label" for="lg-mfa-code" id="lg-mfa-label">Código de verificación</label>
                        <input class="auth-input" id="lg-mfa-code" type="text" inputmode="numeric"
                            maxlength="6" pattern="[0-9]{6}" placeholder="000000" autocomplete="one-time-code"
                            style="letter-spacing:0.4em;font-size:1.3rem;text-align:center;" required />
                    </div>
                    <button type="submit" class="btn btn-primary">VERIFICAR</button>
                    <button type="button" class="auth-link auth-link-row" onclick="DACHI_usarRespaldoMfa()" id="lg-mfa-toggle"
                        style="background:none;border:none;cursor:pointer;margin-top:0;">¿No tienes tu teléfono? Usa un código de respaldo</button>
                </form>
            </div>

            <div class="auth-footer">
                <p>© 2026 DACHI. Cultivando confianza en Panamá.</p>
            </div>
        </div>
    </section>

    <script>
        window.DACHI_CSRF = <?php echo json_encode(Csrf::token()); ?>;
        window.DACHI_API = "public/api/auth.php";
        window.DACHI_MFA_PENDIENTE = <?php echo json_encode(
            isset($_GET['mfa'])
                && is_array($_SESSION['__dachi_mfa_pendiente'] ?? null)
                && ($_SESSION['__dachi_mfa_pendiente']['expira'] ?? 0) > time()
        ); ?>;
        window.DACHI_TURNSTILE_KEY = <?php echo json_encode($__config_dachi['captcha']['site_key'] ?? ''); ?>;
        window.DACHI_GOOGLE_URL = <?php echo json_encode(
            !empty($__config_dachi['google']['client_id'] ?? '')
                && !empty($__config_dachi['google']['client_secret'] ?? '')
                ? 'public/auth/google.php'
                : ''
        ); ?>;
    </script>
    <script src="js/dachi-auth.js?v=20261212b"></script>
</body>

</html>
