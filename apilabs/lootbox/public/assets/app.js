(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('lb_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/play">Play</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127381;</i> LootBox</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('lb_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to open boxes.' : 'Join LootBox.') + '</p>' +
      (isLogin ? '' : '<label>Username<input id="f-name" placeholder="GrindKing99"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('lb_token', token); go('/play');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Open loot boxes.<br>Win big.</h1>' +
      '<p>One free box every day. Spend coins for more. Can you hit legendary?</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Start playing</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Daily Free Box</h3><p>One free loot box every 24 hours. Never miss a day.</p></div>' +
      '<div class="card"><h3>Paid Boxes</h3><p>Spend 100 coins to open an extra box any time you want.</p></div>' +
      '<div class="card"><h3>6 Rarity Tiers</h3><p>From common coins to the ultra-rare Legendary 2000 coin prize.</p></div>' +
      '</div></div>';
  }

  function renderPlay() {
    if (!token) return go('/login');
    nav('/play');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="lootbox-stage">' +
      '<div class="coins-pill" id="coin-bal">... coins</div>' +
      '<div class="box-icon" id="free-box" title="Click to open your free box">&#128230;</div>' +
      '<p class="muted" id="free-box-status">Loading...</p>' +
      '<div class="row" style="margin-top:16px;justify-content:center">' +
      '<button class="btn" id="btn-free">Open Free Box</button>' +
      '<button class="btn ghost" id="btn-paid">Open Paid Box (100 coins)</button>' +
      '</div>' +
      '<div id="prize-wrap" style="width:100%;max-width:400px"></div>' +
      '<div class="err" id="box-err"></div>' +
      '</div>' +
      '<h3 style="margin:0 0 10px">Recent Loot</h3>' +
      '<div id="history-list"><p class="muted">Loading...</p></div>' +
      '</div>';

    function loadMe() {
      req('GET', '/api/v1/me').then(function (d) {
        var u = d.user || {};
        el('coin-bal').textContent = (u.coin_balance || 0) + ' coins';
        if (u.last_free_box_at) {
          var last = new Date(u.last_free_box_at);
          var today = new Date().toISOString().slice(0, 10);
          var lastDay = last.toISOString().slice(0, 10);
          el('free-box-status').textContent = lastDay === today ? 'Free box opened today. Come back tomorrow!' : 'Free box available!';
        } else {
          el('free-box-status').textContent = 'Free box available!';
        }
      });
    }

    function loadHistory() {
      req('GET', '/api/v1/loot/history').then(function (d) {
        var list = d.history || [];
        if (!list.length) { el('history-list').innerHTML = '<p class="muted">No boxes opened yet.</p>'; return; }
        el('history-list').innerHTML = list.map(function (r) {
          return '<div class="history-row"><div><div class="name rarity-' + h(r.rarity) + '">' + h(r.prize_name) + '</div><div class="meta">' + h(r.box_type) + ' box · ' + (r.opened_at ? new Date(r.opened_at).toLocaleString() : '') + '</div></div><div class="rarity-' + h(r.rarity) + '" style="font-weight:800">+' + r.coins_won + '</div></div>';
        }).join('');
      });
    }

    function openBox(endpoint) {
      el('box-err').textContent = '';
      req('POST', endpoint).then(function (d) {
        if (d.error) { el('box-err').textContent = d.error.message; return; }
        var p = d.prize;
        el('prize-wrap').innerHTML = '<div class="prize-reveal"><div class="prize-name rarity-' + h(p.rarity) + '">' + h(p.name) + '</div><div class="prize-coins rarity-' + h(p.rarity) + '">+' + p.coins + ' coins</div><div class="muted" style="margin-top:6px;font-size:13px">New balance: ' + d.new_balance + '</div></div>';
        el('coin-bal').textContent = d.new_balance + ' coins';
        loadHistory();
        loadMe();
      });
    }

    el('btn-free').onclick = function () { openBox('/api/v1/lootbox/open'); };
    el('btn-paid').onclick = function () { openBox('/api/v1/lootbox/buy'); };
    el('free-box').onclick = function () { openBox('/api/v1/lootbox/open'); };

    loadMe();
    loadHistory();
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Username<input value="' + h(u.name || '') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email || '') + '" readonly></label>' +
        '<label>Coin Balance<input value="' + (u.coin_balance || 0) + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/play': renderPlay,
    '/settings': renderSettings,
  };

  function go(path) { history.pushState({}, '', path); render(); }
  function render() { (routes[location.pathname] || renderHome)(); }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) { e.preventDefault(); go(href); }
  });

  window.addEventListener('popstate', render);
  render();
})();
