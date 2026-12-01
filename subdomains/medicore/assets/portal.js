/*! MediCore Health Systems — Portal & Clinical Workspace UI */
(function () {
  'use strict';

  var cfg = document.currentScript ? document.currentScript.dataset : {};
  var BASE = cfg.base || '';

  // Application routes shared across patient, clinician, and administrative modules.
  var ROUTES = {
    patient: {
      overview:      '/portal',
      appointments:  '/portal/appointments',
      reports:       '/portal/reports',
      report:        '/portal/reports/view?id=:id',
      reportPdf:     '/portal/reports/print?id=:id',
      bookTest:      '/portal/book-test',
      history:       '/portal/history',
      prescriptions: '/portal/prescriptions',
      documents:     '/portal/documents',
      document:      '/portal/documents/view?id=:id',
      profile:       '/portal/profile',
      settings:      '/portal/settings'
    },
    clinician: {
      home:          '/portal/clinician',
      directory:     '/portal/clinician/patients',
      search:        '/portal/clinician/patients?q=:q',
      chart:         '/portal/clinician/patients/view?id=:id',
      consultations: '/portal/clinician/consultations',
      diagnoses:     '/portal/clinician/diagnoses',
      appointments:  '/portal/clinician/appointments',
      labs:          '/portal/clinician/labs',
      prescriptions: '/portal/clinician/prescriptions',
      notes:         '/portal/clinician/notes'
    },
    api: {
      clinicianPatients: '/api/clinician/patients',
      clinicianPatient:  '/api/clinician/patient?id=:id'
    }
  };

  function route(group, name, params) {
    var p = ROUTES[group] && ROUTES[group][name];
    if (!p) return null;
    Object.keys(params || {}).forEach(function (k) {
      p = p.replace(':' + k, encodeURIComponent(params[k]));
    });
    return BASE + p;
  }
  window.MediCore = { route: route };

  // Public mobile navigation drawer toggle
  document.querySelectorAll('[data-toggle-nav]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = document.getElementById(btn.getAttribute('data-toggle-nav'));
      if (target) target.classList.toggle('open');
    });
  });

  // Portal / EHR mobile sidebar toggle
  document.querySelectorAll('[data-toggle-sidebar]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var rail = document.getElementById('mc-app-rail');
      if (rail) rail.classList.toggle('open');
    });
  });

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

  // Client-side tab panels
  document.querySelectorAll('[data-tab-btn]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var group = btn.getAttribute('data-tab-group');
      var target = btn.getAttribute('data-tab-btn');
      document.querySelectorAll('[data-tab-btn][data-tab-group="' + group + '"]').forEach(function (b) {
        b.classList.toggle('on', b === btn);
      });
      document.querySelectorAll('[data-tab-panel][data-tab-group="' + group + '"]').forEach(function (panel) {
        panel.style.display = panel.getAttribute('data-tab-panel') === target ? '' : 'none';
      });
    });
  });

  // Keyboard shortcut: "/" focuses primary search input
  document.addEventListener('keydown', function (e) {
    if (e.key !== '/' || /input|textarea|select/i.test(e.target.tagName)) return;
    var s = document.querySelector('input[name="q"], input[data-filter-input]');
    if (s) {
      e.preventDefault();
      s.focus();
    }
  });

  // Idle session notice
  var IDLE_MS = 28 * 60 * 1000;
  var timer;
  function warn() {
    if (document.getElementById('mc-idle')) return;
    var d = document.createElement('div');
    d.id = 'mc-idle';
    d.className = 'flash flash-info';
    d.style.cssText = 'position:fixed;right:20px;bottom:20px;z-index:60;max-width:340px;box-shadow:0 4px 16px rgba(15,23,42,.12)';
    d.textContent = 'Session inactivity notice: move the pointer or press a key to remain signed in.';
    document.body.appendChild(d);
  }
  function reset() {
    clearTimeout(timer);
    var d = document.getElementById('mc-idle');
    if (d) d.remove();
    timer = setTimeout(warn, IDLE_MS);
  }
  ['mousemove', 'keydown', 'click', 'scroll'].forEach(function (ev) {
    document.addEventListener(ev, reset, { passive: true });
  });
  reset();
})();
