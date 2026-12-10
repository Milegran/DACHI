/*
 * DACHI - Menu "Categorias" del menu superior del consumidor.
 * Lee las categorias activas (con la imagen que define el admin en
 * Admin > Categorias) desde public/api/categorias.php y las muestra en un
 * panel desplegable. Al elegir una, filtra el catalogo; desde otras
 * paginas lleva a panel.php?categoria=...#productos.
 */
(function () {
    'use strict';

    var script = document.getElementById('dachiCatScript');
    var BASE = script ? script.getAttribute('data-base') || '' : '';
    var toggle = document.getElementById('dachiCatToggle');
    var menu = document.getElementById('dachiCatMenu');
    var grid = document.getElementById('dachiCatGrid');
    var cache = null;

    function esc(value) {
        return String(value == null ? '' : value).replace(/[&<>'"]/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c];
        });
    }

    // Promesa compartida: el inicio (panel.php) tambien usa esta lista.
    function load() {
        if (!cache) {
            cache = fetch(BASE + 'public/api/categorias.php', { credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) { return data && data.status === 'success' ? data.categorias : []; })
                .catch(function () { return []; });
        }
        return cache;
    }

    function goTo(name) {
        if (window.DachiShop && typeof window.DachiShop.filterCategory === 'function') {
            window.DachiShop.filterCategory(name);
            close();
            return;
        }
        var url = BASE + 'panel.php' + (name ? '?categoria=' + encodeURIComponent(name) : '') + '#productos';
        window.location.href = url;
    }

    function render(list) {
        if (!list.length) {
            grid.innerHTML = '<p class="dachi-cat-loading">No hay categor&iacute;as disponibles.</p>';
            return;
        }
        grid.innerHTML = list.map(function (cat) {
            var total = Number(cat.total) || 0;
            return '' +
                '<button class="dachi-cat-card' + (total ? '' : ' is-empty') + '" data-cat="' + esc(cat.nombre) + '" type="button">' +
                    '<span class="dachi-cat-img"><img alt="" loading="lazy" src="' + esc(BASE + cat.imagen) + '" /></span>' +
                    '<span class="dachi-cat-name">' + esc(cat.nombre) + '</span>' +
                    '<span class="dachi-cat-count">' + (total ? total + (total === 1 ? ' producto' : ' productos') : 'Pr&oacute;ximamente') + '</span>' +
                '</button>';
        }).join('');
    }

    function open() {
        if (!menu) return;
        menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
        toggle.classList.add('is-open');
        requestAnimationFrame(function () { menu.classList.add('is-open'); });
        load().then(render);
    }

    function close() {
        if (!menu || menu.hidden) return;
        menu.classList.remove('is-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.classList.remove('is-open');
        menu.hidden = true;
    }

    if (toggle && menu) {
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            if (menu.hidden) open(); else close();
        });
        grid.addEventListener('click', function (event) {
            var card = event.target.closest('.dachi-cat-card');
            if (card) goTo(card.getAttribute('data-cat'));
        });
        grid.addEventListener('error', function (event) {
            var img = event.target;
            if (img.tagName === 'IMG' && !img.dataset.fallback) {
                img.dataset.fallback = '1';
                img.src = BASE + 'img/categorias/otros.svg';
            }
        }, true);
        menu.querySelector('[data-cat-all]').addEventListener('click', function (event) {
            if (window.DachiShop) {
                event.preventDefault();
                goTo('Todas');
            }
        });
        document.addEventListener('click', function (event) {
            if (!menu.hidden && !menu.contains(event.target) && !toggle.contains(event.target)) close();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !menu.hidden) {
                close();
                toggle.focus();
            }
        });
    }

    window.DachiCategorias = { load: load, open: open, close: close };
})();
