/*
 * Factura animada de un pedido (cliente y proveedor).
 *   DachiFactura.abrir(idPedido)            -> abre la factura
 *   DachiFactura.abrirVarios([id1, id2])    -> pestañas si la compra generó varios pedidos
 * Requiere css/dachi-factura.css y public/api/factura.php.
 */
(function () {
  var script = document.currentScript;
  var API = new URL('../public/api/factura.php', script.src).href;
  var reducido = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var raiz = null, previo = null;
  var LOGO = new URL('../img/LG-recortado.png', script.src).href;
  var QR_SRC = 'https://cdn.jsdelivr.net/npm/qrcode-generator@2.0.4/dist/qrcode.min.js';
  var QR_SRI = 'sha384-o5vdFlIHJf1L/hUFEtj8tgNVtCT+02DKNT3MPA47wJ9Eo5HocC7qCL2YL+sWNsk8';
  var qrCarga = null;
  function cargarQR() {
    if (typeof window.qrcode === 'function') return Promise.resolve();
    if (!qrCarga) qrCarga = new Promise(function (ok, no) {
      var t = document.createElement('script'); t.src = QR_SRC; t.integrity = QR_SRI; t.crossOrigin = 'anonymous'; t.onload = ok; t.onerror = no; document.head.appendChild(t);
    });
    return qrCarga;
  }
  // El QR se dibuja en el navegador: los datos no salen a ningún servicio.
  function pintarQR(papel) {
    var cajas = papel.querySelectorAll('.df-qr[data-qr]');
    if (!cajas.length) return;
    cargarQR().then(function () {
      cajas.forEach(function (c) { var q = window.qrcode(0, 'M'); q.addData(c.getAttribute('data-qr')); q.make(); c.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true }); });
    }).catch(function () { cajas.forEach(function (c) { c.textContent = 'QR no disponible'; c.classList.add('df-qr-off'); }); });
  }

  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function d(n) { return 'B/. ' + Number(n || 0).toFixed(2); }
  function fecha(f) {
    if (!f) return '';
    var m = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
    var p = String(f).slice(0, 10).split('-');
    return p.length === 3 ? parseInt(p[2], 10) + ' de ' + m[parseInt(p[1], 10) - 1] + ' de ' + p[0] : f;
  }
  var ESTADOS = { pendiente: 'Pedido recibido', en_preparacion: 'En preparación', en_transito: 'En camino', entregado: 'Entregado', cancelado: 'Cancelado' };
  var PAGO = { pendiente: ['Pago al entregar', 'pend'], recibido: ['Pagado', 'ok'], reembolsado: ['Reembolsado', 'rem'] };

  function fila(et, val) { return val ? '<tr><th scope="row">' + et + '</th><td>' + esc(val) + '</td></tr>' : ''; }

  function dibujar(f) {
    var pago = PAGO[f.estado_pago] || PAGO.pendiente;
    var cant = 0;
    var filas = f.items.map(function (i, k) {
      cant += i.cantidad;
      return '<tr style="--k:' + Math.min(k, 12) + '"><td class="c">' + (k + 1) + '</td><td class="cod">' + esc(i.codigo) + '</td><td>' + esc(i.nombre) + '</td>' +
        '<td class="c">' + esc(i.unidad) + '</td><td class="n">' + i.cantidad + '</td><td class="n">' + num(i.precio) + '</td><td class="n">' + num(i.subtotal) + '</td></tr>';
    }).join('');
    var prod = f.productor
      ? '<tr><th>Comisión DACHI (' + Number(f.productor.comision_pct).toFixed(1).replace(/\.0$/, '') + ' %)</th><td>− ' + num(f.productor.comision) + '</td></tr>' +
        '<tr class="df-neto"><th>Neto a recibir por el proveedor</th><td>' + num(f.productor.neto) + '</td></tr>'
      : '';
    return '' +
      '<header class="df-enc">' +
        '<div class="df-emisor"><img class="df-logo" src="' + LOGO + '" alt="DACHI">' +
          '<p>Mercado en línea de productores locales<br>Panamá, República de Panamá</p></div>' +
        '<div class="df-doc"><h2 id="dfTitulo">COMPROBANTE DE VENTA</h2>' +
          '<table class="df-mini"><tr><th>N.º</th><td>' + esc(f.numero) + '</td></tr><tr><th>Fecha</th><td>' + fecha(f.fecha) + '</td></tr>' +
          '<tr><th>Pedido</th><td>#' + f.id_pedido + '</td></tr><tr><th>Estado</th><td>' + esc(ESTADOS[f.estado] || f.estado) + '</td></tr></table></div>' +
      '</header>' +
      '<div class="df-partes">' +
        '<section><h3>Datos del proveedor (vendedor)</h3><table class="df-ficha">' +
          fila('Razón / finca', f.proveedor.negocio) + fila('Responsable', f.proveedor.nombre) + fila('Actividad', f.proveedor.tipo) +
          fila('Ubicación', f.proveedor.ubicacion) + fila('Teléfono', f.proveedor.telefono) + fila('Correo', f.proveedor.correo) + '</table></section>' +
        '<section><h3>Datos del cliente (comprador)</h3><table class="df-ficha">' +
          fila('Nombre', f.cliente.nombre) + fila('Cédula', f.cliente.cedula) + fila('Dirección de entrega', f.cliente.direccion) +
          fila('Referencia', f.cliente.referencia) + fila('Teléfono', f.cliente.telefono) + fila('Correo', f.cliente.correo) + '</table></section>' +
      '</div>' +
      '<table class="df-tabla"><thead><tr><th class="c">#</th><th>Código</th><th>Descripción</th><th class="c">Unidad</th><th class="n">Cant.</th><th class="n">P. unit. (B/.)</th><th class="n">Importe (B/.)</th></tr></thead>' +
        '<tbody>' + filas + '</tbody></table>' +
      '<div class="df-base">' +
        '<div class="df-pago"><h3>Condiciones de pago</h3><table class="df-ficha">' + fila('Método', f.metodo_pago) +
          '<tr><th scope="row">Estado del pago</th><td><span class="df-sello df-' + pago[1] + '">' + pago[0] + '</span></td></tr>' +
          fila('Artículos', f.items.length + ' línea' + (f.items.length === 1 ? '' : 's') + ' · ' + cant + ' unidad' + (cant === 1 ? '' : 'es')) + '</table></div>' +
        '<table class="df-tot"><tr><th>Subtotal</th><td>' + num(f.subtotal) + '</td></tr>' + prod +
          '<tr class="df-gran"><th>TOTAL B/.</th><td data-total="' + f.total + '">' + num(f.total) + '</td></tr></table>' +
      '</div>' +
      '<div class="df-verif"><div class="df-qr" data-qr="' + esc('DACHI | ' + f.numero + ' | Pedido ' + f.id_pedido + ' | ' + String(f.fecha).slice(0, 10) + ' | Total B/. ' + num(f.total) + ' | ' + f.proveedor.negocio) + '" aria-label="Código QR del comprobante"></div>' +
        '<div><b>Verificación del comprobante</b><p>Escanea el código para ver el número, la fecha, el total y el proveedor de este comprobante y compararlos con los de tu pedido.</p><p class="df-verif-num">' + esc(f.numero) + '</p></div></div>' +
      '<p class="df-pie">Comprobante de venta electrónico emitido por DACHI como intermediario entre el proveedor y el cliente. ' +
        'Es un documento informativo de la transacción y no sustituye la factura fiscal del proveedor cuando esta sea exigible. ' +
        'Conserva el número ' + esc(f.numero) + ' para consultas con soporte.</p>';
  }

  function num(n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function contar(el) {
    var fin = parseFloat(el.getAttribute('data-total')) || 0;
    if (reducido) { el.textContent = num(fin); return; }
    var ini = null, dur = 900;
    function paso(t) {
      if (ini === null) ini = t;
      var p = Math.min((t - ini) / dur, 1), e = 1 - Math.pow(1 - p, 3);
      el.textContent = num(fin * e);
      if (p < 1) requestAnimationFrame(paso);
    }
    el.textContent = num(0);
    requestAnimationFrame(paso);
  }

  function cerrar() {
    if (!raiz) return;
    document.removeEventListener('keydown', teclas);
    raiz.classList.add('df-saliendo');
    var r = raiz; raiz = null;
    setTimeout(function () { r.remove(); document.body.classList.remove('df-abierta'); if (previo && previo.focus) previo.focus(); }, reducido ? 0 : 220);
  }
  function teclas(e) {
    if (e.key === 'Escape') { cerrar(); return; }
    if (e.key === 'Tab' && raiz) {
      var f = raiz.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])');
      if (!f.length) return;
      var a = f[0], z = f[f.length - 1];
      if (e.shiftKey && document.activeElement === a) { e.preventDefault(); z.focus(); }
      else if (!e.shiftKey && document.activeElement === z) { e.preventDefault(); a.focus(); }
    }
  }

  function montar(ids, idx) {
    var hojas = ids.length > 1
      ? '<div class="df-tabs" role="tablist" aria-label="Pedidos de esta compra">' + ids.map(function (id, k) { return '<button type="button" role="tab" aria-selected="' + (k === idx) + '" data-i="' + k + '">Pedido #' + id + '</button>'; }).join('') + '</div>'
      : '';
    raiz.innerHTML = '<div class="df-caja" role="dialog" aria-modal="true" aria-labelledby="dfTitulo">' +
      '<div class="df-barra">' + hojas + '<span class="df-esp"></span>' +
        '<button type="button" class="df-btn" data-a="imprimir"><span class="material-symbols-outlined" aria-hidden="true">print</span>Imprimir o guardar PDF</button>' +
        '<button type="button" class="df-btn df-x" data-a="cerrar" aria-label="Cerrar factura"><span class="material-symbols-outlined" aria-hidden="true">close</span></button></div>' +
      '<article class="df-papel" id="dfPapel" aria-live="polite"><div class="df-cargando">Preparando tu factura…</div></article></div>';
    raiz.querySelector('[data-a="cerrar"]').addEventListener('click', cerrar);
    raiz.querySelector('[data-a="imprimir"]').addEventListener('click', function () { window.print(); });
    raiz.addEventListener('click', function (e) { if (e.target === raiz) cerrar(); });
    raiz.querySelectorAll('.df-tabs button').forEach(function (b) {
      b.addEventListener('click', function () { montar(ids, parseInt(b.getAttribute('data-i'), 10)); cargar(ids[parseInt(b.getAttribute('data-i'), 10)]); });
    });
  }

  function cargar(id) {
    var papel = raiz.querySelector('#dfPapel');
    fetch(API + '?id_pedido=' + encodeURIComponent(id), { credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return null; }); })
      .then(function (data) {
        if (!data || data.status !== 'success') { papel.innerHTML = '<div class="df-cargando">' + esc((data && data.message) || 'No pudimos cargar la factura.') + '</div>'; return; }
        papel.innerHTML = dibujar(data.factura);
        papel.classList.remove('df-anim'); void papel.offsetWidth; papel.classList.add('df-anim');
        var t = papel.querySelector('[data-total]'); if (t) contar(t);
        pintarQR(papel);
        var tit = papel.querySelector('#dfTitulo');
        if (tit) { tit.setAttribute('tabindex', '-1'); tit.focus({ preventScroll: true }); }
      })
      .catch(function () { papel.innerHTML = '<div class="df-cargando">No pudimos cargar la factura. Intenta de nuevo.</div>'; });
  }

  function abrirVarios(ids) {
    ids = (ids || []).filter(Boolean);
    if (!ids.length) return;
    if (raiz) { raiz.remove(); raiz = null; }
    previo = document.activeElement;
    raiz = document.createElement('div');
    raiz.className = 'df-fondo';
    document.body.appendChild(raiz);
    document.body.classList.add('df-abierta');
    montar(ids, 0);
    cargar(ids[0]);
    document.addEventListener('keydown', teclas);
    var b = raiz.querySelector('[data-a="cerrar"]'); if (b) b.focus();
  }

  window.DachiFactura = { abrir: function (id) { abrirVarios([id]); }, abrirVarios: abrirVarios, cerrar: cerrar };
})();
