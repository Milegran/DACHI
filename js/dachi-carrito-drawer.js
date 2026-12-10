/*
 * DACHI - Carrito lateral (drawer).
 * Abre un panel desde la derecha con los productos del carrito, permite
 * cambiar cantidades o quitar productos y lleva a public/carrito.php
 * para pagar. Todo el texto dinamico se escapa antes de insertarse.
 */
(function () {
    'use strict';

    var script = document.getElementById('cartDrawerScript');
    var BASE = script ? script.getAttribute('data-base') || '' : '';
    var ENDPOINT = BASE + 'public/carrito.php';
    var drawer = document.getElementById('cartDrawer');
    var overlay = document.getElementById('cartDrawerOverlay');
    if (!drawer || !overlay) return;

    var list = document.getElementById('cartDrawerList');
    var empty = document.getElementById('cartDrawerEmpty');
    var foot = document.getElementById('cartDrawerFoot');
    var loading = document.getElementById('cartDrawerLoading');
    var live = document.getElementById('cartDrawerLive');
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var lastFocus = null;
    var state = null;
    var busy = false;
    var highlightId = 0;

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>'"]/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c];
        });
    }

    function money(value) {
        return '$' + Number(value || 0).toFixed(2);
    }

    function send(action, data) {
        var body = new URLSearchParams(Object.assign({ accion: action }, data || {}));
        return fetch(ENDPOINT, { method: 'POST', body: body }).then(function (r) { return r.json(); });
    }

    function updateBadges(total) {
        total = Number(total) || 0;
        ['panelCartCount', 'contadorNav'].forEach(function (id) {
            var badge = document.getElementById(id);
            if (!badge) return;
            badge.textContent = total;
            badge.classList.toggle('hidden', total === 0);
        });
        document.querySelectorAll('.dachi-topnav-link[href$="carrito.php"]').forEach(function (link) {
            var badge = link.querySelector('[data-cart-count]');
            if (total === 0) {
                if (badge) badge.remove();
                return;
            }
            if (!badge) {
                badge = document.createElement('span');
                badge.className = 'dachi-topnav-badge';
                badge.setAttribute('data-cart-count', '');
                link.appendChild(badge);
            }
            badge.textContent = total;
        });
    }

    function itemImage(item) {
        if (item.imagen) {
            return '<img alt="" loading="lazy" src="' + esc(BASE + item.imagen) + '" />';
        }
        return '<span class="cart-item-initial">' + esc(String(item.nombre || '?').charAt(0).toUpperCase()) + '</span>';
    }

    function render() {
        loading.hidden = true;
        var items = (state && state.items) || [];
        var units = Number(state && state.total_unidades) || 0;
        document.getElementById('cartDrawerCount').textContent =
            units + (units === 1 ? ' producto' : ' productos');
        updateBadges(units);

        empty.hidden = items.length > 0;
        foot.hidden = items.length === 0;
        if (!items.length) {
            list.innerHTML = '';
            return;
        }

        document.getElementById('cartDrawerTotal').textContent = money(state.total);
        document.getElementById('cartDrawerWarn').hidden = !!state.puede_comprar;
        var checkout = document.getElementById('cartDrawerCheckout');
        checkout.classList.toggle('is-disabled', !state.puede_comprar);
        checkout.setAttribute('aria-disabled', state.puede_comprar ? 'false' : 'true');

        list.innerHTML = items.map(function (item) {
            var id = Number(item.id);
            var qty = Number(item.cantidad);
            var max = Math.min(99, Number(item.stock) || 0);
            return '' +
                '<li class="cart-item' + (id === highlightId ? ' is-new' : '') + (item.stock_suficiente ? '' : ' is-warn') + '" data-id="' + id + '">' +
                    '<div class="cart-item-img">' + itemImage(item) + '</div>' +
                    '<div class="cart-item-info">' +
                        '<p class="cart-item-producer">' + esc(item.productor) + '</p>' +
                        '<h3 class="cart-item-name">' + esc(item.nombre) + '</h3>' +
                        '<p class="cart-item-price">' + money(item.precio) + ' c/u' +
                            (Number(item.descuento) > 0 ? ' <del>' + money(item.precio_original) + '</del> <span class="cart-item-deal">-' + Math.round(Number(item.descuento)) + '%</span>' : '') +
                        '</p>' +
                        (item.stock_suficiente ? '' : '<p class="cart-item-stock">No hay suficiente cantidad disponible</p>') +
                        '<div class="cart-item-actions">' +
                            '<div class="cart-qty" role="group" aria-label="Cantidad de ' + esc(item.nombre) + '">' +
                                '<button aria-label="Quitar uno" data-act="dec" type="button"><span class="material-symbols-outlined">' + (qty <= 1 ? 'delete' : 'remove') + '</span></button>' +
                                '<span aria-live="polite">' + qty + '</span>' +
                                '<button aria-label="Agregar uno" data-act="inc" type="button"' + (qty >= max ? ' disabled' : '') + '><span class="material-symbols-outlined">add</span></button>' +
                            '</div>' +
                            '<button class="cart-item-remove" data-act="del" type="button">Quitar</button>' +
                        '</div>' +
                    '</div>' +
                    '<strong class="cart-item-subtotal">' + money(item.subtotal) + '</strong>' +
                '</li>';
        }).join('');
        highlightId = 0;
    }

    function refresh() {
        return send('resumen').then(function (data) {
            if (data && data.status === 'success') state = data;
            render();
            return state;
        }).catch(function () {
            loading.hidden = true;
        });
    }

    function focusables() {
        return Array.prototype.filter.call(
            drawer.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'),
            function (el) { return el.offsetParent !== null; }
        );
    }

    function open(options) {
        options = options || {};
        if (options.highlight) highlightId = Number(options.highlight);
        if (!drawer.classList.contains('is-open')) {
            lastFocus = document.activeElement;
            overlay.hidden = false;
            drawer.setAttribute('aria-hidden', 'false');
            document.documentElement.classList.add('cart-drawer-lock');
            requestAnimationFrame(function () {
                overlay.classList.add('is-open');
                drawer.classList.add('is-open');
                drawer.focus({ preventScroll: true });
            });
        }
        if (!state) loading.hidden = false;
        return refresh();
    }

    function close() {
        if (!drawer.classList.contains('is-open')) return;
        drawer.classList.remove('is-open');
        overlay.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
        document.documentElement.classList.remove('cart-drawer-lock');
        setTimeout(function () { overlay.hidden = true; }, reduced ? 0 : 300);
        if (lastFocus && typeof lastFocus.focus === 'function') lastFocus.focus({ preventScroll: true });
    }

    function change(id, action, qty) {
        if (busy) return;
        busy = true;
        drawer.classList.add('is-busy');
        var request = action === 'del' || qty <= 0
            ? send('eliminar', { id_producto: String(id) })
            : send('actualizar', { id_producto: String(id), cantidad: String(qty) });
        request.then(function (data) {
            if (data && data.status === 'success' && data.items) {
                state = data;
                render();
                live.textContent = 'Carrito actualizado';
            } else {
                live.textContent = (data && data.message) || 'No se pudo actualizar el carrito';
                return refresh();
            }
        }).catch(function () {
            live.textContent = 'No se pudo conectar con el carrito';
        }).then(function () {
            busy = false;
            drawer.classList.remove('is-busy');
        });
    }

    list.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-act]');
        if (!button) return;
        var row = button.closest('.cart-item');
        var id = Number(row && row.getAttribute('data-id'));
        var item = ((state && state.items) || []).find(function (i) { return Number(i.id) === id; });
        if (!item) return;
        var act = button.getAttribute('data-act');
        var qty = Number(item.cantidad) + (act === 'inc' ? 1 : act === 'dec' ? -1 : 0);
        change(id, act === 'dec' && qty <= 0 ? 'del' : act, qty);
    });

    document.getElementById('cartDrawerCheckout').addEventListener('click', function (event) {
        if (this.classList.contains('is-disabled')) event.preventDefault();
    });

    drawer.addEventListener('click', function (event) {
        if (event.target.closest('[data-cart-close]')) {
            var link = event.target.closest('a[href]');
            if (link && link.getAttribute('href').indexOf('#') !== -1 && location.pathname.endsWith('panel.php')) {
                close();
                return;
            }
            if (!link) close();
        }
    });
    overlay.addEventListener('click', close);

    document.addEventListener('keydown', function (event) {
        if (!drawer.classList.contains('is-open')) return;
        if (event.key === 'Escape') {
            close();
            return;
        }
        if (event.key === 'Tab') {
            var items = focusables();
            if (!items.length) return;
            var first = items[0];
            var last = items[items.length - 1];
            if (event.shiftKey && (document.activeElement === first || document.activeElement === drawer)) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });

    // Cualquier enlace al carrito (menu, icono, aviso) abre el panel lateral.
    // Ctrl/Cmd+clic sigue abriendo la pagina completa.
    document.addEventListener('click', function (event) {
        var link = event.target.closest('a[href$="carrito.php"]');
        if (!link || drawer.contains(link)) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
        event.preventDefault();
        open();
    });

    // Foto que no carga -> imagen generica de DACHI.
    list.addEventListener('error', function (event) {
        var img = event.target;
        if (img.tagName === 'IMG' && !img.dataset.fallback) {
            img.dataset.fallback = '1';
            img.src = BASE + 'img/products/placeholder.svg';
        }
    }, true);

    window.DachiCart = { open: open, close: close, refresh: refresh };
})();
