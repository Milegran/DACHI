/* DACHI - Pagina de seguridad (activacion y gestion de MFA). */
(function () {
    'use strict';

    var errorBox = document.getElementById('secError');

    function mostrarError(mensaje) {
        errorBox.textContent = mensaje;
        errorBox.hidden = false;
    }

    // QR generado en el navegador: el secreto nunca sale a un servicio externo.
    var qr = document.getElementById('secQr');
    if (qr && qr.dataset.uri && typeof window.qrcode === 'function') {
        var codigo = window.qrcode(0, 'M');
        codigo.addData(qr.dataset.uri);
        codigo.make();
        qr.innerHTML = codigo.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
    } else if (qr) {
        qr.classList.add('is-fallback');
        qr.textContent = 'Usa la clave manual';
    }

    function copiar(texto, boton) {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(texto).then(function () {
            var icono = boton.querySelector('.material-symbols-outlined');
            if (!icono) return;
            icono.textContent = 'check';
            setTimeout(function () { icono.textContent = 'content_copy'; }, 1400);
        });
    }

    var copiarClave = document.getElementById('secCopy');
    if (copiarClave) {
        copiarClave.addEventListener('click', function () {
            copiar(document.getElementById('secKey').textContent.replace(/\s+/g, ''), copiarClave);
        });
    }

    function mostrarCodigos(codigos, continuar) {
        var lista = document.getElementById('secCodesList');
        lista.innerHTML = '';
        codigos.forEach(function (c) {
            var li = document.createElement('li');
            li.textContent = c;
            lista.appendChild(li);
        });
        var seccion = document.getElementById('secCodes');
        seccion.hidden = false;
        if (continuar) document.getElementById('secContinue').href = continuar;
        document.getElementById('secCodesCopy').onclick = function () {
            copiar(codigos.join('\n'), this);
        };
        document.querySelectorAll('.sec-card:not(#secCodes)').forEach(function (card) { card.hidden = true; });
        seccion.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    document.querySelectorAll('form.sec-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            errorBox.hidden = true;
            if (form.dataset.confirmar && !window.confirm(form.dataset.confirmar)) return;
            var input = form.querySelector('input[name="codigo"]');
            var valor = input.value.trim();
            if (!/^\d{6}$/.test(valor) && !/^[A-Za-z0-9]{4}-?[A-Za-z0-9]{4}$/.test(valor)) {
                mostrarError('Escribe el codigo de 6 digitos de tu app.');
                input.focus();
                return;
            }
            var boton = form.querySelector('button[type="submit"]');
            boton.disabled = true;
            fetch('seguridad.php', {
                method: 'POST',
                body: new URLSearchParams({ accion: form.dataset.accion, codigo: valor })
            }).then(function (r) { return r.json(); }).then(function (data) {
                if (data.status !== 'success') {
                    mostrarError(data.message || 'No se pudo completar la accion.');
                    input.select();
                    return;
                }
                if (data.codigos) {
                    mostrarCodigos(data.codigos, data.redirect);
                } else {
                    window.location.reload();
                }
            }).catch(function () {
                mostrarError('Error de conexion con el servidor.');
            }).finally(function () {
                boton.disabled = false;
            });
        });
    });
})();
