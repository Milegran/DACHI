<?php
// ============================================================
// Seguridad de la cuenta: verificacion en dos pasos (TOTP).
// Disponible para todos los roles; obligatoria para los roles
// configurados en app/Config/security.php > mfa.
// ============================================================
require_once __DIR__ . '/../app/Security/Bootstrap.php';
SecurityBootstrap::sessionStart();

// Permite cerrar la sesión desde esta pantalla incluso si el MFA es obligatorio.
if (isset($_GET['logout'])) {
    SecurityBootstrap::destroy();
    header('Location: ../index.php');
    exit;
}

require_once __DIR__ . '/../app/Security/MfaService.php';

if (empty($_SESSION['usuario']['id'])) {
    header('Location: ../index.php');
    exit;
}

$usuario = $_SESSION['usuario'];
$idUsuario = (int) $usuario['id'];
$rol = strtolower(trim((string) ($usuario['nom_rol'] ?? '')));
$mfa = new MfaService();
$obligatorio = MfaService::rolObligatorio($rol);

$destinoPanel = match ($rol) {
    'administrador', 'admin' => '../admin.php',
    'logistico' => '../logistica.php',
    'productor' => '../views/producer/productor.php',
    default => '../panel.php',
};

// ---------------- Acciones (JSON) ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $accion = (string) ($_POST['accion'] ?? '');
    $codigo = (string) ($_POST['codigo'] ?? '');

    $responder = static function (int $http, array $datos): never {
        http_response_code($http);
        echo json_encode($datos, JSON_UNESCAPED_UNICODE);
        exit;
    };

    // Limite simple de intentos por sesion para todas las acciones con codigo.
    $_SESSION['__dachi_mfa_intentos'] = (int) ($_SESSION['__dachi_mfa_intentos'] ?? 0);
    if ($_SESSION['__dachi_mfa_intentos'] >= 10) {
        $responder(429, ['status' => 'error', 'message' => 'Demasiados intentos. Cierra sesion y vuelve a entrar.']);
    }

    $formatoValido = (bool) preg_match('/^\d{6}$/', trim($codigo)) || (bool) preg_match('/^[A-Za-z0-9]{4}-?[A-Za-z0-9]{4}$/', trim($codigo));
    if (!$formatoValido) {
        $responder(422, ['status' => 'error', 'message' => 'Escribe el codigo de 6 digitos de tu app.']);
    }

    switch ($accion) {
        case 'activar':
            if ($mfa->estaHabilitado($idUsuario)) {
                $responder(409, ['status' => 'error', 'message' => 'La verificacion en dos pasos ya esta activa.']);
            }
            $codigos = $mfa->confirmarEnrolamiento($idUsuario, $codigo);
            if ($codigos === null) {
                $_SESSION['__dachi_mfa_intentos']++;
                $responder(422, ['status' => 'error', 'message' => 'Codigo incorrecto. Revisa la hora de tu telefono e intenta de nuevo.']);
            }
            $_SESSION['__dachi_mfa_intentos'] = 0;
            $_SESSION['usuario']['mfa'] = true;
            $responder(200, ['status' => 'success', 'codigos' => $codigos, 'redirect' => $destinoPanel]);

        case 'regenerar':
        case 'desactivar':
            if (!$mfa->estaHabilitado($idUsuario)) {
                $responder(409, ['status' => 'error', 'message' => 'La verificacion en dos pasos no esta activa.']);
            }
            if ($accion === 'desactivar' && $obligatorio) {
                $responder(403, ['status' => 'error', 'message' => 'Tu rol exige la verificacion en dos pasos; no se puede desactivar.']);
            }
            if (!$mfa->verificarCodigo($idUsuario, $codigo)) {
                $_SESSION['__dachi_mfa_intentos']++;
                $responder(422, ['status' => 'error', 'message' => 'Codigo incorrecto.']);
            }
            $_SESSION['__dachi_mfa_intentos'] = 0;
            if ($accion === 'regenerar') {
                $responder(200, ['status' => 'success', 'codigos' => $mfa->regenerarCodigos($idUsuario)]);
            }
            $mfa->desactivar($idUsuario);
            $_SESSION['usuario']['mfa'] = false;
            $responder(200, ['status' => 'success']);

        default:
            $responder(400, ['status' => 'error', 'message' => 'Accion no reconocida']);
    }
}

// ---------------- Vista ----------------
$habilitado = $mfa->estaHabilitado($idUsuario);
$secreto = $habilitado ? '' : $mfa->secretoEnrolamiento();
$uri = $habilitado ? '' : Totp::uri($secreto, (string) ($usuario['correo'] ?? 'usuario'));
$restantes = $habilitado ? $mfa->codigosRestantes($idUsuario) : 0;
$https = SecurityHeaders::esHttps();
$e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex" />
    <title>DACHI | Seguridad de la cuenta</title>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@400,0..1&display=swap" rel="stylesheet" />
    <link href="../css/dachi-seguridad.css?v=20261209" rel="stylesheet" />
    <?= Csrf::head('../') ?>
</head>
<body class="sec-page">
    <header class="sec-top">
        <img src="../img/LG.png" alt="DACHI" class="sec-logo" />
        <?php if (!$obligatorio || $habilitado): ?>
            <a class="sec-back" href="<?= $e($destinoPanel) ?>"><span class="material-symbols-outlined">arrow_back</span>Volver a mi panel</a>
        <?php else: ?>
            <a class="sec-back" href="?logout=1"><span class="material-symbols-outlined">logout</span>Cerrar sesi&oacute;n</a>
        <?php endif; ?>
    </header>

    <main class="sec-main">
        <p class="sec-eyebrow">Cuenta &middot; <?= $e(ucfirst($rol)) ?></p>
        <h1>Seguridad y verificaci&oacute;n</h1>
        <p class="sec-lead">Protege tu cuenta con un segundo paso al iniciar sesi&oacute;n: aunque alguien conozca tu contrase&ntilde;a, no podr&aacute; entrar sin el c&oacute;digo de tu tel&eacute;fono.</p>

        <?php if ($obligatorio && !$habilitado): ?>
            <div class="sec-alert sec-alert--warn" role="alert">
                <span class="material-symbols-outlined">policy</span>
                <p><strong>Paso obligatorio para tu rol.</strong> Activa la verificaci&oacute;n en dos pasos para acceder al panel.</p>
            </div>
        <?php endif; ?>

        <section class="sec-status">
            <article class="sec-tile <?= $habilitado ? 'is-ok' : 'is-off' ?>">
                <span class="material-symbols-outlined"><?= $habilitado ? 'verified_user' : 'gpp_maybe' ?></span>
                <div><strong>Verificaci&oacute;n en dos pasos</strong><small><?= $habilitado ? 'Activa' : 'Desactivada' ?></small></div>
            </article>
            <article class="sec-tile <?= $https ? 'is-ok' : 'is-off' ?>">
                <span class="material-symbols-outlined"><?= $https ? 'lock' : 'lock_open' ?></span>
                <div><strong>Conexi&oacute;n</strong><small><?= $https ? 'Cifrada (HTTPS/TLS)' : 'Sin cifrar (HTTP local)' ?></small></div>
            </article>
            <article class="sec-tile is-ok">
                <span class="material-symbols-outlined">enhanced_encryption</span>
                <div><strong>Datos sensibles</strong><small>Cifrados en reposo (AES-256)</small></div>
            </article>
        </section>

        <?php if (!$habilitado): ?>
            <section class="sec-card" id="enrolar">
                <h2>Activar con tu app autenticadora</h2>
                <ol class="sec-steps">
                    <li><span>1</span><p>Instala <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong> o <strong>Authy</strong> en tu tel&eacute;fono.</p></li>
                    <li><span>2</span><p>Escanea este c&oacute;digo QR o escribe la clave manualmente.</p></li>
                    <li><span>3</span><p>Escribe el c&oacute;digo de 6 d&iacute;gitos que aparece en la app.</p></li>
                </ol>
                <div class="sec-enroll">
                    <div class="sec-qr" id="secQr" data-uri="<?= $e($uri) ?>" aria-label="C&oacute;digo QR para la app autenticadora" role="img"></div>
                    <div class="sec-enroll-side">
                        <label class="sec-label" for="secKey">Clave manual</label>
                        <div class="sec-key">
                            <code id="secKey"><?= $e(trim(chunk_split($secreto, 4, ' '))) ?></code>
                            <button type="button" class="sec-icon-btn" id="secCopy" aria-label="Copiar clave"><span class="material-symbols-outlined">content_copy</span></button>
                        </div>
                        <a class="sec-link" href="<?= $e($uri) ?>">Abrir en la app de este dispositivo</a>
                        <form class="sec-form" data-accion="activar">
                            <label class="sec-label" for="codigoActivar">C&oacute;digo de 6 d&iacute;gitos</label>
                            <input class="sec-input" id="codigoActivar" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" placeholder="000000" required />
                            <button class="sec-btn" type="submit"><span class="material-symbols-outlined">shield_lock</span>Activar verificaci&oacute;n</button>
                        </form>
                    </div>
                </div>
            </section>
        <?php else: ?>
            <section class="sec-card">
                <h2>Verificaci&oacute;n activa</h2>
                <p class="sec-muted">Te pediremos un c&oacute;digo de tu app cada vez que inicies sesi&oacute;n. C&oacute;digos de respaldo disponibles: <strong><?= (int) $restantes ?></strong> de 8.</p>
                <div class="sec-grid-2">
                    <form class="sec-form" data-accion="regenerar">
                        <label class="sec-label" for="codigoRegenerar">Nuevos c&oacute;digos de respaldo</label>
                        <input class="sec-input" id="codigoRegenerar" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="9" placeholder="C&oacute;digo actual" required />
                        <button class="sec-btn sec-btn--ghost" type="submit"><span class="material-symbols-outlined">autorenew</span>Generar c&oacute;digos</button>
                    </form>
                    <?php if (!$obligatorio): ?>
                        <form class="sec-form" data-accion="desactivar" data-confirmar="&iquest;Seguro que quieres desactivar la verificaci&oacute;n en dos pasos?">
                            <label class="sec-label" for="codigoDesactivar">Desactivar verificaci&oacute;n</label>
                            <input class="sec-input" id="codigoDesactivar" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="9" placeholder="C&oacute;digo actual" required />
                            <button class="sec-btn sec-btn--danger" type="submit"><span class="material-symbols-outlined">remove_moderator</span>Desactivar</button>
                        </form>
                    <?php else: ?>
                        <p class="sec-muted sec-note"><span class="material-symbols-outlined">info</span>Tu rol exige esta protecci&oacute;n, por eso no se puede desactivar.</p>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="sec-alert sec-alert--error" id="secError" role="alert" hidden></div>

        <section class="sec-card sec-codes" id="secCodes" hidden>
            <h2>Guarda tus c&oacute;digos de respaldo</h2>
            <p class="sec-muted">Cada c&oacute;digo sirve <strong>una sola vez</strong> si pierdes tu tel&eacute;fono. No volveremos a mostrarlos.</p>
            <ul id="secCodesList"></ul>
            <div class="sec-actions">
                <button class="sec-btn sec-btn--ghost" id="secCodesCopy" type="button"><span class="material-symbols-outlined">content_copy</span>Copiar</button>
                <a class="sec-btn" id="secContinue" href="<?= $e($destinoPanel) ?>">Ya los guard&eacute;, continuar</a>
            </div>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@2.0.4/dist/qrcode.min.js"
        integrity="sha384-o5vdFlIHJf1L/hUFEtj8tgNVtCT+02DKNT3MPA47wJ9Eo5HocC7qCL2YL+sWNsk8" crossorigin="anonymous"></script>
    <script src="../js/dachi-seguridad.js?v=20261209"></script>
</body>
</html>
