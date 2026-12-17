(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('token');

  function el(tag, props, children) {
    var e = document.createElement(tag);
    if (props) Object.keys(props).forEach(function (k) {
      if (k === 'cls') e.className = props[k];
      else if (k === 'html') e.innerHTML = props[k];
      else if (k === 'text') e.textContent = props[k];
      else e.setAttribute(k, props[k]);
    });
    if (children) children.forEach(function (c) { if (c) e.appendChild(c); });
    return e;
  }

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function renderNav(user) {
    var top = document.getElementById('top');
    top.innerHTML = '';
    top.appendChild(el('div', { cls: 'logo' }, [el('i', { text: '📡' }), el('span', { text: 'Corsify' })]));
    if (user) {
      var nav = el('nav', { cls: 'nav' });
      var aLink = el('a', { href: '#/dashboard', text: 'Dashboard' }); aLink.addEventListener('click', function (e) { e.preventDefault(); route('/dashboard'); }); nav.appendChild(aLink);
      var btn = el('button', { cls: 'btn sm ghost', text: 'Log out' }); btn.addEventListener('click', function () { localStorage.removeItem('token'); token = null; route('/'); }); nav.appendChild(btn);
      top.appendChild(nav);
    } else {
      var nav2 = el('nav', { cls: 'nav' });
      var la = el('a', { href: '#/login', text: 'Log in' }); la.addEventListener('click', function (e) { e.preventDefault(); route('/login'); }); nav2.appendChild(la);
      var sa = el('a', { href: '#/signup', cls: 'btn', text: 'Sign up' }); sa.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); nav2.appendChild(sa);
      top.appendChild(nav2);
    }
  }

  function renderHome() {
    renderNav(null);
    var main = document.getElementById('main');
    main.innerHTML = '';
    main.appendChild(el('div', { cls: 'wrap' }, [
      el('div', { cls: 'hero' }, [
        el('h1', { text: 'Analytics for every app' }),
        el('p', { text: 'Track events, measure growth, and understand your users — all in one place.' }),
        (function () { var a = el('a', { href: '#/signup', cls: 'btn', text: 'Get started free' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); return a; })(),
      ]),
      el('div', { cls: 'feat' }, [
        el('div', { cls: 'card' }, [el('h3', { text: 'Real-time events' }), el('p', { text: 'See every event as it happens across all your apps.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'API keys' }), el('p', { text: 'Create keys per project and revoke them any time.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Growth insights' }), el('p', { text: 'Understand trends and retention at a glance.' })]),
      ]),
    ]));
  }

  function authPage(mode) {
    renderNav(null);
    var main = document.getElementById('main');
    main.innerHTML = '';
    var isLogin = mode === 'login';
    var nameField = isLogin ? null : el('div', {}, [el('label', { text: 'Full name' }), el('input', { id: 'fname', type: 'text', placeholder: 'Alice Smith' })]);
    var emailF = el('input', { id: 'femail', type: 'email', placeholder: 'you@example.com' });
    var passF = el('input', { id: 'fpass', type: 'password', placeholder: isLogin ? 'Password' : 'At least 8 characters' });
    var errP = el('p', { cls: 'err', text: '' });
    var btn = el('button', { cls: 'btn', text: isLogin ? 'Log in' : 'Create account' });
    btn.style.width = '100%'; btn.style.marginTop = '16px';
    btn.addEventListener('click', function () {
      var body = { email: emailF.value, password: passF.value };
      if (!isLogin) body.name = document.getElementById('fname').value;
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), body).then(function (d) {
        if (d.token) { token = d.token; localStorage.setItem('token', token); route('/dashboard'); }
        else errP.textContent = (d.error && d.error.message) || 'Error';
      });
    });
    var alt = el('p', { cls: 'muted', text: '', style: 'margin-top:14px;text-align:center;' });
    var altA = el('a', { href: '#', text: isLogin ? 'Create an account' : 'Log in instead' });
    altA.addEventListener('click', function (e) { e.preventDefault(); route(isLogin ? '/signup' : '/login'); });
    alt.appendChild(altA);
    var card = el('div', { cls: 'card auth' }, [
      el('h1', { text: isLogin ? 'Log in' : 'Create account' }),
      el('p', { cls: 'sub', text: isLogin ? 'Welcome back to Corsify.' : 'Start tracking in seconds.' }),
      nameField,
      el('label', { text: 'Email' }), emailF,
      el('label', { text: 'Password' }), passF,
      errP, btn, alt,
    ].filter(Boolean));
    main.appendChild(card);
  }

  function dashPage() {
    req('GET', '/api/v1/analytics').then(function (d) {
      if (d.error) { route('/login'); return; }
      renderNav({ name: d.user.name });
      var main = document.getElementById('main');
      main.innerHTML = '';
      var events = d.events || [];
      var rows = events.length ? events.slice(0, 20).map(function (ev) {
        return el('div', { cls: 'ev-row' }, [
          el('span', { cls: 'pill', text: ev.name }),
          el('span', { cls: 'muted', text: ev.session_id || '—' }),
          el('span', { cls: 'muted', text: new Date(ev.created_at).toLocaleString() }),
        ]);
      }) : [el('p', { cls: 'muted', text: 'No events yet.' })];
      main.appendChild(el('div', { cls: 'wrap' }, [
        el('h2', { text: 'Dashboard' }),
        el('div', { cls: 'card' }, [el('div', { cls: 'stat' }, [el('strong', { text: String(d.total_events) }), el('span', { text: 'Total events' })])]),
        el('div', { cls: 'card' }, [el('h2', { text: 'Recent events' })].concat(rows)),
        el('div', { cls: 'card' }, [
          el('h2', { text: 'API Keys' }),
          el('p', { cls: 'muted', text: (d.api_keys || []).map(function (k) { return k.key; }).join(', ') || 'None' }),
        ]),
      ]));
    });
  }

  function route(path) {
    path = path || '/';
    if (path === '/') renderHome();
    else if (path === '/login') authPage('login');
    else if (path === '/signup') authPage('signup');
    else if (path === '/dashboard') dashPage();
    else renderHome();
  }

  window.addEventListener('popstate', function () { route(location.pathname); });
  history.replaceState({}, '', location.pathname);
  route(location.pathname);
})();
