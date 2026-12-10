/*
 * DACHI - Token CSRF automatico.
 *
 * Lee el token de <meta name="csrf-token"> y lo adjunta a:
 *   - toda peticion fetch() del mismo origen que no sea GET/HEAD
 *     (cabecera X-CSRF-Token);
 *   - todo formulario POST, enviado por el usuario o con form.submit()
 *     (campo oculto csrf_token).
 * El servidor lo valida en SecurityBootstrap::sessionStart().
 */
(function () {
    'use strict';

    var meta = document.querySelector('meta[name="csrf-token"]');
    var token = meta ? meta.getAttribute('content') : (window.DACHI_CSRF || '');
    if (!token) return;
    window.DACHI_CSRF = token;

    function mismoOrigen(url) {
        try {
            return new URL(url, window.location.href).origin === window.location.origin;
        } catch (_e) {
            return false;
        }
    }

    var fetchOriginal = window.fetch;
    if (typeof fetchOriginal === 'function') {
        window.fetch = function (input, init) {
            init = init || {};
            var metodo = String(init.method || (input && input.method) || 'GET').toUpperCase();
            var url = typeof input === 'string' ? input : (input && input.url) || '';
            if (metodo !== 'GET' && metodo !== 'HEAD' && mismoOrigen(url)) {
                var headers = new Headers(init.headers || (input && input.headers) || {});
                if (!headers.has('X-CSRF-Token')) headers.set('X-CSRF-Token', token);
                init = Object.assign({}, init, { headers: headers, credentials: init.credentials || 'same-origin' });
            }
            return fetchOriginal.call(this, input, init);
        };
    }

    var xhrOpen = XMLHttpRequest.prototype.open;
    var xhrSend = XMLHttpRequest.prototype.send;
    XMLHttpRequest.prototype.open = function (method, url) {
        this.__dachiCsrf = String(method).toUpperCase() !== 'GET' && mismoOrigen(url);
        return xhrOpen.apply(this, arguments);
    };
    XMLHttpRequest.prototype.send = function () {
        if (this.__dachiCsrf) {
            try { this.setRequestHeader('X-CSRF-Token', token); } catch (_e) { /* ya enviado */ }
        }
        return xhrSend.apply(this, arguments);
    };

    function prepararFormulario(form) {
        if (!form || String(form.method).toLowerCase() !== 'post') return;
        if (!mismoOrigen(form.action || window.location.href)) return;
        var campo = form.querySelector('input[name="csrf_token"]');
        if (!campo) {
            campo = document.createElement('input');
            campo.type = 'hidden';
            campo.name = 'csrf_token';
            form.appendChild(campo);
        }
        campo.value = token;
    }

    document.addEventListener('submit', function (event) {
        prepararFormulario(event.target);
    }, true);

    var submitOriginal = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        prepararFormulario(this);
        return submitOriginal.call(this);
    };
})();
