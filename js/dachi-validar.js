/* DACHI · Validación de formularios.
 * - Restringe lo que se puede escribir (en campos numéricos no entra "e", "+", "-", etc.).
 * - Si algo falla: el campo se marca en rojo y debajo aparece un mensaje que dice exactamente qué falta.
 * Uso:  DachiValidar.campo(elemento, { tipo:'decimal', etiqueta:'el precio', min:0.01, max:9999.99 });
 *       DachiValidar.revisarTodo(formulario)  -> true/false (enfoca el primer error)
 */
(function (w, d) {
  'use strict';

  var mensajes = new WeakMap();   // campo -> <p> del mensaje
  var reglas = new WeakMap();     // campo -> regla
  var tocados = new WeakSet();

  var LETRAS = /^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' ]+$/;

  function visible(el) {
    return !!(el && !el.disabled && el.type !== 'hidden' && el.getClientRects().length > 0);
  }

  function ancla(el, regla) {
    if (regla && regla.ancla) { return typeof regla.ancla === 'function' ? regla.ancla(el) : regla.ancla; }
    var p = el.parentElement;
    if (p && (p.classList.contains('relative') || p.classList.contains('flex') || p.classList.contains('pd-buscar'))) { return p; }
    return el;
  }

  function quitar(el) {
    el.classList.remove('dv-invalid');
    el.removeAttribute('aria-invalid');
    var m = mensajes.get(el);
    if (m) {
      var id = m.id;
      var desc = (el.getAttribute('aria-describedby') || '').split(' ').filter(function (x) { return x && x !== id; }).join(' ');
      if (desc) { el.setAttribute('aria-describedby', desc); } else { el.removeAttribute('aria-describedby'); }
      m.remove();
      mensajes.delete(el);
    }
  }

  function mostrar(el, texto, regla) {
    var m = mensajes.get(el);
    if (!m) {
      m = d.createElement('p');
      m.className = 'dv-msg';
      m.id = 'dv-' + (el.id || 'c') + '-' + Math.random().toString(36).slice(2, 7);
      m.setAttribute('role', 'alert');
      ancla(el, regla).insertAdjacentElement('afterend', m);
      mensajes.set(el, m);
      var desc = el.getAttribute('aria-describedby');
      el.setAttribute('aria-describedby', desc ? desc + ' ' + m.id : m.id);
    }
    m.innerHTML = '<span class="material-symbols-outlined" aria-hidden="true">error</span><span></span>';
    m.lastChild.textContent = texto;
    el.classList.add('dv-invalid');
    el.setAttribute('aria-invalid', 'true');
  }

  function aNumero(txt) {
    return parseFloat(String(txt).replace(',', '.'));
  }

  function formato(n, dec) {
    return n.toLocaleString('en-US', { minimumFractionDigits: dec, maximumFractionDigits: dec });
  }

  /* Devuelve el texto del error, o '' si el campo está bien. */
  function evaluar(el, r) {
    var req = typeof r.requerido === 'function' ? r.requerido(el) : r.requerido !== false;
    var v = el.type === 'checkbox' ? (el.checked ? '1' : '') : String(el.value || '').trim();
    var et = r.etiqueta || 'este campo';

    if (v === '') {
      return req ? (r.vacio || 'Falta ' + et + '.') : '';
    }
    if (r.tipo === 'decimal' || r.tipo === 'entero') {
      var entero = r.tipo === 'entero';
      if (!(entero ? /^\d+$/ : /^\d+([.,]\d*)?$|^[.,]\d+$/).test(v)) {
        return entero ? 'En ' + et + ' solo puedes escribir números enteros, sin punto ni letras. Ejemplo: 25.'
                      : 'En ' + et + ' solo puedes escribir números. Ejemplo: 2.50.';
      }
      var n = aNumero(v);
      var dec = r.decimales == null ? 2 : r.decimales;
      if (!entero && /[.,]\d+$/.test(v) && v.split(/[.,]/)[1].length > dec) {
        return 'Usa máximo ' + dec + ' decimales en ' + et + '. Ejemplo: 2.50.';
      }
      if (isNaN(n)) { return 'Escribe un número válido en ' + et + '.'; }
      var pre = r.prefijo || '';
      var suf = r.sufijo || '';
      if (r.min != null) {
        var mal = r.minExclusivo ? n <= r.min : n < r.min;
        if (mal) {
          return r.minExclusivo && r.min === 0
            ? cap(et) + ' debe ser mayor que 0.'
            : cap(et) + ' debe ser al menos ' + pre + formato(r.min, entero ? 0 : (r.min % 1 ? dec : 0)) + suf + '.';
        }
      }
      if (r.max != null && n > r.max) {
        return cap(et) + ' no puede ser mayor que ' + pre + formato(r.max, entero ? 0 : (r.max % 1 ? dec : 0)) + suf + '.';
      }
    }
    if (r.tipo === 'telefono') {
      if (!/^\d+$/.test(v)) { return 'En ' + et + ' solo puedes escribir números, sin espacios ni guiones.'; }
      if (v.length < (r.minLen || 8)) { return cap(et) + ' está incompleto: faltan ' + ((r.minLen || 8) - v.length) + ' números (debe tener ' + (r.minLen || 8) + ').'; }
    }
    if (r.tipo === 'letras' && !LETRAS.test(v)) {
      return 'En ' + et + ' solo puedes usar letras (las tildes sí están bien).';
    }
    if (r.minLen && r.tipo !== 'telefono' && v.length < r.minLen) {
      return 'Faltan ' + (r.minLen - v.length) + ' caracteres en ' + et + ': escribe al menos ' + r.minLen + '.';
    }
    if (r.maxLen && v.length > r.maxLen) {
      return 'Sobran ' + (v.length - r.maxLen) + ' caracteres en ' + et + ': el máximo es ' + r.maxLen + '.';
    }
    if (r.palabras) {
      var p = v.split(/\s+/).filter(Boolean).length;
      if (p < r.palabras[0]) { return 'Faltan ' + (r.palabras[0] - p) + ' palabras en ' + et + ': llevas ' + p + ' y el mínimo es ' + r.palabras[0] + '.'; }
      if (p > r.palabras[1]) { return 'Sobran ' + (p - r.palabras[1]) + ' palabras en ' + et + ': tienes ' + p + ' y el máximo es ' + r.palabras[1] + '.'; }
    }
    if (typeof r.validar === 'function') { return r.validar(v, el) || ''; }
    return '';
  }

  function cap(t) { return t.charAt(0).toUpperCase() + t.slice(1); }

  function revisar(el) {
    var r = reglas.get(el);
    if (!r) { return true; }
    if (!visible(el) && el.type !== 'checkbox') { quitar(el); return true; }
    var err = evaluar(el, r);
    if (err) { mostrar(el, err, r); return false; }
    quitar(el);
    return true;
  }

  /* Evita escribir caracteres que el campo no admite. */
  function restringir(el, r) {
    var num = r.tipo === 'decimal' || r.tipo === 'entero';
    if (num || r.tipo === 'telefono') {
      if (el.type === 'number') { el.type = 'text'; }   // type=number deja pasar "e", "+", "-"
      el.setAttribute('inputmode', r.tipo === 'entero' || r.tipo === 'telefono' ? 'numeric' : 'decimal');
      el.setAttribute('autocomplete', el.getAttribute('autocomplete') || 'off');
      el.removeAttribute('min'); el.removeAttribute('max'); el.removeAttribute('step');
    }
    if (r.maxLen && r.tipo !== 'letras') { el.setAttribute('maxlength', r.maxLen); }
    if (r.tipo === 'letras' && r.maxLen) { el.setAttribute('maxlength', r.maxLen); }

    el.addEventListener('keydown', function (e) {
      if (e.ctrlKey || e.metaKey || e.altKey || e.key.length !== 1) { return; }
      var ok = true;
      if (r.tipo === 'entero' || r.tipo === 'telefono') { ok = /[0-9]/.test(e.key); }
      else if (r.tipo === 'decimal') { ok = /[0-9.,]/.test(e.key); }
      else if (r.tipo === 'letras') { ok = /[A-Za-zÁÉÍÓÚÜÑáéíóúüñ' ]/.test(e.key); }
      if (!ok) {
        e.preventDefault();
        if (el.type !== 'checkbox') { sacudir(el); aviso(el, r, e.key); }
      }
    });

    el.addEventListener('input', function () {
      var antes = el.value, v = antes;
      if (r.tipo === 'entero' || r.tipo === 'telefono') { v = v.replace(/\D/g, ''); }
      else if (r.tipo === 'decimal') {
        v = v.replace(/,/g, '.').replace(/[^\d.]/g, '');
        var i = v.indexOf('.');
        if (i !== -1) { v = v.slice(0, i + 1) + v.slice(i + 1).replace(/\./g, ''); }
      } else if (r.tipo === 'letras') { v = v.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ' ]/g, ''); }
      if (v !== antes) { el.value = v; }
      if (tocados.has(el) || el.classList.contains('dv-invalid')) { revisar(el); }
    });
  }

  function aviso(el, r, tecla) {
    var et = r.etiqueta || 'este campo';
    var txt;
    if (r.tipo === 'entero' || r.tipo === 'telefono') { txt = 'En ' + et + ' solo puedes escribir números (la "' + tecla + '" no se permite).'; }
    else if (r.tipo === 'decimal') { txt = 'En ' + et + ' solo puedes escribir números (la "' + tecla + '" no se permite).'; }
    else { txt = 'En ' + et + ' solo puedes usar letras (la "' + tecla + '" no se permite).'; }
    mostrar(el, txt, r);
    clearTimeout(el._dvT);
    el._dvT = setTimeout(function () { if (!tocados.has(el)) { revisar(el); } else { revisar(el); } }, 2200);
  }

  function sacudir(el) {
    el.classList.remove('dv-shake'); void el.offsetWidth; el.classList.add('dv-shake');
  }

  function campo(el, r) {
    if (typeof el === 'string') { el = d.getElementById(el); }
    if (!el) { return; }
    r = r || {};
    reglas.set(el, r);
    if (el.form) { el.form.noValidate = true; }   // los mensajes los damos nosotros, en español y bajo el campo
    if (el.type !== 'checkbox' && el.tagName !== 'SELECT') { restringir(el, r); }
    el.addEventListener('blur', function () { tocados.add(el); revisar(el); });
    el.addEventListener('change', function () { tocados.add(el); revisar(el); });
    if (el.tagName === 'TEXTAREA' || r.tipo === 'letras' || r.palabras) {
      el.addEventListener('input', function () { if (tocados.has(el) || el.classList.contains('dv-invalid')) { revisar(el); } });
    }
  }

  function revisarTodo(raiz) {
    raiz = raiz || d;
    var primero = null, ok = true;
    var lista = [];
    (raiz.querySelectorAll ? raiz.querySelectorAll('input,select,textarea') : []).forEach(function (el) { if (reglas.has(el)) { lista.push(el); } });
    lista.forEach(function (el) {
      tocados.add(el);
      if (!revisar(el)) { ok = false; if (!primero) { primero = el; } }
    });
    if (primero) {
      primero.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
      try { primero.focus({ preventScroll: true }); } catch (e) { primero.focus(); }
    }
    return ok;
  }

  /* Bloquea el envío si algo falla (para formularios que no tienen su propio onsubmit). */
  function formulario(form, extra) {
    if (typeof form === 'string') { form = d.getElementById(form); }
    if (!form) { return; }
    form.noValidate = true;
    form.addEventListener('submit', function (e) {
      var ok = revisarTodo(form);
      if (typeof extra === 'function' && extra() === false) { ok = false; }
      if (!ok) { e.preventDefault(); e.stopImmediatePropagation(); }
    }, true);
  }

  function limpiar(raiz) {
    (raiz || d).querySelectorAll('.dv-invalid').forEach(function (el) { quitar(el); tocados.delete(el); });
  }

  w.DachiValidar = { campo: campo, revisar: revisar, revisarTodo: revisarTodo, formulario: formulario, error: function (el, t, r) { mostrar(el, t, r); }, ok: quitar, limpiar: limpiar };
})(window, document);
