/*! FinPay Digital Banking — Client UI Helpers */
(function () {
  'use strict';

  var cfg = document.currentScript ? document.currentScript.dataset : {};
  var BASE = cfg.base || '';

  // Mobile navigation toggle
  document.querySelectorAll('[data-toggle-nav]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('data-toggle-nav'));
      if (target) target.classList.toggle('open');
    });
  });

  // Hide / reveal account balances
  var HIDE_KEY = 'fp_hide_balances';
  function applyBalanceMask(hidden) {
    document.querySelectorAll('[data-balance]').forEach(function (el) {
      if (!el.dataset.originalBalance) {
        el.dataset.originalBalance = el.textContent;
      }
      el.textContent = hidden ? '••••••' : el.dataset.originalBalance;
    });
    var lbl = document.getElementById('fp-hide-label');
    if (lbl) lbl.textContent = hidden ? 'Show balance' : 'Hide balance';
  }

  var hideBtn = document.getElementById('fp-toggle-balance');
  if (hideBtn) {
    var hidden = localStorage.getItem(HIDE_KEY) === '1';
    applyBalanceMask(hidden);
    hideBtn.addEventListener('click', function () {
      hidden = !hidden;
      localStorage.setItem(HIDE_KEY, hidden ? '1' : '0');
      applyBalanceMask(hidden);
    });
  }

  // Client-side table/list search filter
  document.querySelectorAll('[data-filter-input]').forEach(function (input) {
    var sel = input.getAttribute('data-filter-input');
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase();
      document.querySelectorAll(sel).forEach(function (row) {
        var text = (row.getAttribute('data-filter-text') || row.textContent || '').toLowerCase();
        row.style.display = text.indexOf(q) !== -1 ? '' : 'none';
      });
    });
  });

  // Quick copy buttons (IBAN / account number / reference)
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var val = btn.getAttribute('data-copy');
      if (!val || !navigator.clipboard) return;
      navigator.clipboard.writeText(val).then(function () {
        var orig = btn.textContent;
        btn.textContent = 'Copied';
        setTimeout(function () { btn.textContent = orig; }, 1400);
      });
    });
  });

  // Idle session notice
  var IDLE_MS = 28 * 60 * 1000;
  var timer;
  function warn() {
    if (document.getElementById('fp-idle')) return;
    var d = document.createElement('div');
    d.id = 'fp-idle';
    d.className = 'flash flash-info';
    d.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:60;max-width:340px;box-shadow:0 6px 20px rgba(15,23,42,.12)';
    d.textContent = 'Session notice: move your pointer or press a key to remain signed in.';
    document.body.appendChild(d);
  }
  function reset() {
    clearTimeout(timer);
    var d = document.getElementById('fp-idle');
    if (d) d.remove();
    timer = setTimeout(warn, IDLE_MS);
  }
  ['mousemove', 'keydown', 'click', 'scroll'].forEach(function (ev) {
    document.addEventListener(ev, reset, { passive: true });
  });
  reset();

  window.FinPay = { base: BASE };
})();
