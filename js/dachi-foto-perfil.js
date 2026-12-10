/*
 * DACHI - Foto de perfil (consumidor y productor).
 *
 * - Pinta la foto en todos los avatares de la pagina (boton de la cuenta,
 *   menu de usuario, configuracion). Si no hay foto queda la inicial.
 * - Conecta los bloques [data-foto-field] (subir / quitar) con
 *   public/api/foto_perfil.php. El token CSRF lo adjunta js/dachi-csrf.js.
 * Configuracion: window.DACHI_FOTO = { base, url, endpoint } (FotoPerfilHelper::head).
 */
(function () {
    'use strict';

    var cfg = window.DACHI_FOTO || { base: '', url: '', endpoint: '' };
    var MAX_BYTES = 2 * 1024 * 1024;
    var TIPOS = ['image/jpeg', 'image/png', 'image/webp'];

    function hostsAvatar() {
        var hosts = [];
        document.querySelectorAll('.avatar-initial').forEach(function (el) {
            var host = el.classList.contains('cfg-avatar') ? el : el.parentElement;
            if (host && host !== document.body && hosts.indexOf(host) === -1) hosts.push(host);
        });
        ['dachiUserButton', 'userAvatarBtn'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el && hosts.indexOf(el) === -1) hosts.push(el);
        });
        document.querySelectorAll('[data-foto-preview], [data-foto-host]').forEach(function (el) {
            if (hosts.indexOf(el) === -1) hosts.push(el);
        });
        return hosts;
    }

    function aplicar(url) {
        cfg.url = url || '';
        // url() dentro de una variable CSS se resuelve respecto a la hoja de estilos: se usa ruta absoluta.
        var absoluta = cfg.url ? new URL(cfg.url, document.baseURI).href : '';
        hostsAvatar().forEach(function (host) {
            if (cfg.url) {
                host.style.setProperty('--dachi-foto', 'url("' + absoluta.replace(/"/g, '%22') + '")');
                host.classList.add('dachi-has-foto');
            } else {
                host.style.removeProperty('--dachi-foto');
                host.classList.remove('dachi-has-foto');
            }
        });
        document.querySelectorAll('[data-foto-quitar]').forEach(function (btn) { btn.hidden = !cfg.url; });
    }

    function mensaje(campo, texto, error) {
        var el = campo.querySelector('[data-foto-msg]');
        if (!el) return;
        el.textContent = texto || '';
        el.classList.toggle('is-error', !!error);
    }

    async function enviar(campo, datos) {
        campo.classList.add('is-busy');
        mensaje(campo, 'Guardando…', false);
        try {
            var res = await fetch(cfg.endpoint, { method: 'POST', body: datos, credentials: 'same-origin' });
            var json = await res.json().catch(function () { return null; });
            if (!res.ok || !json || json.status !== 'success') {
                mensaje(campo, (json && json.message) || 'No se pudo guardar la foto.', true);
                return;
            }
            aplicar(json.ruta ? cfg.base + json.ruta + '?v=' + Date.now() : '');
            mensaje(campo, json.message || 'Listo', false);
        } catch (e) {
            mensaje(campo, 'No se pudo conectar con el servidor.', true);
        } finally {
            campo.classList.remove('is-busy');
        }
    }

    function conectar(campo) {
        var input = campo.querySelector('[data-foto-input]');
        var elegir = campo.querySelector('[data-foto-elegir]');
        var quitar = campo.querySelector('[data-foto-quitar]');
        if (!input || !elegir) return;

        elegir.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function () {
            var archivo = input.files && input.files[0];
            input.value = '';
            if (!archivo) return;
            if (TIPOS.indexOf(archivo.type) === -1) {
                mensaje(campo, 'Formato no válido. Usa JPG, PNG o WebP.', true);
                return;
            }
            if (archivo.size > MAX_BYTES) {
                mensaje(campo, 'La imagen no puede superar los 2 MB.', true);
                return;
            }
            var datos = new FormData();
            datos.append('accion', 'subir');
            datos.append('foto', archivo);
            enviar(campo, datos);
        });
        if (quitar) {
            quitar.addEventListener('click', function () {
                var datos = new FormData();
                datos.append('accion', 'quitar');
                enviar(campo, datos);
            });
        }
    }

    function iniciar() {
        document.querySelectorAll('[data-foto-field]').forEach(conectar);
        aplicar(cfg.url);
    }

    window.DachiFoto = { aplicar: aplicar };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
    else iniciar();
})();
