/* Quizly web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'quizly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function day(d) { return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' }); }
  function stamp(d) { return new Date(d).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/dashboard' : '/') + '"><i>Q</i> Quizly</a><nav class="nav">';
    h += me
      ? '<a href="/dashboard">My exams</a><a href="/certificate">Certificates</a><span class="muted">' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get certified</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Quizly'; header(); $main.innerHTML = html; }
  function fatal(err) { $main.innerHTML = '<div class="wrap center"><h2>' + esc(err.message) + '</h2><p><a href="/dashboard">Back to my exams</a></p></div>'; }

  function home() {
    if (me) return go('/dashboard');
    page('Online certification exams',
      '<section class="hero"><h1>Certifications that<br>employers trust.</h1>' +
      '<p>Quizly runs proctored online exams for cloud and security vendors. Pass, and your certificate is issued instantly.</p>' +
      '<a class="btn" href="/signup">Get certified</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Randomised papers</h3><p>Every attempt draws a fresh set of questions.</p></div>' +
      '<div class="card"><h3>Timed and graded online</h3><p>Answers are graded on our servers the moment you submit.</p></div>' +
      '<div class="card"><h3>Verifiable certificates</h3><p>Each certificate has a unique number.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/dashboard');
    page(signup ? 'Create your candidate account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Create your candidate account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Your name will appear on your certificate.' : 'Sign in to continue your exams.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:6px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already registered? <a href="/login">Sign in</a>' : 'New candidate? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.full_name = f.get('full_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/dashboard'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function statusPill(a) {
    if (a.status === 'graded') return '<span class="pill ' + (a.passed ? 'pass' : 'fail') + '">' + (a.passed ? 'Passed' : 'Not passed') + '</span>';
    if (a.status === 'expired') return '<span class="pill exp">Expired</span>';
    return '<span class="pill">In progress</span>';
  }

  function dashboard() {
    if (!me) return go('/login');
    page('My exams', '<div class="wrap"><div id="ex"></div><div class="card"><b>Your attempts</b><table><thead><tr><th>Attempt</th><th>Started</th><th>Score</th><th>Status</th><th></th></tr></thead><tbody id="hist"></tbody></table></div></div>');
    api('/api/v1/exams').then(function (d) {
      var x = d.exams[0];
      document.getElementById('ex').innerHTML = '<div class="card exam"><div class="code">' + esc(x.code) + '</div><h2>' + esc(x.title) + '</h2><p class="muted">' + esc(x.description) + '</p>' +
        '<div class="facts"><div><b>' + x.question_count + '</b>questions</div><div><b>' + x.duration_minutes + ' min</b>time limit</div><div><b>' + x.passing_score + '%</b>to pass</div></div>' +
        (x.certified ? '<a class="btn" href="/certificate">View your certificate</a>' : '<button class="btn" id="start">Start exam</button>') + '<div class="err" id="serr"></div></div>';
      var s = document.getElementById('start');
      if (s) s.addEventListener('click', function () {
        s.disabled = true;
        api('/api/v1/exams/' + x.slug + '/attempts', { method: 'POST' })
          .then(function (r) { go('/exam?id=' + r.attempt.id); })
          .catch(function (err) { s.disabled = false; document.getElementById('serr').textContent = err.message; });
      });
    }).catch(fatal);
    api('/api/v1/attempts').then(function (d) {
      document.getElementById('hist').innerHTML = d.attempts.map(function (a) {
        return '<tr><td>#' + a.id + '</td><td>' + stamp(a.started_at) + '</td><td>' + (a.score == null ? '-' : a.score + '%') + '</td><td>' + statusPill(a) + '</td>' +
          '<td>' + (a.status === 'in_progress' ? '<a href="/exam?id=' + a.id + '">Resume</a>' : '') + '</td></tr>';
      }).join('') || '<tr><td colspan="5" class="muted">No attempts yet.</td></tr>';
    });
  }

  function exam() {
    if (!me) return go('/login');
    var id = Number(new URLSearchParams(location.search).get('id')) || 0;
    page('Exam', '<div class="wrap" id="ew"><p class="muted">Loading your paper...</p></div>');
    api('/api/v1/attempts/' + id).then(function (d) {
      var a = d.attempt;
      if (a.status !== 'in_progress') return fatal(new Error(a.status === 'graded' ? 'This attempt has already been graded.' : 'Time is up for this attempt.'));
      var html = '<div class="bar"><div><b>' + esc(a.exam.code) + '</b> <span class="muted">' + esc(a.exam.title) + '</span></div><div class="timer" id="timer">--:--</div></div><form id="qf">';
      a.questions.forEach(function (q) {
        html += '<div class="card q"><h4><span>' + q.number + '.</span>' + esc(q.text) + '</h4>' + q.options.map(function (o) {
          return '<label class="opt"><input type="radio" name="q' + q.id + '" value="' + o.id + '" data-q="' + q.id + '"> ' + esc(o.text) + '</label>';
        }).join('') + '</div>';
      });
      html += '<div class="err" id="qerr"></div><button class="btn">Submit answers</button></form>';
      document.getElementById('ew').innerHTML = html;
      [].forEach.call(document.querySelectorAll('.opt input'), function (r) {
        r.addEventListener('change', function () {
          [].forEach.call(document.querySelectorAll('input[name="' + r.name + '"]'), function (x) { x.parentNode.classList.toggle('on', x.checked); });
        });
      });
      var end = new Date(a.expires_at).getTime();
      var t = setInterval(function () {
        var left = Math.max(0, Math.round((end - Date.now()) / 1000));
        document.getElementById('timer').textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
        if (!left) clearInterval(t);
      }, 500);
      document.getElementById('qf').addEventListener('submit', function (e) {
        e.preventDefault();
        var answers = {};
        [].forEach.call(document.querySelectorAll('.opt input:checked'), function (r) { answers[r.dataset.q] = Number(r.value); });
        if (Object.keys(answers).length < a.questions.length && !confirm('Some questions are unanswered. Submit anyway?')) return;
        api('/api/v1/attempts/' + a.id + '/submit', { method: 'POST', body: { answers: answers } }).then(function (r) {
          clearInterval(t);
          var x = r.result;
          document.getElementById('ew').innerHTML = '<div class="card result"><p class="muted">' + esc(a.exam.code) + ' · Attempt #' + a.id + '</p><div class="big">' + x.score + '%</div>' +
            '<p>' + x.correct + ' of ' + x.total + ' correct. Pass mark ' + x.passing_score + '%.</p>' +
            (x.passed ? '<p><span class="pill pass">Passed</span></p><a class="btn" href="/certificate">View your certificate</a>'
              : '<p><span class="pill fail">Not passed</span></p><a class="btn" href="/dashboard">Back to my exams</a>') + '</div>';
          window.scrollTo(0, 0);
        }).catch(function (err) { document.getElementById('qerr').textContent = err.message; });
      });
    }).catch(fatal);
  }

  function certificate() {
    if (!me) return go('/login');
    page('Certificates', '<div class="wrap" id="cw"><p class="muted">Loading...</p></div>');
    api('/api/v1/certificates').then(function (d) {
      if (!d.certificates.length) {
        document.getElementById('cw').innerHTML = '<div class="card center" style="padding:50px"><h2>No certificates yet</h2><p class="muted">Pass an exam and your certificate appears here.</p><a class="btn" href="/dashboard">Go to my exams</a></div>';
        return;
      }
      document.getElementById('cw').innerHTML = d.certificates.map(function (c) {
        return '<div class="cert"><div class="muted">Quizly certifies that</div><div class="name">' + esc(c.holder) + '</div>' +
          '<div class="muted">has passed the</div><h1>' + esc(c.exam) + '</h1><p>with a score of <b>' + c.score + '%</b> on ' + day(c.issued_at) + '</p>' +
          '<p class="muted">Certificate number <b>' + esc(c.number) + '</b></p></div>';
      }).join('');
    }).catch(fatal);
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/dashboard') return dashboard();
    if (p === '/exam') return exam();
    if (p === '/certificate') return certificate();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Quizly</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
