/*! WorkSphere Enterprise SaaS — Client UI */
(function () {
  'use strict';

  var cfg = document.currentScript ? document.currentScript.dataset : {};
  var BASE = cfg.base || '';

  // Mobile navigation drawer
  document.querySelectorAll('[data-toggle-nav]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('data-toggle-nav'));
      if (target) target.classList.toggle('open');
    });
  });

  // Mobile workspace rail
  document.querySelectorAll('[data-toggle-sidebar]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var rail = document.getElementById('ws-app-rail');
      if (rail) rail.classList.toggle('open');
    });
  });

  // Client-side table/list filtering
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

  // Keyboard "/" focuses primary search box
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || /input|textarea|select/i.test(e.target.tagName)) return;
    var s = document.querySelector('input[name="q"], input[data-filter-input]');
    if (s) {
      e.preventDefault();
      s.focus();
    }
  });

  window.WorkSphere = { base: BASE };
})();
