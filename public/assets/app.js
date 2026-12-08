/* JS mínimo, sin dependencias (compatible con CSP script-src 'self'). */
(function () {
  'use strict';

  // --- Service worker (PWA) ---
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
    });
  }

  // --- Instalar app: Android/Chrome (beforeinstallprompt) e instrucciones en iOS ---
  var deferred = null;
  var card = document.querySelector('[data-install-card]');
  var btn = document.querySelector('[data-install-button]');
  var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;

  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferred = e;
    if (card && btn && !standalone) {
      card.classList.remove('hidden');
      btn.classList.remove('hidden');
    }
  });
  if (btn) {
    btn.addEventListener('click', function () {
      if (!deferred) return;
      deferred.prompt();
      deferred.userChoice.finally(function () {
        deferred = null;
        card.classList.add('hidden');
      });
    });
  }
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  if (card && isIos && !standalone) {
    card.classList.remove('hidden');
    var ios = document.querySelector('[data-install-ios]');
    if (ios) ios.classList.remove('hidden');
  }

  // --- Copiar enlaces de captación ---
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-copy]');
    if (!el) return;
    var original = el.textContent;
    navigator.clipboard.writeText(el.getAttribute('data-copy')).then(function () {
      el.textContent = el.getAttribute('data-copied-label') || 'OK';
      setTimeout(function () { el.textContent = original; }, 1600);
    });
  });
  document.querySelectorAll('[data-select-on-focus]').forEach(function (el) {
    el.addEventListener('focus', function () { el.select(); });
  });

  // --- Fotos: comprimir en el móvil antes de subir (máx. 2000 px, JPEG 0,85) y enviar al elegir ---
  var MAX_SIDE = 2000;
  function compress(file) {
    return new Promise(function (resolve) {
      if (!/^image\/(jpeg|png|webp)$/.test(file.type) || !window.createImageBitmap || typeof DataTransfer === "undefined") return resolve(file);
      createImageBitmap(file, { imageOrientation: "from-image" }).then(function (bmp) {
        var scale = Math.min(1, MAX_SIDE / Math.max(bmp.width, bmp.height));
        if (scale === 1 && file.size < 1500000) return resolve(file);
        var c = document.createElement("canvas");
        c.width = Math.round(bmp.width * scale);
        c.height = Math.round(bmp.height * scale);
        c.getContext("2d").drawImage(bmp, 0, 0, c.width, c.height);
        c.toBlob(function (blob) {
          if (!blob || blob.size >= file.size) return resolve(file);
          resolve(new File([blob], file.name.replace(/\.\w+$/, "") + ".jpg", { type: "image/jpeg" }));
        }, "image/jpeg", 0.85);
      }).catch(function () { resolve(file); });
    });
  }
  document.querySelectorAll("input[type=file][data-compress]").forEach(function (input) {
    input.addEventListener("change", function () {
      var files = Array.prototype.slice.call(input.files || []);
      if (!files.length) return;
      var form = input.form;
      var auto = input.hasAttribute("data-autosubmit");
      var status = form && form.querySelector("[data-upload-status]");
      if (auto) {
        if (status) status.classList.remove("hidden");
        // solo se envía el input elegido
        form.querySelectorAll("input[type=file]").forEach(function (o) { if (o !== input) o.disabled = true; });
      }
      Promise.all(files.map(compress)).then(function (out) {
        if (out.some(function (f, i) { return f !== files[i]; })) {
          var dt = new DataTransfer();
          out.forEach(function (f) { dt.items.add(f); });
          input.files = dt.files;
        }
        if (auto) form.submit();
      });
    });
  });
  // Al volver atrás (bfcache) reactivar los inputs desactivados
  window.addEventListener("pageshow", function () {
    document.querySelectorAll("input[type=file][disabled]").forEach(function (o) { o.disabled = false; });
    document.querySelectorAll("[data-upload-status]").forEach(function (s) { s.classList.add("hidden"); });
  });

  // --- Filtro de listas (buscador del triaje) ---
  document.querySelectorAll("[data-filter-list]").forEach(function (input) {
    var list = document.querySelector(input.getAttribute("data-filter-list"));
    if (!list) return;
    input.addEventListener("input", function () {
      var q = input.value.trim().toLowerCase();
      list.querySelectorAll("[data-filter-text]").forEach(function (li) {
        li.hidden = q !== "" && li.getAttribute("data-filter-text").indexOf(q) === -1;
      });
    });
  });

  // --- Confirmaciones (borrar) sin JS en línea ---
  document.addEventListener("submit", function (e) {
    var msg = e.target.getAttribute("data-confirm");
    if (msg && !window.confirm(msg)) e.preventDefault();
  }, true);

  // --- Mantenimiento: al elegir una tarea habitual, rellenar título y periodicidad ---
  document.querySelectorAll('[data-maint-preset]').forEach(function (sel) {
    var form = sel.form;
    var lastTitle = '';
    sel.addEventListener('change', function () {
      var opt = sel.options[sel.selectedIndex];
      var title = form.querySelector('[name="title"]');
      var rec = form.querySelector('[name="recurrence_months"]');
      if (!opt.value) return;
      if (title && (title.value === '' || title.value === lastTitle)) title.value = opt.getAttribute('data-title');
      if (rec) rec.value = opt.getAttribute('data-months');
      lastTitle = opt.getAttribute('data-title');
    });
  });

  // --- Imprimir (tarjetas de bonos) ---
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  // --- Evitar doble envío de formularios ---
  document.addEventListener('submit', function (e) {
    if (e.defaultPrevented) return;
    var b = e.target.querySelector('button:not([type="button"])');
    if (b) setTimeout(function () { b.disabled = true; }, 0);
  });
})();
