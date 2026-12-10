/* ============================================================
   dachi-auth.js  |  Aplicación de autenticación DACHI (v3)
   - Hookup de login (login.php) y registro (registro.php)
   - Peticiones fetch a la API JSON: public/api/auth.php
   - CSRF: window.DACHI_CSRF (inyectado por el servidor)
   - CAPTCHA adaptativo (Turnstile): solo si window.DACHI_TURNSTILE_KEY
   - Google OAuth: enlaza a window.DACHI_GOOGLE_URL si está definido
   ============================================================ */
(function () {
    "use strict";

    var API = window.DACHI_API || "public/api/auth.php";
    var captchaState = { active: false, token: null };

    function $(id) {
        return document.getElementById(id);
    }

    function showAlert(id, message, type) {
        var el = $(id);
        if (!el) {
            return;
        }
        el.textContent = message || "";
        el.className = "auth-alert auth-alert--" + (type || "error");
        el.classList.remove("auth-hidden");
    }

    function hideAlert(id) {
        var el = $(id);
        if (el) {
            el.classList.add("auth-hidden");
            el.textContent = "";
        }
    }

    function isValidEmail(value) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && value.length <= 150;
    }

    function isValidName(value) {
        return /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]{1,15}$/.test(value);
    }

    function esCedulaValida(value) {
        var digitos = (value.match(/\d/g) || []).length;
        var guiones = (value.match(/-/g) || []).length;
        return /^[0-9-]+$/.test(value) && guiones <= 2 && digitos >= 1 && digitos <= 13;
    }

    function esNombreValido(value) {
        return /^[A-Za-zÁÉÍÓÚáéíóúÑñ ]+$/.test(value) && value.length <= 15;
    }

    function isValidPassword(value) {
        return value.length >= 8
            && /[A-Z]/.test(value)
            && /[a-z]/.test(value)
            && /[0-9]/.test(value)
            && /[!@#$%&*_-]/.test(value);
    }

    function nivelFortalezaPassword(value) {
        if (value === "") {
            return 0;
        }
        var criterios = 0;
        var longitud = value.length;
        if (/[A-Z]/.test(value)) { criterios += 1; }
        if (/[a-z]/.test(value)) { criterios += 1; }
        if (/[0-9]/.test(value)) { criterios += 1; }
        if (/[!@#$%&*_-]/.test(value)) { criterios += 1; }
        if (criterios <= 2) { return 1; }
        if (criterios === 3) { return 2; }
        if (longitud >= 12) { return 4; }
        return 3;
    }

    var etiquetasFortaleza = {
        1: "Muy débil",
        2: "Débil",
        3: "Buena",
        4: "Muy segura"
    };
    var iconosFortaleza = {
        1: "",
        2: "",
        3: "",
        4: " "
    };

    function actualizarFortaleza(inputId, fillId, labelId) {
        var input = $(inputId);
        var fill = $(fillId);
        var label = $(labelId);
        if (!input || !fill || !label) {
            return;
        }
        var nivel = nivelFortalezaPassword(input.value);
        var meter = fill.closest ? fill.closest(".auth-password-meter") : null;
        var base = ["auth-strength--0", "auth-strength--1", "auth-strength--2", "auth-strength--3", "auth-strength--4"];
        for (var i = 0; i < base.length; i++) {
            if (meter) {
                meter.classList.remove(base[i]);
            }
        }
        if (meter) {
            meter.classList.add("auth-strength--" + (nivel > 4 ? 4 : nivel));
        }
        if (nivel === 0) {
            label.textContent = "";
            return;
        }
        label.textContent = iconosFortaleza[nivel] + etiquetasFortaleza[nivel];
    }

    function enlazarMedidorContrasena(inputId, fillId, labelId) {
        var input = $(inputId);
        if (!input) {
            return;
        }
        input.addEventListener("input", function () {
            actualizarFortaleza(inputId, fillId, labelId);
        });
        actualizarFortaleza(inputId, fillId, labelId);
    }

    function actualizarChecksPassword(listId, value) {
        var list = $(listId);
        if (!list) {
            return;
        }
        var items = list.querySelectorAll("li");
        var rules = {
            len: value.length >= 8,
            upper: /[A-Z]/.test(value),
            lower: /[a-z]/.test(value),
            num: /[0-9]/.test(value),
            sym: /[!@#$%&*_-]/.test(value)
        };
        for (var i = 0; i < items.length; i++) {
            var rule = items[i].getAttribute("data-rule");
            if (rule && rules.hasOwnProperty(rule)) {
                if (rules[rule]) {
                    items[i].classList.add("is-met");
                } else {
                    items[i].classList.remove("is-met");
                }
            }
        }
    }

    function enlazarChecksPassword(inputId, listId) {
        var input = $(inputId);
        var list = $(listId);
        if (!input || !list) {
            return;
        }
        input.addEventListener("focus", function () {
            list.classList.add("is-visible");
            actualizarChecksPassword(listId, input.value);
        });
        input.addEventListener("input", function () {
            list.classList.add("is-visible");
            actualizarChecksPassword(listId, input.value);
        });
        input.addEventListener("blur", function () {
            if (input.value === "") {
                list.classList.remove("is-visible");
            }
        });
    }

    function isValidRecoveryCode(value) {
        return /^\d{6}$/.test(value);
    }

    /* ------------------------------------------------------------
       Turnstile: carga perezosa del widget solo si hay sitio config.
       Sin clave (local) se muestra un aviso y el flujo continúa; el
       servidor no exige token cuando no hay secret_key.
       ------------------------------------------------------------ */
    function loadTurnstileScript() {
        if (window.turnstile) {
            return Promise.resolve();
        }
        return new Promise(function (resolve, reject) {
            var s = document.createElement("script");
            s.src = "https://challenges.cloudflare.com/turnstile/v0/api.js";
            s.async = true;
            s.onload = resolve;
            s.onerror = function () {
                reject(new Error("No se pudo cargar la verificación de seguridad."));
            };
            document.head.appendChild(s);
        });
    }

    function activarCaptcha(containerId) {
        if (captchaState.active) {
            return;
        }
        captchaState.active = true;
        var box = $(containerId);
        if (!box) {
            return;
        }
        box.classList.remove("auth-hidden");
        box.innerHTML = '<div class="auth-captcha-placeholder">Verificación de seguridad requerida</div>';

        if (!window.DACHI_TURNSTILE_KEY) {
            return;
        }

        loadTurnstileScript().then(function () {
            box.innerHTML = "";
            if (window.turnstile) {
                window.turnstile.render(box, {
                    sitekey: window.DACHI_TURNSTILE_KEY,
                    callback: function (token) {
                        captchaState.token = token;
                    },
                    "expired-callback": function () {
                        captchaState.token = null;
                    },
                    "error-callback": function () {
                        captchaState.token = null;
                    }
                });
            }
        }).catch(function (err) {
            box.innerHTML = '<div class="auth-captcha-placeholder">' + (err.message || "Verificación no disponible.") + "</div>";
        });
    }

    /* ------------------------------------------------------------
       Envío a la API (FormData + CSRF + token Turnstile)
       ------------------------------------------------------------ */
    function enviar(datos) {
        var body = new FormData();
        Object.keys(datos).forEach(function (k) {
            var v = datos[k];
            if (v === undefined || v === null) {
                return;
            }
            body.append(k, typeof v === "boolean" ? (v ? "1" : "0") : String(v));
        });
        if (captchaState.token) {
            body.append("cf-turnstile-response", captchaState.token);
        }
        body.append("csrf_token", window.DACHI_CSRF || "");
        return fetch(API, { method: "POST", body: body }).then(function (res) {
            return res.json();
        });
    }

    function tratarError(data, errorBox, captchaBox) {
        showAlert(errorBox, data.message || "No se pudo completar la solicitud.");
        if (data.captcha) {
            activarCaptcha(captchaBox);
        }
    }

    /* ------------------------------------------------------------
       Alternar visibilidad de la contraseña (login/registro)
       ------------------------------------------------------------ */
    window.DACHI_togglePassword = function (inputId, labelId) {
        var input = $(inputId);
        var label = $(labelId);
        if (!input) {
            return;
        }
        if (input.type === "password") {
            input.type = "text";
            if (label) {
                label.textContent = "Ocultar";
            }
        } else {
            input.type = "password";
            if (label) {
                label.textContent = "Mostrar";
            }
        }
    };

    window.DACHI_google = function (errorBox) {
        if (window.DACHI_GOOGLE_URL) {
            window.location.href = window.DACHI_GOOGLE_URL;
            return;
        }
        showAlert(errorBox, "El acceso con Google estará disponible próximamente.");
    };

    /* ============================================================
       BLOQUE LOGIN (login.php)
       ============================================================ */
    window.DACHI_login = function (e) {
        e.preventDefault();
        var errorBox = "lg-error";
        hideAlert(errorBox);
        hideAlert("lg-success");

        var correo = $("lg-email").value.trim();
        var contrasena = $("lg-password").value;

        if (!correo || !contrasena) {
            showAlert(errorBox, "Debe completar todos los campos");
            return;
        }
        if (!isValidEmail(correo)) {
            showAlert(errorBox, "Ingrese un correo electrónico válido");
            return;
        }

        var btn = e.submitter || e.target.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
        }

        enviar({
            accion: "login",
            correo: correo,
            contrasena: contrasena,
            recordar: $("lg-remember").checked
        }).then(function (data) {
            if (data.status === "success" && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            if (data.status === "mfa") {
                $("lg-password").value = "";
                window.DACHI_mostrarMfa();
                return;
            }
            tratarError(data, errorBox, "lg-captcha");
        }).catch(function () {
            showAlert(errorBox, "Error de conexión con el servidor.");
        }).finally(function () {
            if (btn) {
                btn.disabled = false;
            }
        });
    };

    /* ============================================================
       BLOQUE VERIFICACIÓN EN DOS PASOS (MFA / TOTP)
       ============================================================ */
    var mfaRespaldo = false;

    window.DACHI_mostrarMfa = function () {
        hideAlert("lg-mfa-error");
        $("lg-form").classList.add("auth-hidden");
        $("lg-recovery").classList.add("auth-hidden");
        $("lg-mfa").classList.remove("auth-hidden");
        var input = $("lg-mfa-code");
        input.value = "";
        setTimeout(function () { input.focus(); }, 50);
    };

    window.DACHI_cancelarMfa = function () {
        $("lg-mfa").classList.add("auth-hidden");
        $("lg-form").classList.remove("auth-hidden");
    };

    window.DACHI_usarRespaldoMfa = function () {
        mfaRespaldo = !mfaRespaldo;
        var input = $("lg-mfa-code");
        input.value = "";
        input.maxLength = mfaRespaldo ? 9 : 6;
        input.inputMode = mfaRespaldo ? "text" : "numeric";
        input.placeholder = mfaRespaldo ? "XXXX-XXXX" : "000000";
        input.removeAttribute("pattern");
        $("lg-mfa-label").textContent = mfaRespaldo ? "Código de respaldo" : "Código de verificación";
        $("lg-mfa-toggle").textContent = mfaRespaldo
            ? "Usar el código de mi app autenticadora"
            : "¿No tienes tu teléfono? Usa un código de respaldo";
        input.focus();
    };

    window.DACHI_verificarMfa = function (e) {
        e.preventDefault();
        hideAlert("lg-mfa-error");
        var codigo = $("lg-mfa-code").value.trim();
        var valido = mfaRespaldo ? /^[A-Za-z0-9]{4}-?[A-Za-z0-9]{4}$/.test(codigo) : /^\d{6}$/.test(codigo);
        if (!valido) {
            showAlert("lg-mfa-error", mfaRespaldo ? "Escribe el código de respaldo (XXXX-XXXX)." : "El código debe tener 6 dígitos.");
            return;
        }
        var btn = e.submitter || e.target.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
        }
        enviar({ accion: "mfa_verificar", codigo: codigo }).then(function (data) {
            if (data.status === "success" && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            showAlert("lg-mfa-error", data.message || "Código incorrecto.");
            if (data.reiniciar) {
                setTimeout(window.DACHI_cancelarMfa, 1800);
            }
        }).catch(function () {
            showAlert("lg-mfa-error", "Error de conexión con el servidor.");
        }).finally(function () {
            if (btn) {
                btn.disabled = false;
            }
        });
    };

    if (window.DACHI_MFA_PENDIENTE && $("lg-mfa")) {
        document.addEventListener("DOMContentLoaded", window.DACHI_mostrarMfa);
    }

    /* ============================================================
       BLOQUE RECUPERACIÓN DE CONTRASEÑA (login.php)
       ============================================================ */
    window.DACHI_showRecovery = function () {
        hideAlert("lg-error");
        $("lg-form").classList.add("auth-hidden");
        $("lg-recovery").classList.remove("auth-hidden");
        window.DACHI_volverASolicitudRecovery();
    };

    window.DACHI_hideRecovery = function () {
        $("lg-recovery").classList.add("auth-hidden");
        $("lg-form").classList.remove("auth-hidden");
    };

    window.DACHI_volverASolicitudRecovery = function () {
        hideAlert("lg-recovery-error");
        $("lg-recovery-confirm").classList.add("auth-hidden");
        $("lg-recovery-request").classList.remove("auth-hidden");
        $("lg-recovery-code").value = "";
        $("lg-recovery-newpass").value = "";
    };

    var recTimer = null;
    function iniciarEsperaReenvio(segundos) {
        var btn = $("lg-recovery-resend");
        if (!btn) return;
        clearInterval(recTimer);
        var resto = Math.max(0, parseInt(segundos, 10) || 0);
        function pintar() {
            btn.disabled = resto > 0;
            btn.textContent = resto > 0 ? "Reenviar correo (disponible en " + resto + " s)" : "Reenviar correo";
        }
        pintar();
        if (resto <= 0) return;
        recTimer = setInterval(function () { resto--; pintar(); if (resto <= 0) clearInterval(recTimer); }, 1000);
    }

    window.DACHI_reenviarRecovery = function () {
        var errorBox = "lg-recovery-error";
        hideAlert(errorBox);
        var correo = $("lg-recovery-email").value.trim();
        enviar({ accion: "recuperar_solicitud", correo: correo }).then(function (data) {
            if (data.status === "success") {
                $("lg-recovery-feedback").textContent = data.codigo_dev ? data.message + " Código: " + data.codigo_dev : "Correo reenviado. Llegará en menos de 5 minutos; revise también la carpeta de correo no deseado.";
                iniciarEsperaReenvio(data.espera || 60);
                return;
            }
            tratarError(data, errorBox, "lg-captcha");
        }).catch(function () { showAlert(errorBox, "Error de conexión con el servidor."); });
    };

    window.DACHI_recuperarSolicitud = function (e) {
        e.preventDefault();
        var errorBox = "lg-recovery-error";
        hideAlert(errorBox);

        var correo = $("lg-recovery-email").value.trim();
        if (!correo || !isValidEmail(correo)) {
            showAlert(errorBox, "Ingrese un correo electrónico válido");
            return;
        }

        enviar({ accion: "recuperar_solicitud", correo: correo })
            .then(function (data) {
                if (data.status === "success") {
                    $("lg-recovery-feedback").textContent = data.codigo_dev
                        ? data.message + " Código: " + data.codigo_dev
                        : data.message;
                    iniciarEsperaReenvio(data.espera || 60);
                    $("lg-recovery-request").classList.add("auth-hidden");
                    $("lg-recovery-confirm").classList.remove("auth-hidden");
                    return;
                }
                tratarError(data, errorBox, "lg-captcha");
            })
            .catch(function () {
                showAlert(errorBox, "Error de conexión con el servidor.");
            });
    };

    window.DACHI_recuperarConfirmar = function (e) {
        e.preventDefault();
        var errorBox = "lg-recovery-error";
        hideAlert(errorBox);

        var correo = $("lg-recovery-email").value.trim();
        var codigo = $("lg-recovery-code").value.trim();
        var nuevaContrasena = $("lg-recovery-newpass").value;

        if (!isValidRecoveryCode(codigo)) {
            showAlert(errorBox, "El código debe tener 6 dígitos");
            return;
        }
        if (!isValidPassword(nuevaContrasena)) {
            showAlert(errorBox, "La contraseña debe tener mínimo 8 caracteres, una mayúscula, una minúscula, un número y un carácter especial");
            return;
        }

        enviar({
            accion: "recuperar_confirmacion",
            correo: correo,
            codigo: codigo,
            nueva_contrasena: nuevaContrasena
        }).then(function (data) {
            if (data.status === "success") {
                window.DACHI_hideRecovery();
                showAlert("lg-success", "Contraseña actualizada. Ya puede iniciar sesión.", "success");
                return;
            }
            tratarError(data, errorBox, "lg-captcha");
        }).catch(function () {
            showAlert(errorBox, "Error de conexión con el servidor.");
        });
    };

    /* ============================================================
       REGISTRO v2: filtro de rol
       Muestra el formulario de consumidor o el wizard de productor.
       ============================================================ */
    function aplicarRolSeleccionado() {
        var seleccionado = document.querySelector('input[name="rol"]:checked');
        var rol = seleccionado ? seleccionado.value : "consumidor";
        hideAlert("rg-error");
        hideAlert("rg-prod-error");
        var vistas = document.querySelectorAll(".rg-view");
        for (var i = 0; i < vistas.length; i++) {
            vistas[i].classList.toggle("auth-hidden", vistas[i].getAttribute("data-view") !== rol);
        }
        if (rol === "productor") {
            mostrarPasoProductor(1);
        }
    }

    var pasosProductorEls = null;
    var paneActual = 1;

    function obtenerPasosProductor() {
        if (!pasosProductorEls) {
            pasosProductorEls = document.querySelectorAll(".rg-step");
        }
        return pasosProductorEls;
    }

    function mostrarPasoProductor(paso) {
        var pasos = obtenerPasosProductor();
        for (var i = 0; i < pasos.length; i++) {
            var numero = parseInt(pasos[i].getAttribute("data-step"), 10);
            pasos[i].classList.toggle("rg-step--active", numero === paso);
            pasos[i].classList.toggle("rg-step--done", numero < paso);
        }
        var lineas = document.querySelectorAll(".rg-step-line");
        for (var j = 0; j < lineas.length; j++) {
            lineas[j].classList.toggle("rg-step-line--done", j < paso - 1);
        }
        var panes = document.querySelectorAll(".rg-pane");
        for (var k = 0; k < panes.length; k++) {
            panes[k].classList.toggle("rg-pane--active", parseInt(panes[k].getAttribute("data-pane"), 10) === paso);
        }
        paneActual = paso;
    }

    function enfocarCampo(id) {
        var el = $(id);
        if (!el) {
            return;
        }
        el.focus({ preventScroll: true });
        if (el.scrollIntoView) {
            el.scrollIntoView({ behavior: "smooth", block: "center" });
        }
    }

    function encontrarPasoFaltante() {
        for (var p = 1; p <= 3; p++) {
            if (!pasoCompleto(p)) {
                return p;
            }
        }
        return 0;
    }

    function pasoCompleto(paso) {
        if (paso === 1) {
            return $("rp-nombre").value.trim() !== ""
                && $("rp-apellido").value.trim() !== ""
                && $("rp-cedula").value.trim() !== ""
                && $("rp-email").value.trim() !== "";
        }
        if (paso === 2) {
            return $("rp-negocio").value.trim() !== ""
                && $("rp-tipo-productor").value !== ""
                && document.querySelectorAll('.auth-chip input:checked').length > 0;
        }
        if (paso === 3) {
            return $("rp-finca-prov").value.trim() !== ""
                && $("rp-finca-dist").value.trim() !== ""
                && $("rp-finca-corr").value.trim() !== "";
        }
        return true;
    }

    function validarPasoProductor(paso) {
        hideAlert("rg-prod-error");
        var panelValidar = document.querySelector('.rg-pane[data-pane="' + paso + '"]');
        if (window.DachiValidar && panelValidar && !DachiValidar.revisarTodo(panelValidar)) {
            return false;
        }
        if (paso === 1) {
            if (!validarCampoNombre("rp-nombre", "Escribe tu nombre")) return false;
            if (!validarCampoNombre("rp-apellido", "Escribe tu apellido")) return false;
            if (!validarCampoNombreOpcional("rp-nombre2")) return false;
            if (!validarCampoNombreOpcional("rp-apellido2")) return false;
            if (!validarCampoText("rp-cedula", "Indica tu cédula")) return false;
            if (!esCedulaValida($("rp-cedula").value.trim())) {
                showAlert("rg-prod-error", "La cédula solo admite números y guiones, máximo 13 dígitos");
                enfocarCampo("rp-cedula");
                return false;
            }
            if (!validarCampoText("rp-email", "Escribe tu correo electrónico")) return false;
            if (!isValidEmail($("rp-email").value.trim())) {
                showAlert("rg-prod-error", "Ingrese un correo electrónico válido");
                enfocarCampo("rp-email");
                return false;
            }
            var clave = $("rp-password").value;
            var clave2 = $("rp-password2").value;
            if (!isValidPassword(clave)) {
                showAlert("rg-prod-error", "La contraseña debe tener mínimo 8 caracteres, una mayúscula, una minúscula, un número y un carácter especial");
                enfocarCampo("rp-password");
                return false;
            }
            if (clave !== clave2) {
                showAlert("rg-prod-error", "Las contraseñas no coinciden");
                enfocarCampo("rp-password2");
                return false;
            }
            if (!$("rp-terms").checked) {
                showAlert("rg-prod-error", "Debes aceptar los Términos de uso y la Política de privacidad");
                return false;
            }
            return true;
        }
        if (paso === 2) {
            if (!validarCampoText("rp-negocio", "Indica el nombre de tu negocio")) return false;
            if (!validarCampoText("rp-tipo-productor", "Selecciona tu tipo de productor")) return false;
            var chips = document.querySelectorAll('.auth-chip input:checked');
            if (chips.length === 0) {
                var grid = document.querySelector('.auth-chip-grid');
                if (window.DachiValidar && grid) {
                    DachiValidar.error(grid, 'Selecciona al menos un tipo de producto.', { ancla: function (el) { return el; } });
                } else {
                    showAlert("rg-prod-error", "Selecciona al menos un tipo de producto");
                }
                return false;
            }
            return true;
        }
        if (paso === 3) {
            if (!validarCampoText("rp-finca-prov", "Indica la provincia de tu finca")) return false;
            if (!validarCampoText("rp-finca-dist", "Indica el distrito de tu finca")) return false;
            if (!validarCampoText("rp-finca-corr", "Indica el corregimiento de tu finca")) return false;
            return true;
        }
        return true;
    }

    function validarCampoText(id, mensaje) {
        var el = $(id);
        if (!el || el.value.trim() === "") {
            showAlert("rg-prod-error", mensaje);
            enfocarCampo(id);
            return false;
        }
        return true;
    }

    function validarCampoNombre(id, mensaje) {
        var el = $(id);
        if (!el || el.value.trim() === "") {
            showAlert("rg-prod-error", mensaje);
            enfocarCampo(id);
            return false;
        }
        if (!esNombreValido(el.value.trim())) {
            showAlert("rg-prod-error", "Solo letras, sin números (máximo 15 caracteres)");
            enfocarCampo(id);
            return false;
        }
        return true;
    }

    function validarCampoNombreOpcional(id) {
        var el = $(id);
        if (!el || el.value.trim() === "") {
            return true;
        }
        if (!esNombreValido(el.value.trim())) {
            showAlert("rg-prod-error", "Solo letras, sin números (máximo 15 caracteres)");
            enfocarCampo(id);
            return false;
        }
        return true;
    }

    window.DACHI_prodPasoSiguiente = function () {
        if (!validarPasoProductor(paneActual)) {
            return;
        }
        if (paneActual < 3) {
            mostrarPasoProductor(paneActual + 1);
        }
    };

    window.DACHI_prodPasoAtras = function () {
        if (paneActual > 1) {
            mostrarPasoProductor(paneActual - 1);
        }
    };

    /* ------------------------------------------------------------
       Geolocalización (paso 3 del productor)
       ------------------------------------------------------------ */
    window.DACHI_geolocalizar = function (cual) {
        if (!navigator.geolocation) {
            showAlert("rg-prod-error", "Tu navegador no permite geolocalización");
            return;
        }
        showAlert("rg-prod-error", "Obteniendo tu ubicación…", "success");
        navigator.geolocation.getCurrentPosition(function (pos) {
            hideAlert("rg-prod-error");
            var lat = pos.coords.latitude.toFixed(6);
            var lng = pos.coords.longitude.toFixed(6);
            if (cual === "finca") {
                $("rp-finca-lat").value = lat;
                $("rp-finca-lng").value = lng;
                $("rp-finca-coords").textContent = lat + ", " + lng;
            } else {
                $("rp-despacho-lat").value = lat;
                $("rp-despacho-lng").value = lng;
                $("rp-despacho-coords").textContent = lat + ", " + lng;
            }
        }, function () {
            hideAlert("rg-prod-error");
            showAlert("rg-prod-error", "No se pudo obtener tu ubicación. Puedes continuar sin coordenadas.");
        });
    };

    function unirNombres(principalId, secundarioId) {
        var partes = [];
        var principal = $(principalId);
        var secundario = $(secundarioId);
        if (principal && principal.value.trim() !== "") {
            partes.push(principal.value.trim());
        }
        if (secundario && secundario.value.trim() !== "") {
            partes.push(secundario.value.trim());
        }
        return partes.join(" ");
    }

    function textoOpcionSeleccionada(selectId) {
        var select = $(selectId);
        if (!select || select.selectedIndex < 0) {
            return "";
        }
        return select.options[select.selectedIndex].text.trim();
    }

    function llenarSelect(select, opciones, textoVacio) {
        select.innerHTML = "";
        var vacio = document.createElement("option");
        vacio.value = "";
        vacio.textContent = textoVacio;
        select.appendChild(vacio);
        for (var i = 0; i < opciones.length; i++) {
            var op = document.createElement("option");
            op.value = String(opciones[i].value);
            op.textContent = opciones[i].label;
            select.appendChild(op);
        }
        select.disabled = opciones.length === 0;
    }

    function poblarDistritosPorProvincia(codigoProvincia) {
        if (codigoProvincia === "") {
            llenarSelect($("rp-finca-dist"), [], "Selecciona distrito");
            llenarSelect($("rp-finca-corr"), [], "Selecciona corregimiento");
            return;
        }
        var geo = window.DACHI_GEO || null;
        var distritos = [];
        if (geo && geo.distritos) {
            for (var i = 0; i < geo.distritos.length; i++) {
                if (String(geo.distritos[i].codigo_provincia) === String(codigoProvincia)) {
                    distritos.push({
                        value: geo.distritos[i].codigo_distrito,
                        label: geo.distritos[i].nombre_distrito
                    });
                }
            }
        }
        distritos.sort(function (a, b) { return a.label.localeCompare(b.label); });
        llenarSelect($("rp-finca-dist"), distritos, "Selecciona distrito");
        poblarCorregimientosPorDistrito(codigoProvincia, "");
    }

    function poblarCorregimientosPorDistrito(codigoProvincia, codigoDistrito) {
        var geo = window.DACHI_GEO || null;
        var corregimientos = [];
        if (geo && geo.corregimientos) {
            for (var i = 0; i < geo.corregimientos.length; i++) {
                var c = geo.corregimientos[i];
                if (String(c.codigo_provincia) === String(codigoProvincia)
                    && String(c.codigo_distrito) === String(codigoDistrito)) {
                    corregimientos.push({
                        value: c.codigo_corregimiento,
                        label: c.nombre_corregimiento
                    });
                }
            }
        }
        corregimientos.sort(function (a, b) { return a.label.localeCompare(b.label); });
        llenarSelect($("rp-finca-corr"), corregimientos, "Selecciona corregimiento");
    }

    function enlazarUbicacionCascada() {
        var prov = $("rp-finca-prov");
        var dist = $("rp-finca-dist");
        var corr = $("rp-finca-corr");
        if (!prov || !dist || !corr) {
            return;
        }
        prov.addEventListener("change", function () {
            poblarDistritosPorProvincia(prov.value);
        });
        dist.addEventListener("change", function () {
            poblarCorregimientosPorDistrito(prov.value, dist.value);
        });
        dist.disabled = true;
        corr.disabled = true;
    }

    /* ------------------------------------------------------------
       Envío del productor (registro_productor)
       ------------------------------------------------------------ */
    window.DACHI_registroProductor = function () {
        hideAlert("rg-prod-error");

        var pasoFaltante = encontrarPasoFaltante();
        if (pasoFaltante > 0) {
            mostrarPasoProductor(pasoFaltante);
            validarPasoProductor(pasoFaltante);
            return;
        }

        var tipos = [];
        var chips = document.querySelectorAll(".auth-chip input:checked");
        for (var j = 0; j < chips.length; j++) {
            tipos.push(chips[j].value);
        }

        var body = new FormData();
        body.append("accion", "registro_productor");
        body.append("csrf_token", window.DACHI_CSRF || "");
        if (captchaState.token) {
            body.append("cf-turnstile-response", captchaState.token);
        }
        body.append("nombre", unirNombres("rp-nombre", "rp-nombre2"));
        body.append("apellido", unirNombres("rp-apellido", "rp-apellido2"));
        body.append("cedula", $("rp-cedula").value.trim());
        body.append("correo", $("rp-email").value.trim());
        body.append("telefono", $("rp-telefono").value.replace(/\D/g, ""));
        body.append("contrasena", $("rp-password").value);
        body.append("confirmar_contrasena", $("rp-password2").value);
        body.append("tipos_producto", tipos.join(","));
        body.append("nombre_negocio", $("rp-negocio").value.trim());
        body.append("tipo_productor", $("rp-tipo-productor").value);
        body.append("descripcion_negocio", $("rp-descripcion").value.trim());
        body.append("finca_provincia", textoOpcionSeleccionada("rp-finca-prov"));
        body.append("finca_distrito", textoOpcionSeleccionada("rp-finca-dist"));
        body.append("finca_corregimiento", textoOpcionSeleccionada("rp-finca-corr"));
        body.append("finca_direccion", $("rp-finca-direccion").value.trim());
        body.append("finca_latitud", $("rp-finca-lat").value);
        body.append("finca_longitud", $("rp-finca-lng").value);
        body.append("despacho_direccion", $("rp-despacho-direccion").value.trim());
        body.append("despacho_latitud", $("rp-despacho-lat").value);
        body.append("despacho_longitud", $("rp-despacho-lng").value);

        var btn = document.querySelector('#rg-productor button[type="button"].btn-primary');
        if (btn) {
            btn.disabled = true;
        }

        fetch(API, { method: "POST", body: body }).then(function (res) {
            return res.json();
        }).then(function (data) {
            if (data.status === "success" && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            tratarError(data, "rg-prod-error", "rg-prod-captcha");
        }).catch(function () {
            showAlert("rg-prod-error", "Error de conexión con el servidor.");
        }).finally(function () {
            if (btn) {
                btn.disabled = false;
            }
        });
    };

    /* ============================================================
       BLOQUE REGISTRO (registro.php)
       ============================================================ */
    window.DACHI_registro = function (e) {
        e.preventDefault();
        var errorBox = "rg-error";
        hideAlert(errorBox);

        if (window.DachiValidar && !DachiValidar.revisarTodo($("rg-form"))) {
            return;
        }

        var nombre = $("rg-nombre").value.trim();
        var apellido = $("rg-apellido").value.trim();
        var correo = $("rg-email").value.trim();
        var telefono = $("rg-telefono").value.trim();
        var contrasena = $("rg-password").value;
        var confirmar = $("rg-password2").value;
        var rolInput = document.querySelector('input[name="rol"]:checked');

        if (!nombre) {
            showAlert(errorBox, "Escribe tu nombre");
            enfocarCampo("rg-nombre");
            return;
        }
        if (!esNombreValido(nombre)) {
            showAlert(errorBox, "El nombre solo debe tener letras (máximo 15 caracteres)");
            enfocarCampo("rg-nombre");
            return;
        }
        if (!apellido) {
            showAlert(errorBox, "Escribe tu apellido");
            enfocarCampo("rg-apellido");
            return;
        }
        if (!esNombreValido(apellido)) {
            showAlert(errorBox, "El apellido solo debe tener letras (máximo 15 caracteres)");
            enfocarCampo("rg-apellido");
            return;
        }
        if (!validarOpcionalConsumidor("rg-nombre2", "El segundo nombre solo debe tener letras (máximo 15 caracteres)")) return;
        if (!validarOpcionalConsumidor("rg-apellido2", "El segundo apellido solo debe tener letras (máximo 15 caracteres)")) return;
        if (!correo) {
            showAlert(errorBox, "Escribe tu correo electrónico");
            enfocarCampo("rg-email");
            return;
        }
        if (!isValidEmail(correo)) {
            showAlert(errorBox, "Ingrese un correo electrónico válido");
            enfocarCampo("rg-email");
            return;
        }
        if (telefono !== "" && !/^\d{8,9}$/.test(telefono.replace(/\D/g, ""))) {
            showAlert(errorBox, "Ingrese un número de teléfono válido (8 a 9 dígitos)");
            enfocarCampo("rg-telefono");
            return;
        }
        if (!contrasena) {
            showAlert(errorBox, "Escribe tu contraseña");
            enfocarCampo("rg-password");
            return;
        }
        if (!isValidPassword(contrasena)) {
            showAlert(errorBox, "La contraseña debe tener mínimo 8 caracteres, una mayúscula, una minúscula, un número y un carácter especial");
            enfocarCampo("rg-password");
            return;
        }
        if (contrasena !== confirmar) {
            showAlert(errorBox, "Las contraseñas no coinciden");
            enfocarCampo("rg-password2");
            return;
        }
        if (!$("rg-terms").checked) {
            showAlert(errorBox, "Debes aceptar los Términos de uso y la Política de privacidad");
            return;
        }

        var btn = e.submitter || e.target.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
        }

        enviar({
            accion: "registro",
            nombre: unirNombres("rg-nombre", "rg-nombre2"),
            apellido: unirNombres("rg-apellido", "rg-apellido2"),
            correo: correo,
            telefono: telefono.replace(/\D/g, ""),
            contrasena: contrasena,
            confirmar_contrasena: confirmar,
            rol: rolInput.value,
            recordar: $("rg-remember") ? $("rg-remember").checked : false
        }).then(function (data) {
            if (data.status === "success" && data.redirect) {
                window.location.href = data.redirect;
                return;
            }
            tratarError(data, errorBox, "rg-captcha");
        }).catch(function () {
            showAlert(errorBox, "Error de conexión con el servidor.");
        }).finally(function () {
            if (btn) {
                btn.disabled = false;
            }
        });
    };

    function validarOpcionalConsumidor(id, mensaje) {
        var el = $(id);
        if (!el || el.value.trim() === "") {
            return true;
        }
        if (!esNombreValido(el.value.trim())) {
            showAlert("rg-error", mensaje);
            enfocarCampo(id);
            return false;
        }
        return true;
    }

    /* ------------------------------------------------------------
       Inicialización del filtro de rol en el registro
       ------------------------------------------------------------ */
    function filtrarSoloLetras(e) {
        var el = e.target;
        var limpiado = el.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ ]/g, "");
        if (el.value !== limpiado) {
            el.value = limpiado;
        }
    }

    function filtrarCedula(e) {
        var el = e.target;
        var valor = el.value.replace(/[^0-9-]/g, "");
        var guiones = (valor.match(/-/g) || []).length;
        if (guiones > 2) {
            valor = valor.replace(/-/g, "");
            var digitos = valor.match(/\d/g) || [];
            var n = Math.min(digitos.length, 13);
            valor = digitos.slice(0, n).join("");
        } else {
            var digitosActuales = (valor.match(/\d/g) || []).length;
            if (digitosActuales > 13) {
                var resto = "";
                var cuenta = 0;
                for (var i = 0; i < valor.length; i++) {
                    var c = valor[i];
                    if (c === "-" || cuenta < 13) {
                        resto += c;
                        if (c !== "-") {
                            cuenta += 1;
                        }
                    }
                }
                valor = resto;
            }
        }
        if (el.value !== valor) {
            el.value = valor;
        }
    }

    function enlazarFiltrosCampos() {
        var filtrosNombre = ["rg-nombre", "rg-apellido", "rg-nombre2", "rg-apellido2",
            "rp-nombre", "rp-apellido", "rp-nombre2", "rp-apellido2"];
        for (var i = 0; i < filtrosNombre.length; i++) {
            var nom = $(filtrosNombre[i]);
            if (nom) {
                nom.addEventListener("input", filtrarSoloLetras);
            }
        }
        var cedula = $("rp-cedula");
        if (cedula) {
            cedula.addEventListener("input", filtrarCedula);
        }
    }

    function configurarValidacionRegistro() {
        if (!window.DachiValidar) { return; }
        var V = window.DachiValidar;
        var correo = function (valor) {
            return isValidEmail(valor) ? '' : 'Escribe un correo electrónico válido.';
        };
        var nombre = function (valor) {
            return esNombreValido(valor) ? '' : 'Usa solo letras y hasta 15 caracteres.';
        };
        var nombreConMinimo = function (etiqueta) {
            return function (valor) {
                return valor.length < 2 ? 'El ' + etiqueta + ' debe tener mínimo 2 caracteres.' : nombre(valor);
            };
        };
        var contrasena = function (valor) {
            return isValidPassword(valor) ? '' : 'Usa mínimo 8 caracteres, una mayúscula, una minúscula, un número y un carácter especial.';
        };
        var confirmar = function (id) {
            return function (valor) {
                return valor === $(id).value ? '' : 'Las contraseñas no coinciden.';
            };
        };
        var terminos = function (el) { return el.closest('.auth-check'); };

        ['rg', 'rp'].forEach(function (prefijo) {
            var segundoNombre = prefijo + '-nombre2';
            var segundoApellido = prefijo + '-apellido2';
            V.campo(prefijo + '-nombre', { etiqueta: 'el nombre', vacio: 'Escribe tu nombre.', maxLen: 15, validar: nombreConMinimo('nombre') });
            V.campo(prefijo + '-apellido', { etiqueta: 'el apellido', vacio: 'Escribe tu apellido.', maxLen: 15, validar: nombreConMinimo('apellido') });
            V.campo(segundoNombre, { requerido: false, etiqueta: 'el segundo nombre', maxLen: 15, validar: nombre });
            V.campo(segundoApellido, { requerido: false, etiqueta: 'el segundo apellido', maxLen: 15, validar: nombre });
            V.campo(prefijo + '-email', { etiqueta: 'el correo electrónico', vacio: 'Escribe tu correo electrónico.', maxLen: 150, validar: correo });
            V.campo(prefijo + '-password', { etiqueta: 'la contraseña', vacio: 'Escribe tu contraseña.', validar: contrasena });
            V.campo(prefijo + '-password2', {
                etiqueta: 'la confirmación de contraseña', vacio: 'Confirma tu contraseña.',
                validar: confirmar(prefijo + '-password')
            });
            var clave = $(prefijo + '-password');
            var confirmarClave = $(prefijo + '-password2');
            if (clave && confirmarClave) {
                clave.addEventListener('input', function () {
                    if (confirmarClave.getAttribute('aria-invalid') === 'true') { V.revisar(confirmarClave); }
                });
            }
            var checkTerminos = $(prefijo + '-terms');
            if (checkTerminos) {
                V.campo(checkTerminos, {
                    vacio: 'Acepta los términos y la política de privacidad para continuar.',
                    ancla: terminos
                });
            }
        });

        V.campo('rg-telefono', {
            requerido: false, etiqueta: 'el teléfono',
            validar: function (valor) {
                var digitos = valor.replace(/\D/g, '');
                return !valor || /^\d{8,9}$/.test(digitos) ? '' : 'Escribe un teléfono válido de 8 o 9 dígitos.';
            }
        });
        V.campo('rp-telefono', {
            requerido: false, etiqueta: 'el teléfono',
            validar: function (valor) {
                var digitos = valor.replace(/\D/g, '');
                return !valor || /^\d{8,9}$/.test(digitos) ? '' : 'Escribe un teléfono válido de 8 o 9 dígitos.';
            }
        });
        V.campo('rp-cedula', {
            etiqueta: 'la cédula', vacio: 'Indica tu cédula.',
            validar: function (valor) {
                return esCedulaValida(valor) ? '' : 'La cédula admite números y guiones, con máximo 13 dígitos.';
            }
        });
        V.campo('rp-negocio', { etiqueta: 'el nombre del negocio', vacio: 'Indica el nombre de tu negocio.', maxLen: 120 });
        V.campo('rp-tipo-productor', { etiqueta: 'el tipo de productor', vacio: 'Selecciona tu tipo de productor.' });
        V.campo('rp-descripcion', {
            etiqueta: 'la descripción del negocio', vacio: 'Describe tu negocio.',
            minLen: 20, maxLen: 60
        });
        V.campo('rp-finca-prov', { etiqueta: 'la provincia', vacio: 'Selecciona la provincia de tu finca.' });
        V.campo('rp-finca-dist', { etiqueta: 'el distrito', vacio: 'Selecciona el distrito de tu finca.' });
        V.campo('rp-finca-corr', { etiqueta: 'el corregimiento', vacio: 'Selecciona el corregimiento de tu finca.' });
        V.campo('rp-finca-direccion', { requerido: false, etiqueta: 'la dirección de la finca', maxLen: 250 });
        V.campo('rp-despacho-direccion', { requerido: false, etiqueta: 'la dirección de despacho', maxLen: 250 });

        var grid = document.querySelector('.auth-chip-grid');
        if (grid) {
            grid.querySelectorAll('input[type="checkbox"]').forEach(function (chip) {
                chip.addEventListener('change', function () {
                    if (grid.querySelector('input:checked')) { V.ok(grid); }
                });
            });
        }
    }

    function configurarGuiaDescripcionNegocio() {
        var campo = $('rp-descripcion');
        var contador = $('rp-descripcion-contador');
        var sugerencia = $('rp-descripcion-sugerencia');
        var marcas = document.querySelectorAll('#rp-descripcion-marks [data-meta]');
        if (!campo || !contador || !sugerencia) { return; }

        function actualizar() {
            var cantidad = Array.from(campo.value.trim()).length;
            contador.textContent = String(cantidad);
            marcas.forEach(function (marca) {
                var meta = Number(marca.getAttribute('data-meta'));
                marca.classList.toggle('is-reached', cantidad >= meta);
                marca.classList.toggle('is-minimum', meta === 20);
            });

            if (cantidad === 0) {
                sugerencia.textContent = 'Mínimo 20 caracteres. Cada marca te guía de 10 en 10.';
            } else if (cantidad < 10) {
                sugerencia.textContent = 'Escribe hasta la primera meta de 10 caracteres; el mínimo para continuar es 20.';
            } else if (cantidad < 20) {
                sugerencia.textContent = '¡Meta de 10 alcanzada! Agrega ' + (20 - cantidad) + ' caracteres más para cumplir el mínimo.';
            } else if (cantidad >= 60) {
                sugerencia.textContent = '¡Llegaste al máximo de 60 caracteres! La descripción está lista.';
            } else {
                var siguienteMeta = Math.min(60, (Math.floor(cantidad / 10) + 1) * 10);
                sugerencia.textContent = '¡Mínimo cumplido! Próxima recomendación: ' + siguienteMeta + ' caracteres; puedes continuar hasta 60.';
            }
        }

        campo.addEventListener('input', actualizar);
        actualizar();
    }

    function initFiltroRol() {
        enlazarFiltrosCampos();
        configurarValidacionRegistro();
        configurarGuiaDescripcionNegocio();
        enlazarMedidorContrasena("rg-password", "rg-strength-fill", "rg-strength-label");
        enlazarMedidorContrasena("rp-password", "rp-strength-fill", "rp-strength-label");
        enlazarChecksPassword("rg-password", "rg-pass-checks");
        enlazarChecksPassword("rp-password", "rp-pass-checks");
        enlazarUbicacionCascada();
        var radios = document.querySelectorAll('.auth-role-card input[name="rol"]');
        for (var i = 0; i < radios.length; i++) {
            radios[i].addEventListener("change", aplicarRolSeleccionado);
        }
        aplicarRolSeleccionado();
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", initFiltroRol);
    } else {
        initFiltroRol();
    }
})();
