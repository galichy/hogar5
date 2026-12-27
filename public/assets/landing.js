/* Casa de la portada: mover el tiempo y ver el ticket de cada cosa. */
(function () {
  'use strict';
  var root = document.querySelector('[data-house]');
  if (!root) return;
  var cfg = JSON.parse(root.querySelector('[data-items]').textContent);
  var range = root.querySelector('[data-time]');
  var ticket = root.querySelector('[data-ticket]');
  var lang = root.dataset.lang || 'es';
  var now = new Date();
  var selected = 'washer';
  var month = function (add, day) { return new Date(now.getFullYear(), now.getMonth() + add, day || 1); };
  var short = new Intl.DateTimeFormat(lang, { day: '2-digit', month: '2-digit', year: 'numeric' });
  var long = new Intl.DateTimeFormat(lang, { month: 'long', year: 'numeric' });
  var set = function (k, v) { ticket.querySelector('[data-t="' + k + '"]').textContent = v; };

  function draw(print) {
    var t = +range.value;
    var n = 0;
    cfg.items.forEach(function (it) {
      var on = it.left > t;
      var g = root.querySelector('[data-item="' + it.id + '"]');
      n += on ? 1 : 0;
      g.classList.toggle('on', on);
      g.classList.toggle('sel', it.id === selected);
      if (it.id !== selected) return;
      set('name', it.name);
      set('price', it.price);
      set('bought', short.format(month(it.left - 36, it.day)));
      set('until', short.format(month(it.left, it.day)));
      set('state', on ? cfg.until : cfg.ended);
      set('call', on ? cfg.service : cfg.insurer);
      ticket.classList.toggle('off', !on);
    });
    root.querySelector('[data-count]').textContent = n;
    var label = t ? long.format(month(t)) : cfg.today;
    root.querySelector('[data-date]').textContent = label;
    range.setAttribute('aria-valuetext', label);
    if (print) {
      ticket.classList.remove('go');
      void ticket.offsetWidth;
      ticket.classList.add('go');
    }
  }

  range.addEventListener('input', function () { draw(false); });
  root.querySelectorAll('[data-item]').forEach(function (g) {
    var pick = function () { selected = g.dataset.item; draw(true); };
    g.addEventListener('click', pick);
    g.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); }
    });
  });
  draw(true);
})();
