/*! MediCore Clinical Console — UI Script */
(function () {
  'use strict';
  document.querySelectorAll('[data-toggle-rail]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var rail = document.getElementById('mc-rail');
      if (rail) rail.classList.toggle('open');
    });
  });
})();
