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

  // --- Evitar doble envío de formularios ---
  document.addEventListener('submit', function (e) {
    var b = e.target.querySelector('button:not([type="button"])');
    if (b) setTimeout(function () { b.disabled = true; }, 0);
  });
})();
