/*
 * DACHI - Configuracion de la cuenta (public/partials/ajustes_modal.php).
 * Secciones: Mi cuenta, Seguridad, Apariencia, Compras y Privacidad.
 * Las preferencias se guardan en la cookie dachi_ajustes (la leen las
 * paginas PHP para pintar el tema y el tamano de letra sin parpadeo).
 */
(function () {
    'use strict';

    var modal = document.getElementById('settingsModal');
    if (!modal) return;

    var ctx = {};
    try { ctx = JSON.parse(document.getElementById('cfgContext').textContent) || {}; } catch (e) { ctx = {}; }
    var prefs = Object.assign({ fontSize: 'mediano', darkMode: false, reduceMotion: false, sortDefault: 'relevancia', cartAutoOpen: true }, ctx.ajustes || {});
    window.DACHI_PREFS = prefs;
    // Rutas: panel.php/seguridad.php en la tienda; admin y productor usan public/api/cuenta.php.
    var ENDPOINT = ctx.endpoint || 'panel.php';
    var SEGURIDAD = ctx.seguridad || 'public/seguridad.php';
    // En admin/productor el modo oscuro tambien se cambia desde el boton de la barra superior:
    // el estado real del documento manda sobre la cookie.
    if (ctx.rol === 'admin' || ctx.rol === 'productor') prefs.darkMode = document.documentElement.classList.contains('dark');
    if (typeof window.logout !== 'function' && ctx.logout) window.logout = function () { window.location.href = ctx.logout; };

    var TITLES = { cuenta: 'Mi cuenta', seguridad: 'Seguridad', apariencia: 'Apariencia', direccion: 'Dirección', pagos: 'Datos bancarios', compras: 'Compras', privacidad: 'Privacidad y ayuda' };
    var SIZES = { pequeno: '14px', mediano: '16px', grande: '18px' };
    var lastFocus = null;
    var devicesLoaded = false;

    function $(id) { return document.getElementById(id); }

    // Avatar con la inicial (panel.php la pone por su cuenta; admin/productor no).
    (function () {
        var n = (document.getElementById('cfgSideName') || {}).textContent || '';
        modal.querySelectorAll('.avatar-initial').forEach(function (el) { if (el.textContent.trim() === '?' && n.trim()) el.textContent = n.trim().charAt(0).toUpperCase(); });
    })();

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>'"]/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c];
        });
    }

    function setMsg(el, text, type) {
        if (!el) return;
        el.textContent = text || '';
        el.classList.toggle('is-error', type === 'error');
        el.classList.toggle('is-ok', type === 'ok');
    }

    // ---------------- Preferencias ----------------
    function applyPrefs() {
        var html = document.documentElement;
        html.style.fontSize = SIZES[prefs.fontSize] || '16px';
        html.classList.toggle('dark', !!prefs.darkMode);
        try { localStorage.setItem('dachiAdminDarkMode', prefs.darkMode ? '1' : '0'); } catch (e) { /* sin almacenamiento */ }
        var darkIcon = document.getElementById('darkModeIcon');
        if (darkIcon) darkIcon.textContent = prefs.darkMode ? 'light_mode' : 'dark_mode';
        html.classList.toggle('dachi-reduce-motion', !!prefs.reduceMotion);
    }

    function savePrefs(msgId) {
        document.cookie = 'dachi_ajustes=' + encodeURIComponent(JSON.stringify(prefs)) + ';path=/;max-age=' + (60 * 60 * 24 * 365) + ';SameSite=Lax';
        applyPrefs();
        var msg = msgId && $(msgId);
        if (msg) {
            setMsg(msg, 'Guardado ✓', 'ok');
            clearTimeout(msg._t);
            msg._t = setTimeout(function () { setMsg(msg, 'Los cambios se guardan automáticamente en este navegador.'); }, 1800);
        }
    }

    function syncPrefControls() {
        modal.querySelectorAll('input[name="cfgFont"]').forEach(function (r) { r.checked = r.value === prefs.fontSize; });
        modal.querySelectorAll('input[name="cfgTheme"]').forEach(function (r) { r.checked = r.value === (prefs.darkMode ? 'dark' : 'light'); });
        if ($('cfgReduceMotion')) $('cfgReduceMotion').checked = !!prefs.reduceMotion;
        if ($('cfgSortDefault')) $('cfgSortDefault').value = prefs.sortDefault;
        if ($('cfgCartAutoOpen')) $('cfgCartAutoOpen').checked = !!prefs.cartAutoOpen;
    }

    modal.querySelectorAll('input[name="cfgFont"]').forEach(function (r) {
        r.addEventListener('change', function () { prefs.fontSize = r.value; savePrefs('cfgAparienciaMsg'); });
    });
    modal.querySelectorAll('input[name="cfgTheme"]').forEach(function (r) {
        r.addEventListener('change', function () { prefs.darkMode = r.value === 'dark'; savePrefs('cfgAparienciaMsg'); });
    });
    if ($('cfgReduceMotion')) $('cfgReduceMotion').addEventListener('change', function () { prefs.reduceMotion = this.checked; savePrefs('cfgAparienciaMsg'); });
    if ($('cfgSortDefault')) $('cfgSortDefault').addEventListener('change', function () {
        prefs.sortDefault = this.value;
        savePrefs('cfgComprasMsg');
        if (typeof window.DachiShop?.setSort === 'function') window.DachiShop.setSort(this.value);
    });
    if ($('cfgCartAutoOpen')) $('cfgCartAutoOpen').addEventListener('change', function () { prefs.cartAutoOpen = this.checked; savePrefs('cfgComprasMsg'); });

    // ---------------- Pestanas ----------------
    function showTab(name) {
        if (!TITLES[name] || !modal.querySelector('[data-panel="' + name + '"]')) name = 'cuenta';
        modal.querySelectorAll('.cfg-tab').forEach(function (tab) {
            var on = tab.dataset.tab === name;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;
        });
        modal.querySelectorAll('.cfg-panel').forEach(function (panel) { panel.hidden = panel.dataset.panel !== name; });
        $('cfgTitle').textContent = TITLES[name];
        modal.querySelector('.cfg-body').scrollTop = 0;
        if (name === 'seguridad') { if (!devicesLoaded) loadDevices(); loadMfa(); }
        if ((name === 'direccion' || name === 'pagos') && window.cdCargar) window.cdCargar();
    }

    modal.querySelector('.cfg-tabs').addEventListener('click', function (event) {
        var tab = event.target.closest('.cfg-tab');
        if (tab) showTab(tab.dataset.tab);
    });
    modal.querySelector('.cfg-tabs').addEventListener('keydown', function (event) {
        if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp' && event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
        var tabs = Array.prototype.slice.call(modal.querySelectorAll('.cfg-tab'));
        var i = tabs.indexOf(document.activeElement);
        if (i < 0) return;
        event.preventDefault();
        var next = tabs[(i + (event.key === 'ArrowDown' || event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
        next.focus();
        showTab(next.dataset.tab);
    });

    // ---------------- Abrir / cerrar ----------------
    window.openSettingsModal = function (tab) {
        document.getElementById('userMenu')?.classList.remove('open');
        lastFocus = document.activeElement;
        syncPrefControls();
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('cfg-lock');
        requestAnimationFrame(function () { modal.classList.add('is-open'); });
        showTab(typeof tab === 'string' ? tab : 'cuenta');
        setTimeout(function () { modal.querySelector('.cfg-tab[aria-selected="true"]')?.focus(); }, 60);
    };

    window.closeSettingsModal = function () {
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        modal.hidden = true;
        document.body.classList.remove('cfg-lock');
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    };

    modal.addEventListener('click', function (event) { if (event.target === modal) window.closeSettingsModal(); });
    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;
        if (event.key === 'Escape') { window.closeSettingsModal(); return; }
        if (event.key === 'Tab') {
            var focusables = Array.prototype.filter.call(
                modal.querySelectorAll('button, a[href], input:not([disabled]), select, textarea'),
                function (el) { return el.offsetParent !== null; }
            );
            if (!focusables.length) return;
            var first = focusables[0], last = focusables[focusables.length - 1];
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });

    // ---------------- Mi cuenta ----------------
    $('cfgPerfilForm').addEventListener('submit', async function (event) {
        event.preventDefault();
        var msg = $('cfgPerfilMsg');
        var nombre = $('cfgNombre').value.trim();
        var apellido = $('cfgApellido').value.trim();
        var telefono = $('cfgTelefono').value.trim();
        if (nombre.length < 2) { setMsg(msg, 'Escribe tu nombre (mínimo 2 letras).', 'error'); $('cfgNombre').focus(); return; }
        if (telefono && !/^\d{8,9}$/.test(telefono)) { setMsg(msg, 'El teléfono debe tener 8 o 9 dígitos.', 'error'); $('cfgTelefono').focus(); return; }
        var btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        setMsg(msg, 'Guardando…');
        try {
            var res = await fetch(ENDPOINT, { method: 'POST', body: new URLSearchParams({ accion: 'guardar_perfil', nombre: nombre, apellido: apellido, telefono: telefono }) });
            var text = (await res.text()).trim();
            if (!res.ok) {
                var m = text;
                try { m = JSON.parse(text).message || text; } catch (e) { /* texto plano */ }
                setMsg(msg, m || 'No se pudo guardar.', 'error');
                return;
            }
            // SESSION es una const global de panel.php (no cuelga de window).
            if (typeof SESSION !== 'undefined') {
                SESSION.nombre = nombre;
                SESSION.apellido = apellido;
                SESSION.telefono = telefono;
            }
            if (typeof window.refreshAvatarUI === 'function') window.refreshAvatarUI();
            var full = (nombre + ' ' + apellido).trim();
            $('cfgSideName').textContent = full;
            $('cfgProfileName').textContent = full;
            modal.querySelectorAll('.avatar-initial').forEach(function (el) { el.textContent = nombre.charAt(0).toUpperCase(); });
            setMsg(msg, 'Datos actualizados ✓', 'ok');
        } catch (e) {
            setMsg(msg, 'Error de conexión. Intenta de nuevo.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // ---------------- Seguridad: contrasena ----------------
    modal.querySelectorAll('.cfg-eye').forEach(function (eye) {
        eye.addEventListener('click', function () {
            var input = eye.parentElement.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            eye.querySelector('span').textContent = show ? 'visibility_off' : 'visibility';
            eye.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
        });
    });

    function passChecks() {
        var v = $('cfgPassNueva').value;
        return {
            len: v.length >= 8,
            upper: /[A-Z]/.test(v),
            lower: /[a-z]/.test(v),
            num: /[0-9]/.test(v),
            sym: /[!@#$%&*_-]/.test(v),
            match: v !== '' && v === $('cfgPassConfirm').value
        };
    }

    function updateMeter() {
        var c = passChecks();
        var score = ['len', 'upper', 'lower', 'num', 'sym'].filter(function (k) { return c[k]; }).length;
        var bar = $('cfgMeterBar');
        bar.style.width = (score * 20) + '%';
        bar.className = score <= 2 ? 'is-weak' : (score < 5 ? 'is-mid' : 'is-strong');
        Object.keys(c).forEach(function (k) {
            var li = modal.querySelector('#cfgReqs [data-req="' + k + '"]');
            if (li) li.classList.toggle('is-ok', c[k]);
        });
    }
    $('cfgPassNueva').addEventListener('input', updateMeter);
    $('cfgPassConfirm').addEventListener('input', updateMeter);

    async function postJson(params) {
        var res = await fetch(ENDPOINT, { method: 'POST', body: new URLSearchParams(params) });
        var data = {};
        try { data = await res.json(); } catch (e) { data = {}; }
        return { ok: res.ok, status: res.status, data: data };
    }

    $('cfgPassForm').addEventListener('submit', async function (event) {
        event.preventDefault();
        var msg = $('cfgPassMsg');
        var actual = $('cfgPassActual').value;
        var nueva = $('cfgPassNueva').value;
        var c = passChecks();
        if (!actual) { setMsg(msg, 'Escribe tu contraseña actual.', 'error'); $('cfgPassActual').focus(); return; }
        if (!(c.len && c.upper && c.lower && c.num && c.sym)) { setMsg(msg, 'La nueva contraseña no cumple todos los requisitos.', 'error'); $('cfgPassNueva').focus(); return; }
        if (!c.match) { setMsg(msg, 'Las contraseñas nuevas no coinciden.', 'error'); $('cfgPassConfirm').focus(); return; }
        var btn = this.querySelector('button[type="submit"]');
        btn.disabled = true;
        setMsg(msg, 'Verificando…');
        try {
            // 1) Re-verificacion con la contrasena actual (accion sensible).
            var re = await postJson({ accion: 'reauth', contrasena: actual });
            if (!re.ok) { setMsg(msg, 'La contraseña actual no es correcta.', 'error'); $('cfgPassActual').focus(); return; }
            // 2) Cambio.
            var r = await postJson({ accion: 'cambiar_contrasena', actual: actual, nueva: nueva });
            if (!r.ok || r.data.status !== 'success') { setMsg(msg, r.data.message || 'No se pudo cambiar la contraseña.', 'error'); return; }
            this.reset();
            updateMeter();
            setMsg(msg, r.data.message || 'Contraseña actualizada ✓', 'ok');
            devicesLoaded = false;
            loadDevices();
        } catch (e) {
            setMsg(msg, 'Error de conexión. Intenta de nuevo.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // ---------------- Seguridad: dispositivos ----------------
    function timeAgo(dateText) {
        var d = new Date(String(dateText).replace(' ', 'T'));
        var mins = Math.round((Date.now() - d.getTime()) / 60000);
        if (!isFinite(mins)) return '';
        if (mins < 2) return 'Activa ahora';
        if (mins < 60) return 'Hace ' + mins + ' min';
        var h = Math.round(mins / 60);
        if (h < 24) return 'Hace ' + h + ' h';
        var days = Math.round(h / 24);
        return 'Hace ' + days + (days === 1 ? ' día' : ' días');
    }

    function deviceIcon(name) {
        var n = String(name).toLowerCase();
        if (/android|iphone|móvil|movil|mobile/.test(n)) return 'smartphone';
        if (/ipad|tablet/.test(n)) return 'tablet';
        return 'computer';
    }

    async function loadDevices() {
        var list = $('cfgDevices');
        devicesLoaded = true;
        try {
            var r = await postJson({ accion: 'listar_sesiones' });
            var items = (r.data && r.data.sesiones) || [];
            if (!items.length) {
                list.innerHTML = '<li class="cfg-devices-empty">Solo este dispositivo tiene la sesión abierta.</li>';
                return;
            }
            list.innerHTML = items.map(function (s) {
                return '<li class="cfg-device' + (s.actual ? ' is-current' : '') + '">' +
                    '<span class="material-symbols-outlined" aria-hidden="true">' + deviceIcon(s.dispositivo) + '</span>' +
                    '<span class="cfg-device-text"><strong>' + esc(s.dispositivo || 'Dispositivo') + '</strong>' +
                    '<small>' + esc(s.ip) + ' · ' + esc(s.actual ? 'Este dispositivo' : timeAgo(s.ultima)) + '</small></span>' +
                    (s.actual ? '<span class="cfg-pill is-on">Actual</span>' : '') +
                    '</li>';
            }).join('');
        } catch (e) {
            devicesLoaded = false;
            list.innerHTML = '<li class="cfg-devices-empty">No se pudieron cargar los dispositivos.</li>';
        }
    }

    $('cfgCloseOthers').addEventListener('click', async function () {
        if (!window.confirm('¿Cerrar la sesión en todos los demás dispositivos? Este seguirá conectado.')) return;
        var btn = this;
        btn.disabled = true;
        try {
            var r = await postJson({ accion: 'cerrar_sesion_dispositivos' });
            setMsg($('cfgDevicesMsg'), r.ok ? 'Listo: cerramos las demás sesiones.' : (r.data.message || 'No se pudo completar.'), r.ok ? 'ok' : 'error');
            loadDevices();
        } catch (e) {
            setMsg($('cfgDevicesMsg'), 'Error de conexión.', 'error');
        } finally {
            btn.disabled = false;
        }
    });

    // ---------------- Seguridad: verificacion en dos pasos ----------------
    var mfaState = null;

    function renderScore() {
        var on = !!(mfaState && mfaState.habilitado);
        $('cfgScore').className = 'cfg-score ' + (on ? 'is-good' : 'is-warn');
        $('cfgScoreIcon').textContent = on ? 'verified_user' : 'gpp_maybe';
        $('cfgScoreTitle').textContent = on ? 'Tu cuenta está bien protegida' : 'Refuerza la seguridad de tu cuenta';
        $('cfgScoreText').textContent = on
            ? 'Tienes activa la verificación en dos pasos y tus datos sensibles se guardan cifrados.'
            : 'Activa la verificación en dos pasos: es la mejor protección si alguien conoce tu contraseña.';
        var dot = modal.querySelector('.cfg-tab[data-tab="seguridad"] .cfg-tab-dot');
        if (dot) dot.hidden = on;
    }

    function renderMfa() {
        var on = !!mfaState.habilitado;
        var pill = $('cfgMfaPill');
        pill.textContent = on ? 'Activa' : 'Inactiva';
        pill.className = 'cfg-pill ' + (on ? 'is-on' : 'is-off');
        $('cfgMfaEnroll').hidden = on;
        $('cfgMfaManage').hidden = !on;
        if (on) {
            $('cfgMfaRestantes').innerHTML = 'Te pediremos un código de tu app al iniciar sesión. Códigos de respaldo disponibles: <strong>' + Number(mfaState.restantes) + '</strong> de 8.';
            $('cfgMfaOffForm').hidden = !!mfaState.obligatorio;
            $('cfgMfaObligatorio').hidden = !mfaState.obligatorio;
        } else {
            $('cfgKey').textContent = String(mfaState.secreto || '').replace(/(.{4})/g, '$1 ').trim();
            var qr = $('cfgQr');
            // QR generado en el navegador: el secreto no sale a ningun servicio externo.
            if (mfaState.uri && typeof window.qrcode === 'function') {
                var code = window.qrcode(0, 'M');
                code.addData(mfaState.uri);
                code.make();
                qr.innerHTML = code.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
                qr.classList.remove('is-fallback');
            } else {
                qr.textContent = 'Usa la clave manual';
                qr.classList.add('is-fallback');
            }
        }
        renderScore();
    }

    async function loadMfa() {
        try {
            var r = await postJson({ accion: 'mfa_estado' });
            if (r.ok && r.data.status === 'success') {
                mfaState = r.data;
                renderMfa();
            }
        } catch (e) {
            setMsg($('cfgMfaMsg'), 'No se pudo cargar el estado de la verificación.', 'error');
        }
    }

    function copyText(text, btn) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(text).then(function () {
            var icon = btn.querySelector('.material-symbols-outlined');
            if (!icon) return;
            icon.textContent = 'check';
            setTimeout(function () { icon.textContent = 'content_copy'; }, 1400);
        });
    }

    $('cfgKeyCopy').addEventListener('click', function () { copyText($('cfgKey').textContent.replace(/\s+/g, ''), this); });
    $('cfgCodesCopy').addEventListener('click', function () {
        var codes = Array.prototype.map.call(modal.querySelectorAll('#cfgCodesList li'), function (li) { return li.textContent; });
        copyText(codes.join('\n'), this);
    });

    function showCodes(codes) {
        $('cfgCodesList').innerHTML = codes.map(function (c) { return '<li>' + esc(c) + '</li>'; }).join('');
        $('cfgCodes').hidden = false;
        $('cfgCodes').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    modal.querySelectorAll('.cfg-mfa-form').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            var accion = form.dataset.accion;
            var input = form.querySelector('input[name="codigo"]');
            var codigo = input.value.trim();
            var msg = $('cfgMfaMsg');
            if (!/^\d{6}$/.test(codigo) && !/^[A-Za-z0-9]{4}-?[A-Za-z0-9]{4}$/.test(codigo)) {
                setMsg(msg, 'Escribe el código de 6 dígitos de tu app.', 'error');
                input.focus();
                return;
            }
            if (accion === 'desactivar' && !window.confirm('¿Seguro que quieres desactivar la verificación en dos pasos?')) return;
            var btn = form.querySelector('button[type="submit"]');
            btn.disabled = true;
            setMsg(msg, 'Verificando…');
            try {
                var res = await fetch(SEGURIDAD, { method: 'POST', body: new URLSearchParams({ accion: accion, codigo: codigo }) });
                var data = {};
                try { data = await res.json(); } catch (e) { data = {}; }
                if (!res.ok || data.status !== 'success') {
                    setMsg(msg, data.message || 'No se pudo completar.', 'error');
                    return;
                }
                input.value = '';
                $('cfgCodes').hidden = true;
                if (accion === 'activar') setMsg(msg, 'Verificación en dos pasos activada ✓', 'ok');
                if (accion === 'regenerar') setMsg(msg, 'Nuevos códigos generados ✓', 'ok');
                if (accion === 'desactivar') setMsg(msg, 'Verificación desactivada. Puedes volver a activarla cuando quieras.', 'ok');
                await loadMfa();
                if (data.codigos && data.codigos.length) showCodes(data.codigos);
            } catch (e) {
                setMsg(msg, 'Error de conexión. Intenta de nuevo.', 'error');
            } finally {
                btn.disabled = false;
            }
        });
    });

    applyPrefs();


    // ---------------- Direccion y datos bancarios (consumidor) ----------------
    (function () {
        var pDir = modal.querySelector('[data-panel="direccion"]');
        if (!pDir) return;
        var API = pDir.dataset.api;
        var cargado = false, pendiente = null;

        async function cdPost(params) {
            var res = await fetch(API, { method: 'POST', body: new URLSearchParams(params) });
            var data = {};
            try { data = await res.json(); } catch (e) { data = {}; }
            return { ok: res.ok, data: data };
        }
        // Envia; si el servidor pide la contrasena otra vez, la pide y reintenta.
        async function enviar(params, msgEl) {
            var r = await cdPost(params);
            if (!r.ok && r.data && r.data.reauth) {
                pendiente = { params: params, msgEl: msgEl };
                $('cdReauth').hidden = false;
                $('cdReauthPass').value = '';
                $('cdReauthPass').focus();
                setMsg(msgEl, 'Confirma tu contraseña para continuar.', 'error');
                return null;
            }
            return r;
        }
        $('cdReauthOk').addEventListener('click', async function () {
            var pass = $('cdReauthPass').value;
            if (!pass) { setMsg($('cdReauthMsg'), 'Escribe tu contraseña.', 'error'); return; }
            var res = await fetch(ENDPOINT, { method: 'POST', body: new URLSearchParams({ accion: 'reauth', contrasena: pass }) });
            if (!res.ok) { setMsg($('cdReauthMsg'), 'La contraseña no es correcta.', 'error'); return; }
            setMsg($('cdReauthMsg'), '');
            $('cdReauth').hidden = true;
            var p = pendiente; pendiente = null;
            if (p) { var r = await enviar(p.params, p.msgEl); if (r) tratar(r, p.msgEl); }
        });
        function tratar(r, msgEl) {
            if (r.ok && r.data.status === 'success') { pintar(r.data); setMsg(msgEl, r.data.message || 'Guardado.', 'ok'); }
            else setMsg(msgEl, (r.data && r.data.message) || 'No pudimos guardar. Intenta de nuevo.', 'error');
        }

        async function opciones(nivel, extra, sel, vacio, valor) {
            sel.innerHTML = '<option value="">' + vacio + '</option>';
            var q = new URLSearchParams(Object.assign({ nivel: nivel }, extra));
            var res = await fetch(API.replace('consumidor_datos.php', 'ubicaciones.php') + '?' + q);
            var d = {}; try { d = await res.json(); } catch (e) { d = {}; }
            (d.items || []).forEach(function (n) { var o = document.createElement('option'); o.value = n; o.textContent = n; sel.appendChild(o); });
            sel.disabled = !(d.items || []).length;
            if (valor) sel.value = valor;
        }
        var prov = $('cdProv'), dist = $('cdDist'), corr = $('cdCorr');
        prov.addEventListener('change', function () {
            corr.innerHTML = '<option value="">Elige el corregimiento</option>'; corr.disabled = true;
            if (prov.value) opciones('distritos', { provincia: prov.value }, dist, 'Elige el distrito'); else { dist.innerHTML = '<option value="">Elige el distrito</option>'; dist.disabled = true; }
        });
        dist.addEventListener('change', function () {
            if (dist.value) opciones('corregimientos', { provincia: prov.value, distrito: dist.value }, corr, 'Elige el corregimiento'); else { corr.innerHTML = '<option value="">Elige el corregimiento</option>'; corr.disabled = true; }
        });

        async function pintar(d) {
            var dir = d.direccion;
            if (!prov.options.length || prov.options.length < 2) await opciones('provincias', {}, prov, 'Elige la provincia');
            if (dir) {
                prov.value = dir.provincia;
                await opciones('distritos', { provincia: dir.provincia }, dist, 'Elige el distrito', dir.distrito);
                await opciones('corregimientos', { provincia: dir.provincia, distrito: dir.distrito }, corr, 'Elige el corregimiento', dir.corregimiento);
                $('cdDetalle').value = dir.detalle || ''; $('cdRef').value = dir.referencia || '';
            }
            var bsel = $('cdBanco');
            if (bsel.options.length < 2) (d.bancos || []).forEach(function (b) { var o = document.createElement('option'); o.value = b; o.textContent = b; bsel.appendChild(o); });
            var c = d.cuenta;
            $('cdCuentaActual').hidden = !c;
            if (c) { $('cdCuentaTitulo').textContent = c.banco + ' · ' + c.tipo; $('cdCuentaSub').textContent = c.titular + ' — cuenta terminada en ' + c.ultimos; }
            $('cdCuentaGuardar').lastChild.textContent = c ? 'Actualizar cuenta' : 'Guardar cuenta';
            var t = d.tarjeta;
            $('cdTarjetaActual').hidden = !t;
            if (t) { $('cdTarjetaTitulo').textContent = t.marca + ' •••• ' + t.ultimos; $('cdTarjetaSub').textContent = t.titular + ' — vence ' + t.vence; }
            $('cdTarjetaGuardar').lastChild.textContent = t ? 'Actualizar tarjeta' : 'Guardar tarjeta';
            $('cdYappyActual').hidden = !d.yappy;
            if (d.yappy) { $('cdYappyTitulo').textContent = d.yappy.slice(0, 4) + '-' + d.yappy.slice(4); $('cdYappy').value = ''; }
        }

        window.cdCargar = async function () {
            if (cargado) return;
            var r = await cdPost({ accion: 'obtener' });
            if (r.ok && r.data.status === 'success') { cargado = true; pintar(r.data); }
        };

        $('cdDirForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var m = $('cdDirMsg');
            if (!prov.value || !dist.value || !corr.value || !$('cdDetalle').value.trim()) { setMsg(m, 'Completa provincia, distrito, corregimiento y la calle o casa.', 'error'); return; }
            var r = await enviar({ accion: 'guardar_direccion', provincia: prov.value, distrito: dist.value, corregimiento: corr.value, detalle: $('cdDetalle').value.trim(), referencia: $('cdRef').value.trim() }, m);
            if (r) tratar(r, m);
        });
        $('cdCuentaForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var m = $('cdCuentaMsg');
            var r = await enviar({ accion: 'datos_pago', op: 'guardar_cuenta', banco: $('cdBanco').value, tipo: $('cdTipo').value, titular: $('cdTitular').value.trim(), cuenta: $('cdNumCuenta').value }, m);
            if (r) { tratar(r, m); if (r.ok && r.data.status === 'success') { $('cdNumCuenta').value = ''; } }
        });
        $('cdCuentaQuitar').addEventListener('click', async function () {
            if (!window.confirm('¿Quitar tu cuenta bancaria guardada?')) return;
            var m = $('cdCuentaMsg'); var r = await enviar({ accion: 'datos_pago', op: 'quitar_cuenta' }, m); if (r) tratar(r, m);
        });
        $('cdTarNumero').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 16).replace(/(.{4})/g, '$1 ').trim(); });
        $('cdTarVence').addEventListener('input', function () { var d = this.value.replace(/\D/g, '').slice(0, 4); this.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d; });
        $('cdTarjetaForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var m = $('cdTarjetaMsg');
            var r = await enviar({ accion: 'datos_pago', op: 'guardar_tarjeta', titular: $('cdTarTitular').value, numero: $('cdTarNumero').value, vence: $('cdTarVence').value }, m);
            if (r) { tratar(r, m); if (r.ok && r.data.status === 'success') { $('cdTarNumero').value = ''; } }
        });
        $('cdTarjetaQuitar').addEventListener('click', async function () {
            if (!window.confirm('¿Quitar tu tarjeta guardada?')) return;
            var m = $('cdTarjetaMsg'); var r = await enviar({ accion: 'datos_pago', op: 'quitar_tarjeta' }, m); if (r) tratar(r, m);
        });
        $('cdYappy').addEventListener('input', function () {
            var d = this.value.replace(/\D/g, '').slice(0, 8);
            this.value = d.length > 4 ? d.slice(0, 4) + '-' + d.slice(4) : d;
        });
        $('cdYappyForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            var m = $('cdYappyMsg'); var r = await enviar({ accion: 'datos_pago', op: 'guardar_yappy', yappy: $('cdYappy').value }, m);
            if (r) { tratar(r, m); if (r.ok && r.data.status === 'success') $('cdYappy').value = ''; }
        });
        $('cdYappyQuitar').addEventListener('click', async function () {
            if (!window.confirm('¿Quitar tu número Yappy?')) return;
            var m = $('cdYappyMsg'); var r = await enviar({ accion: 'datos_pago', op: 'quitar_yappy' }, m); if (r) tratar(r, m);
        });
    })();
})();
