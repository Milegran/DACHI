<?php
/**
 * Configuracion de la cuenta (modal con secciones).
 * Lo incluye panel.php. Variables esperadas:
 *   $usuarioActual, $rolActual, $cuentaInfo, $ajustes
 * La logica vive en js/dachi-ajustes.js y el estilo en css/dachi-ajustes.css.
 */
$esConsumidorAjustes = $rolActual === 'consumidor';
// Rutas configurables: panel.php las usa por defecto; admin/productor pasan las suyas (AjustesHelper).
$bAj = $ajustesBase ?? '';
$endpointAj = $ajustesEndpoint ?? 'panel.php';
$seguridadAj = $ajustesSeguridad ?? 'public/seguridad.php';
$logoutAj = $ajustesLogout ?? '';
$etiquetaRolAj = ['admin' => 'Administrador', 'productor' => 'Productor', 'logistico' => 'Logístico', 'consumidor' => 'Consumidor'][$rolActual] ?? ucfirst($rolActual);
$fmtFecha = static function (?string $fecha): string {
    if (!$fecha) {
        return '';
    }
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    $ts = strtotime($fecha);
    return $ts ? date('j', $ts) . ' de ' . $meses[(int) date('n', $ts) - 1] . ' de ' . date('Y', $ts) : '';
};
$miembroDesde = $fmtFecha($cuentaInfo['registro'] ?? null);
$passCambiada = $fmtFecha($cuentaInfo['pass_cambiada'] ?? null);
$ctxAjustes = [
    'rol' => $rolActual,
    'endpoint' => $endpointAj,
    'seguridad' => $seguridadAj,
    'logout' => $logoutAj,
    'mfa' => (bool) ($cuentaInfo['mfa'] ?? false),
    'ajustes' => [
        'fontSize' => $ajustes['fontSize'] ?? 'mediano',
        'darkMode' => !empty($ajustes['darkMode']),
        'reduceMotion' => !empty($ajustes['reduceMotion']),
        'sortDefault' => $ajustes['sortDefault'] ?? 'relevancia',
        'cartAutoOpen' => !array_key_exists('cartAutoOpen', $ajustes) || !empty($ajustes['cartAutoOpen']),
    ],
];
$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<div aria-hidden="true" class="cfg-overlay" hidden id="settingsModal">
    <div aria-labelledby="cfgTitle" aria-modal="true" class="cfg-dialog" role="dialog">
        <aside class="cfg-side">
            <div class="cfg-side-head">
                <span class="cfg-avatar avatar-initial" aria-hidden="true">?</span>
                <div class="cfg-side-id">
                    <p class="cfg-side-name" id="cfgSideName"><?= $e(trim(($usuarioActual['nombre'] ?? '') . ' ' . ($usuarioActual['apellido'] ?? ''))) ?></p>
                    <p class="cfg-side-mail"><?= $e($usuarioActual['correo'] ?? '') ?></p>
                </div>
            </div>
            <nav aria-label="Secciones de configuraci&oacute;n" class="cfg-tabs" role="tablist">
                <button aria-selected="true" class="cfg-tab" data-tab="cuenta" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">person</span>Mi cuenta</button>
                <button aria-selected="false" class="cfg-tab" data-tab="seguridad" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">shield_lock</span>Seguridad<?php if (empty($cuentaInfo['mfa'])): ?><span class="cfg-tab-dot" title="Recomendaci&oacute;n pendiente"></span><?php endif; ?></button>
                <button aria-selected="false" class="cfg-tab" data-tab="apariencia" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">palette</span>Apariencia</button>
                <?php if ($esConsumidorAjustes): ?>
                    <button aria-selected="false" class="cfg-tab" data-tab="direccion" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">location_on</span>Direcci&oacute;n</button>
                    <button aria-selected="false" class="cfg-tab" data-tab="pagos" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">account_balance</span>Datos bancarios</button>
                    <button aria-selected="false" class="cfg-tab" data-tab="compras" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span>Compras</button>
                <?php endif; ?>
                <button aria-selected="false" class="cfg-tab" data-tab="privacidad" role="tab" type="button"><span class="material-symbols-outlined" aria-hidden="true">policy</span>Privacidad y ayuda</button>
            </nav>
            <button class="cfg-logout" onclick="logout()" type="button"><span class="material-symbols-outlined" aria-hidden="true">logout</span>Cerrar sesi&oacute;n</button>
        </aside>

        <div class="cfg-main">
            <header class="cfg-main-head">
                <div>
                    <p class="cfg-eyebrow">Configuraci&oacute;n</p>
                    <h2 id="cfgTitle">Mi cuenta</h2>
                </div>
                <button aria-label="Cerrar configuraci&oacute;n" class="cfg-close" onclick="closeSettingsModal()" type="button"><span class="material-symbols-outlined">close</span></button>
            </header>

            <div class="cfg-body">
                <!-- ============ MI CUENTA ============ -->
                <div class="cfg-panel" data-panel="cuenta" role="tabpanel">
                    <div class="cfg-profile">
                        <span class="cfg-avatar cfg-avatar-lg avatar-initial" aria-hidden="true">?</span>
                        <div>
                            <p class="cfg-profile-name" id="cfgProfileName"><?= $e(trim(($usuarioActual['nombre'] ?? '') . ' ' . ($usuarioActual['apellido'] ?? ''))) ?></p>
                            <p class="cfg-profile-meta">
                                <span class="cfg-chip"><?= $e($etiquetaRolAj) ?></span>
                                <?php if ($miembroDesde): ?><span>Miembro desde el <?= $e($miembroDesde) ?></span><?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <?php $fotoInicial = $usuarioActual['nombre'] ?? '?'; require __DIR__ . '/foto_perfil_campo.php'; ?>
                    <form class="cfg-card" id="cfgPerfilForm" novalidate>
                        <div class="cfg-card-head">
                            <h3>Datos personales</h3>
                            <p><?= $esConsumidorAjustes ? 'As&iacute; te ver&aacute;n los productores y repartidores en tus pedidos.' : 'As&iacute; apareces en DACHI.' ?></p>
                        </div>
                        <div class="cfg-grid-2">
                            <label class="cfg-field"><span>Nombre</span><input autocomplete="given-name" id="cfgNombre" maxlength="60" required type="text" value="<?= $e($usuarioActual['nombre'] ?? '') ?>" /></label>
                            <label class="cfg-field"><span>Apellido</span><input autocomplete="family-name" id="cfgApellido" maxlength="60" type="text" value="<?= $e($usuarioActual['apellido'] ?? '') ?>" /></label>
                            <label class="cfg-field"><span>Tel&eacute;fono</span><input autocomplete="tel" id="cfgTelefono" inputmode="numeric" maxlength="9" pattern="\d{8,9}" type="tel" value="<?= $e($usuarioActual['telefono'] ?? '') ?>" /><small>8 o 9 d&iacute;gitos, sin guiones.</small></label>
                            <label class="cfg-field"><span>Correo</span><input disabled type="email" value="<?= $e($usuarioActual['correo'] ?? '') ?>" /><small>Identifica tu cuenta y no se puede cambiar.</small></label>
                        </div>
                        <div class="cfg-actions">
                            <p class="cfg-msg" id="cfgPerfilMsg" role="status"></p>
                            <button class="cfg-btn" type="submit"><span class="material-symbols-outlined" aria-hidden="true">save</span>Guardar cambios</button>
                        </div>
                    </form>

                    <?php if ($esConsumidorAjustes): ?>
                        <a class="cfg-row" href="<?= $e($bAj) ?>public/seguimiento.php">
                            <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">location_on</span>
                            <span class="cfg-row-text"><strong>Direcci&oacute;n de entrega</strong><small>D&oacute;nde recibes tus pedidos del campo.</small></span>
                            <span class="cfg-row-go material-symbols-outlined" aria-hidden="true">chevron_right</span>
                        </a>
                        <a class="cfg-row" href="<?= $e($bAj) ?>public/seguimiento.php">
                            <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">package_2</span>
                            <span class="cfg-row-text"><strong>Mis pedidos</strong><small>Estado, historial y seguimiento de entregas.</small></span>
                            <span class="cfg-row-go material-symbols-outlined" aria-hidden="true">chevron_right</span>
                        </a>
                    <?php endif; ?>
                </div>

                <!-- ============ SEGURIDAD ============ -->
                <div class="cfg-panel" data-panel="seguridad" hidden role="tabpanel">
                    <div class="cfg-score is-warn" id="cfgScore">
                        <span class="material-symbols-outlined cfg-score-icon" aria-hidden="true" id="cfgScoreIcon">gpp_maybe</span>
                        <div>
                            <p class="cfg-score-title" id="cfgScoreTitle">Revisando tu seguridad&hellip;</p>
                            <p class="cfg-score-text" id="cfgScoreText"></p>
                        </div>
                    </div>

                    <div class="cfg-card" id="cfgMfaCard">
                        <div class="cfg-card-head cfg-card-head-row">
                            <div>
                                <h3>Verificaci&oacute;n en dos pasos</h3>
                                <p>Un c&oacute;digo de 6 d&iacute;gitos de tu app al iniciar sesi&oacute;n. Aunque alguien sepa tu contrase&ntilde;a, no podr&aacute; entrar.</p>
                            </div>
                            <span class="cfg-pill is-off" id="cfgMfaPill">&hellip;</span>
                        </div>

                        <!-- Activar -->
                        <div class="cfg-mfa-enroll" hidden id="cfgMfaEnroll">
                            <ol class="cfg-steps">
                                <li>Instala <strong>Google Authenticator</strong>, <strong>Microsoft Authenticator</strong> o <strong>Authy</strong>.</li>
                                <li>Escanea el c&oacute;digo QR o escribe la clave manual.</li>
                                <li>Escribe el c&oacute;digo de 6 d&iacute;gitos que muestra la app.</li>
                            </ol>
                            <div class="cfg-enroll-grid">
                                <div aria-label="C&oacute;digo QR para tu app autenticadora" class="cfg-qr" id="cfgQr" role="img"></div>
                                <div class="cfg-enroll-side">
                                    <span class="cfg-label">Clave manual</span>
                                    <div class="cfg-key"><code id="cfgKey"></code><button aria-label="Copiar clave" class="cfg-icon-btn" id="cfgKeyCopy" type="button"><span class="material-symbols-outlined">content_copy</span></button></div>
                                    <form class="cfg-mfa-form" data-accion="activar">
                                        <label class="cfg-field"><span>C&oacute;digo de 6 d&iacute;gitos</span><input autocomplete="one-time-code" inputmode="numeric" maxlength="6" name="codigo" pattern="\d{6}" placeholder="000000" required /></label>
                                        <button class="cfg-btn" type="submit"><span class="material-symbols-outlined" aria-hidden="true">shield_lock</span>Activar verificaci&oacute;n</button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Activa: gestionar -->
                        <div class="cfg-mfa-manage" hidden id="cfgMfaManage">
                            <p class="cfg-muted" id="cfgMfaRestantes"></p>
                            <div class="cfg-grid-2">
                                <form class="cfg-mfa-form" data-accion="regenerar">
                                    <label class="cfg-field"><span>Nuevos c&oacute;digos de respaldo</span><input autocomplete="one-time-code" inputmode="numeric" maxlength="9" name="codigo" placeholder="C&oacute;digo de tu app" required /></label>
                                    <button class="cfg-btn cfg-btn-ghost" type="submit"><span class="material-symbols-outlined" aria-hidden="true">autorenew</span>Generar c&oacute;digos</button>
                                </form>
                                <form class="cfg-mfa-form" data-accion="desactivar" id="cfgMfaOffForm">
                                    <label class="cfg-field"><span>Desactivar verificaci&oacute;n</span><input autocomplete="one-time-code" inputmode="numeric" maxlength="9" name="codigo" placeholder="C&oacute;digo de tu app" required /></label>
                                    <button class="cfg-btn cfg-btn-danger" type="submit"><span class="material-symbols-outlined" aria-hidden="true">remove_moderator</span>Desactivar</button>
                                </form>
                                <p class="cfg-muted cfg-note" hidden id="cfgMfaObligatorio"><span class="material-symbols-outlined" aria-hidden="true">info</span>Tu rol exige esta protecci&oacute;n, por eso no se puede desactivar.</p>
                            </div>
                        </div>

                        <!-- Codigos de respaldo recien generados -->
                        <div class="cfg-codes" hidden id="cfgCodes">
                            <p><strong>Guarda tus c&oacute;digos de respaldo.</strong> Cada uno sirve una sola vez si pierdes tu tel&eacute;fono. No volveremos a mostrarlos.</p>
                            <ul id="cfgCodesList"></ul>
                            <button class="cfg-btn cfg-btn-ghost" id="cfgCodesCopy" type="button"><span class="material-symbols-outlined" aria-hidden="true">content_copy</span>Copiar c&oacute;digos</button>
                        </div>
                        <p class="cfg-msg" id="cfgMfaMsg" role="status"></p>
                    </div>
                    <form class="cfg-card" id="cfgPassForm" novalidate>
                        <div class="cfg-card-head">
                            <h3>Cambiar contrase&ntilde;a</h3>
                            <p><?= $passCambiada ? 'La cambiaste por &uacute;ltima vez el ' . $e($passCambiada) . '.' : 'Usa una contrase&ntilde;a que no utilices en otros sitios.' ?></p>
                        </div>
                        <label class="cfg-field"><span>Contrase&ntilde;a actual</span>
                            <span class="cfg-pass"><input autocomplete="current-password" id="cfgPassActual" required type="password" /><button aria-label="Mostrar contrase&ntilde;a" class="cfg-eye" type="button"><span class="material-symbols-outlined">visibility</span></button></span>
                        </label>
                        <div class="cfg-grid-2">
                            <label class="cfg-field"><span>Nueva contrase&ntilde;a</span>
                                <span class="cfg-pass"><input autocomplete="new-password" id="cfgPassNueva" required type="password" /><button aria-label="Mostrar contrase&ntilde;a" class="cfg-eye" type="button"><span class="material-symbols-outlined">visibility</span></button></span>
                            </label>
                            <label class="cfg-field"><span>Confirmar nueva contrase&ntilde;a</span>
                                <span class="cfg-pass"><input autocomplete="new-password" id="cfgPassConfirm" required type="password" /><button aria-label="Mostrar contrase&ntilde;a" class="cfg-eye" type="button"><span class="material-symbols-outlined">visibility</span></button></span>
                            </label>
                        </div>
                        <div class="cfg-meter" aria-hidden="true"><span id="cfgMeterBar"></span></div>
                        <ul class="cfg-reqs" id="cfgReqs">
                            <li data-req="len">8 caracteres o m&aacute;s</li>
                            <li data-req="upper">Una may&uacute;scula</li>
                            <li data-req="lower">Una min&uacute;scula</li>
                            <li data-req="num">Un n&uacute;mero</li>
                            <li data-req="sym">Un s&iacute;mbolo (!@#$%&amp;*_-)</li>
                            <li data-req="match">Ambas coinciden</li>
                        </ul>
                        <div class="cfg-actions">
                            <p class="cfg-msg" id="cfgPassMsg" role="status"></p>
                            <button class="cfg-btn" type="submit"><span class="material-symbols-outlined" aria-hidden="true">key</span>Actualizar contrase&ntilde;a</button>
                        </div>
                    </form>

                    <div class="cfg-card">
                        <div class="cfg-card-head cfg-card-head-row">
                            <div>
                                <h3>Dispositivos con sesi&oacute;n abierta</h3>
                                <p>Si no reconoces alguno, cierra las dem&aacute;s sesiones y cambia tu contrase&ntilde;a.</p>
                            </div>
                        </div>
                        <ul class="cfg-devices" id="cfgDevices"><li class="cfg-devices-empty">Cargando&hellip;</li></ul>
                        <div class="cfg-actions">
                            <p class="cfg-msg" id="cfgDevicesMsg" role="status"></p>
                            <button class="cfg-btn cfg-btn-ghost" id="cfgCloseOthers" type="button"><span class="material-symbols-outlined" aria-hidden="true">devices_off</span>Cerrar sesi&oacute;n en los dem&aacute;s</button>
                        </div>
                    </div>
                </div>

                <!-- ============ APARIENCIA ============ -->
                <div class="cfg-panel" data-panel="apariencia" hidden role="tabpanel">
                    <div class="cfg-card">
                        <div class="cfg-card-head">
                            <h3>Tama&ntilde;o del texto</h3>
                            <p><?= $esConsumidorAjustes ? 'Se aplica en toda la tienda.' : 'Se aplica en todo el panel.' ?></p>
                        </div>
                        <div class="cfg-segment" role="radiogroup" aria-label="Tama&ntilde;o del texto">
                            <label><input name="cfgFont" type="radio" value="pequeno" /><span><b style="font-size:14px">Aa</b>Peque&ntilde;o</span></label>
                            <label><input name="cfgFont" type="radio" value="mediano" /><span><b style="font-size:18px">Aa</b>Mediano</span></label>
                            <label><input name="cfgFont" type="radio" value="grande" /><span><b style="font-size:22px">Aa</b>Grande</span></label>
                        </div>
                    </div>
                    <div class="cfg-card">
                        <div class="cfg-card-head">
                            <h3>Tema</h3>
                            <p>El modo oscuro reduce el brillo por la noche.</p>
                        </div>
                        <div class="cfg-themes" role="radiogroup" aria-label="Tema">
                            <label><input name="cfgTheme" type="radio" value="light" /><span><i class="cfg-theme-prev is-light"></i>Claro</span></label>
                            <label><input name="cfgTheme" type="radio" value="dark" /><span><i class="cfg-theme-prev is-dark"></i>Oscuro</span></label>
                        </div>
                    </div>
                    <div class="cfg-card">
                        <label class="cfg-switch-row">
                            <span><strong>Reducir animaciones</strong><small>Quita desplazamientos y efectos de movimiento.</small></span>
                            <input class="cfg-switch" id="cfgReduceMotion" type="checkbox" />
                        </label>
                    </div>
                    <p class="cfg-msg cfg-autosave" id="cfgAparienciaMsg" role="status">Los cambios se guardan autom&aacute;ticamente en este navegador.</p>
                </div>

                <?php if ($esConsumidorAjustes): ?>
                    <!-- ============ DIRECCION ============ -->
                    <div class="cfg-panel" data-panel="direccion" hidden role="tabpanel" data-api="<?= $e($bAj) ?>public/api/consumidor_datos.php">
                        <form class="cfg-card" id="cdDirForm" novalidate>
                            <div class="cfg-card-head">
                                <h3>Direcci&oacute;n de entrega</h3>
                                <p>Aqu&iacute; recibir&aacute;s tus pedidos. Puedes cambiarla cuando quieras.</p>
                            </div>
                            <div class="cfg-grid-2">
                                <label class="cfg-field"><span>Provincia</span><select id="cdProv" required><option value="">Elige la provincia</option></select></label>
                                <label class="cfg-field"><span>Distrito</span><select id="cdDist" disabled required><option value="">Elige el distrito</option></select></label>
                                <label class="cfg-field"><span>Corregimiento</span><select id="cdCorr" disabled required><option value="">Elige el corregimiento</option></select></label>
                                <label class="cfg-field"><span>Calle, casa</span><input id="cdDetalle" maxlength="250" required type="text" /></label>
                            </div>
                            <label class="cfg-field"><span>Punto de referencia (opcional)</span><input id="cdRef" maxlength="250" type="text" /></label>
                            <div class="cfg-actions">
                                <p class="cfg-msg" id="cdDirMsg" role="status"></p>
                                <button class="cfg-btn" type="submit"><span class="material-symbols-outlined" aria-hidden="true">save</span>Guardar direcci&oacute;n</button>
                            </div>
                        </form>
                    </div>

                    <!-- ============ DATOS BANCARIOS ============ -->
                    <div class="cfg-panel" data-panel="pagos" hidden role="tabpanel">
                        <div class="cfg-card" id="cdReauth" hidden>
                            <div class="cfg-card-head"><h3>Confirma tu contrase&ntilde;a</h3><p>Por tu seguridad, ingr&eacute;sala de nuevo para continuar.</p></div>
                            <label class="cfg-field"><span>Contrase&ntilde;a</span><input autocomplete="current-password" id="cdReauthPass" type="password" /></label>
                            <div class="cfg-actions"><p class="cfg-msg" id="cdReauthMsg" role="status"></p><button class="cfg-btn" id="cdReauthOk" type="button">Confirmar</button></div>
                        </div>

                        <div class="cfg-card">
                            <div class="cfg-card-head">
                                <h3>Cuenta bancaria</h3>
                                <p>Para pagar por transferencia. El n&uacute;mero se guarda cifrado y solo ver&aacute;s los &uacute;ltimos 4 d&iacute;gitos.</p>
                            </div>
                            <div class="cfg-row" id="cdCuentaActual" hidden>
                                <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">account_balance</span>
                                <span class="cfg-row-text"><strong id="cdCuentaTitulo"></strong><small id="cdCuentaSub"></small></span>
                                <button class="cfg-btn cfg-btn-danger" id="cdCuentaQuitar" type="button">Quitar</button>
                            </div>
                            <form id="cdCuentaForm" novalidate>
                                <div class="cfg-grid-2">
                                    <label class="cfg-field"><span>Banco</span><select id="cdBanco" required><option value="">Elige el banco</option></select></label>
                                    <label class="cfg-field"><span>Tipo de cuenta</span><select id="cdTipo" required><option value="">Elige el tipo</option><option>Ahorros</option><option>Corriente</option></select></label>
                                    <label class="cfg-field"><span>Titular</span><input autocomplete="off" id="cdTitular" maxlength="80" required type="text" /></label>
                                    <label class="cfg-field"><span>N&uacute;mero de cuenta</span><input autocomplete="off" id="cdNumCuenta" inputmode="numeric" maxlength="24" required type="text" /></label>
                                </div>
                                <div class="cfg-actions">
                                    <p class="cfg-msg" id="cdCuentaMsg" role="status"></p>
                                    <button class="cfg-btn" id="cdCuentaGuardar" type="submit"><span class="material-symbols-outlined" aria-hidden="true">save</span>Guardar cuenta</button>
                                </div>
                            </form>
                        </div>

                        <div class="cfg-card">
                            <div class="cfg-card-head">
                                <h3>Tarjeta Visa o Mastercard</h3>
                                <p>Guardamos solo el titular, la marca, el vencimiento y los &uacute;ltimos 4 d&iacute;gitos. Nunca guardamos el n&uacute;mero completo ni el CVV.</p>
                            </div>
                            <div class="cfg-row" id="cdTarjetaActual" hidden>
                                <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">credit_card</span>
                                <span class="cfg-row-text"><strong id="cdTarjetaTitulo"></strong><small id="cdTarjetaSub"></small></span>
                                <button class="cfg-btn cfg-btn-danger" id="cdTarjetaQuitar" type="button">Quitar</button>
                            </div>
                            <form id="cdTarjetaForm" novalidate>
                                <div class="cfg-grid-2">
                                    <label class="cfg-field"><span>Titular de la tarjeta</span><input autocomplete="off" id="cdTarTitular" maxlength="80" placeholder="NOMBRE EN LA TARJETA" required style="text-transform:uppercase" type="text" /></label>
                                    <label class="cfg-field"><span>N&uacute;mero de tarjeta</span><input autocomplete="off" id="cdTarNumero" inputmode="numeric" maxlength="19" placeholder="0000 0000 0000 0000" required type="text" /></label>
                                    <label class="cfg-field"><span>Vencimiento</span><input autocomplete="off" id="cdTarVence" inputmode="numeric" maxlength="5" placeholder="MM/AA" required type="text" /></label>
                                </div>
                                <div class="cfg-actions">
                                    <p class="cfg-msg" id="cdTarjetaMsg" role="status"></p>
                                    <button class="cfg-btn" id="cdTarjetaGuardar" type="submit"><span class="material-symbols-outlined" aria-hidden="true">save</span>Guardar tarjeta</button>
                                </div>
                            </form>
                        </div>

                        <div class="cfg-card">
                            <div class="cfg-card-head">
                                <h3>Yappy</h3>
                                <p>Tu n&uacute;mero de Yappy para pagar tus pedidos m&aacute;s r&aacute;pido.</p>
                            </div>
                            <div class="cfg-row" id="cdYappyActual" hidden>
                                <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">smartphone</span>
                                <span class="cfg-row-text"><strong id="cdYappyTitulo"></strong><small>Se usa al elegir Yappy como forma de pago.</small></span>
                                <button class="cfg-btn cfg-btn-danger" id="cdYappyQuitar" type="button">Quitar</button>
                            </div>
                            <form id="cdYappyForm" novalidate>
                                <label class="cfg-field"><span>N&uacute;mero Yappy</span><input autocomplete="tel" id="cdYappy" inputmode="numeric" maxlength="9" placeholder="6000-0000" required type="tel" /></label>
                                <div class="cfg-actions">
                                    <p class="cfg-msg" id="cdYappyMsg" role="status"></p>
                                    <button class="cfg-btn" type="submit"><span class="material-symbols-outlined" aria-hidden="true">save</span>Guardar Yappy</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    <!-- ============ COMPRAS ============ -->
                    <div class="cfg-panel" data-panel="compras" hidden role="tabpanel">
                        <div class="cfg-card">
                            <div class="cfg-card-head">
                                <h3>Cat&aacute;logo</h3>
                                <p>C&oacute;mo quieres ver los productos al entrar.</p>
                            </div>
                            <label class="cfg-field"><span>Orden predeterminado</span>
                                <select id="cfgSortDefault">
                                    <option value="relevancia">M&aacute;s relevantes</option>
                                    <option value="descuento">Mayor descuento primero</option>
                                    <option value="precio-asc">Precio: menor a mayor</option>
                                    <option value="precio-desc">Precio: mayor a menor</option>
                                    <option value="valoracion">Mejor valorados</option>
                                    <option value="nombre">Nombre (A-Z)</option>
                                </select>
                            </label>
                        </div>
                        <div class="cfg-card">
                            <label class="cfg-switch-row">
                                <span><strong>Abrir el carrito al agregar un producto</strong><small>Si lo desactivas, ver&aacute;s solo un aviso breve y seguir&aacute;s comprando.</small></span>
                                <input class="cfg-switch" id="cfgCartAutoOpen" type="checkbox" />
                            </label>
                        </div>
                        <a class="cfg-row" href="<?= $e($bAj) ?>public/carrito.php">
                            <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                            <span class="cfg-row-text"><strong>Ir al carrito</strong><small>Revisa cantidades y el m&eacute;todo de pago.</small></span>
                            <span class="cfg-row-go material-symbols-outlined" aria-hidden="true">chevron_right</span>
                        </a>
                        <p class="cfg-msg cfg-autosave" id="cfgComprasMsg" role="status">Los cambios se guardan autom&aacute;ticamente en este navegador.</p>
                    </div>
                <?php endif; ?>

                <!-- ============ PRIVACIDAD Y AYUDA ============ -->
                <div class="cfg-panel" data-panel="privacidad" hidden role="tabpanel">
                    <div class="cfg-card">
                        <div class="cfg-card-head">
                            <h3>Tus datos en DACHI</h3>
                            <p>Tus datos sensibles se guardan cifrados y solo los usamos para gestionar tus compras y entregas. Nunca guardamos el n&uacute;mero completo de tu tarjeta.</p>
                        </div>
                    </div>
                    <a class="cfg-row" href="<?= $e($bAj) ?>public/privacidad.php">
                        <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">privacy_tip</span>
                        <span class="cfg-row-text"><strong>Pol&iacute;tica de privacidad</strong><small>Qu&eacute; datos recopilamos y c&oacute;mo los protegemos.</small></span>
                        <span class="cfg-row-go material-symbols-outlined" aria-hidden="true">chevron_right</span>
                    </a>
                    <a class="cfg-row" href="<?= $e($bAj) ?>public/terminos.php">
                        <span class="cfg-row-icon material-symbols-outlined" aria-hidden="true">gavel</span>
                        <span class="cfg-row-text"><strong>T&eacute;rminos y condiciones</strong><small>Reglas de compra, entregas y devoluciones.</small></span>
                        <span class="cfg-row-go material-symbols-outlined" aria-hidden="true">chevron_right</span>
                    </a>
                    <button class="cfg-row" onclick="logout()" type="button">
                        <span class="cfg-row-icon cfg-row-icon-danger material-symbols-outlined" aria-hidden="true">logout</span>
                        <span class="cfg-row-text"><strong>Cerrar sesi&oacute;n</strong><small>Salir de DACHI en este dispositivo.</small></span>
                        <span class="cfg-row-go material-symbols-outlined" aria-hidden="true">chevron_right</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script id="cfgContext" type="application/json"><?= json_encode($ctxAjustes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
