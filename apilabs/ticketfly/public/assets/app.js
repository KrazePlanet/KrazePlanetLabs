(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('tf_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }
  function fmtDate(d) { return d ? new Date(d).toLocaleDateString('en-GB', { weekday:'short', day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit' }) : ''; }

  function nav(active) {
    var right = token
      ? '<a href="/events">Events</a><a href="/reservations">My Tickets</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127915;</i> TicketFly</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('tf_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Access your tickets.' : 'Join TicketFly.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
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
        token = d.token; localStorage.setItem('tf_token', token); go('/events');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Tickets for every event.<br>Reserve instantly.</h1>' +
      '<p>Browse upcoming gigs, conferences and club nights. Hold your seat in seconds.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get tickets</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Instant Reservation</h3><p>Seats held for 15 minutes while you decide. No payment upfront.</p></div>' +
      '<div class="card"><h3>Live Availability</h3><p>See exactly how many seats are left in real time.</p></div>' +
      '<div class="card"><h3>Any Event</h3><p>Music, tech conferences, club nights — all in one place.</p></div>' +
      '</div></div>';
  }

  function renderEvents() {
    if (!token) return go('/login');
    nav('/events');
    el('main').innerHTML = '<div class="wrap"><h2>Upcoming Events</h2><div id="events-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/events').then(function (d) {
      var events = d.events || [];
      if (!events.length) { el('events-list').innerHTML = '<p class="muted">No events found.</p>'; return; }
      el('events-list').innerHTML = events.map(function (ev) {
        return '<div class="event-card" data-eid="' + ev.id + '">' +
          '<h3>' + h(ev.name) + '</h3>' +
          '<div class="venue">&#128205; ' + h(ev.venue) + ', ' + h(ev.city || '') + ' · ' + fmtDate(ev.event_date) + '</div>' +
          '<p style="margin:0 0 12px;color:var(--muted);font-size:13px">' + h(ev.description || '') + '</p>' +
          '<div class="row" style="justify-content:space-between;align-items:center">' +
          '<span><span class="price-tag">£' + parseFloat(ev.price_gbp).toFixed(2) + '</span><span class="avail">' + ev.tickets_available + ' of ' + ev.total_tickets + ' available</span></span>' +
          '<button class="btn sm" data-eid="' + ev.id + '">View tickets</button>' +
          '</div>' +
          '<div id="tickets-' + ev.id + '" style="display:none;margin-top:14px"></div>' +
          '<div class="err" id="err-' + ev.id + '"></div>' +
          '</div>';
      }).join('');
      document.querySelectorAll('button[data-eid]').forEach(function (btn) {
        btn.onclick = function () {
          var eid = btn.getAttribute('data-eid');
          var wrap = el('tickets-' + eid);
          if (wrap.style.display !== 'none') { wrap.style.display = 'none'; return; }
          wrap.style.display = 'block';
          wrap.innerHTML = '<p class="muted" style="font-size:13px">Loading tickets...</p>';
          req('GET', '/api/v1/events/' + eid + '/tickets').then(function (d) {
            var tickets = d.tickets || [];
            if (!tickets.length) { wrap.innerHTML = '<p class="muted" style="font-size:13px">No tickets available.</p>'; return; }
            wrap.innerHTML = '<div class="ticket-list">' + tickets.map(function (t) {
              return '<button class="ticket-btn" data-tid="' + t.id + '" data-eid="' + eid + '">' + h(t.seat_ref) + '</button>';
            }).join('') + '</div>';
            wrap.querySelectorAll('.ticket-btn').forEach(function (tb) {
              tb.onclick = function () {
                var tid = tb.getAttribute('data-tid');
                tb.disabled = true; tb.textContent = '…';
                req('POST', '/api/v1/tickets/' + tid + '/reserve').then(function (d) {
                  if (d.error) { el('err-' + eid).textContent = d.error.message; tb.disabled = false; tb.textContent = tb.getAttribute('data-eid'); return; }
                  tb.textContent = '✓ Held';
                  el('err-' + eid).innerHTML = '<span style="color:#16a34a;font-size:13px">Ticket ' + h(d.ticket.seat_ref) + ' reserved until ' + new Date(d.expires_at).toLocaleTimeString() + '</span>';
                });
              };
            });
          });
        };
      });
    });
  }

  function renderReservations() {
    if (!token) return go('/login');
    nav('/reservations');
    el('main').innerHTML = '<div class="wrap"><h2>My Reservations</h2><div id="res-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/reservations').then(function (d) {
      var list = d.reservations || [];
      if (!list.length) { el('res-list').innerHTML = '<p class="muted">No reservations yet.</p>'; return; }
      el('res-list').innerHTML = list.map(function (r) {
        return '<div class="res-row"><div><div class="seat">' + h(r.seat_ref) + '</div><div class="meta">' + h(r.event_name || '') + ' · ' + (r.status || '') + ' · expires ' + (r.expires_at ? new Date(r.expires_at).toLocaleTimeString() : '') + '</div></div>' +
          '<div style="display:flex;align-items:center;gap:10px"><span style="font-weight:700">£' + parseFloat(r.price_gbp || 0).toFixed(2) + '</span>' +
          '<button class="btn sm ghost" data-rid="' + r.id + '">Cancel</button></div></div>';
      }).join('');
      document.querySelectorAll('button[data-rid]').forEach(function (btn) {
        btn.onclick = function () {
          var rid = btn.getAttribute('data-rid');
          btn.disabled = true;
          req('DELETE', '/api/v1/reservations/' + rid).then(function () { renderReservations(); });
        };
      });
    });
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name || '') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email || '') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/events': renderEvents,
    '/reservations': renderReservations,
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
