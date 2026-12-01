/*! Nexus Corporate Management Portal — UI Script */
(function () {
  'use strict';
  document.querySelectorAll('[data-toggle-rail]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var rail = document.getElementById('nx-rail');
      if (rail) rail.classList.toggle('open');
    });
  });

  document.querySelectorAll('[data-fill-login]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var u = document.getElementById('nx-username');
      var p = document.getElementById('nx-password');
      if (u) u.value = btn.getAttribute('data-user') || '';
      if (p) p.value = btn.getAttribute('data-pass') || '';
    });
  });
})();
