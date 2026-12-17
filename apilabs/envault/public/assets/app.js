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
    top.appendChild(el('div', { cls: 'logo' }, [el('i', { text: '🔐' }), el('span', { text: 'Envault' })]));
    if (user) {
      var nav = el('nav', { cls: 'nav' });
      var a = el('a', { href: '#/secrets', text: 'Secrets' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/secrets'); }); nav.appendChild(a);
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
        el('h1', { text: 'Your secrets, secured' }),
        el('p', { text: 'Store API keys, database credentials, and configuration secrets safely. Access them in your pipelines and apps.' }),
        (function () { var a = el('a', { href: '#/signup', cls: 'btn', text: 'Start for free' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); return a; })(),
      ]),
      el('div', { cls: 'feat' }, [
        el('div', { cls: 'card' }, [el('h3', { text: 'Encrypted at rest' }), el('p', { text: 'All secrets are encrypted before they touch our database.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Audit trail' }), el('p', { text: 'Every read and write is logged with timestamps.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Revoke anytime' }), el('p', { text: 'Rotate or delete a secret in one click.' })]),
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
        if (d.token) { token = d.token; localStorage.setItem('token', token); route('/secrets'); }
        else errP.textContent = (d.error && d.error.message) || 'Error';
      });
    });
    var alt = el('p', { cls: 'muted', text: '', style: 'margin-top:14px;text-align:center;' });
    var altA = el('a', { href: '#', text: isLogin ? 'Create an account' : 'Log in instead' });
    altA.addEventListener('click', function (e) { e.preventDefault(); route(isLogin ? '/signup' : '/login'); });
    alt.appendChild(altA);
    var card = el('div', { cls: 'card auth' }, [
      el('h1', { text: isLogin ? 'Log in' : 'Create account' }),
      el('p', { cls: 'sub', text: isLogin ? 'Welcome back to Envault.' : 'Create your vault today.' }),
      nameField,
      el('label', { text: 'Email' }), emailF,
      el('label', { text: 'Password' }), passF,
      errP, btn, alt,
    ].filter(Boolean));
    main.appendChild(card);
  }

  function secretsPage() {
    req('GET', '/api/v1/secrets').then(function (d) {
      if (d.error) { route('/login'); return; }
      renderNav({ name: 'user' });
      var main = document.getElementById('main');
      main.innerHTML = '';
      var secrets = d.secrets || [];
      var rows = secrets.length ? secrets.map(function (s) {
        return el('div', { cls: 'sec-row' }, [
          el('div', {}, [el('div', { cls: 'sec-name', text: s.name }), el('div', { cls: 'sec-desc', text: s.description || '' })]),
          el('span', { cls: 'masked', text: '••••••••' }),
        ]);
      }) : [el('p', { cls: 'muted', text: 'No secrets stored yet.' })];
      var nameF = el('input', { type: 'text', placeholder: 'Secret name', style: 'margin-bottom:8px;' });
      var valF = el('input', { type: 'password', placeholder: 'Secret value', style: 'margin-bottom:8px;' });
      var descF = el('input', { type: 'text', placeholder: 'Description (optional)', style: 'margin-bottom:8px;' });
      var addBtn = el('button', { cls: 'btn', text: 'Store secret' });
      var errP = el('p', { cls: 'err', text: '' });
      addBtn.addEventListener('click', function () {
        req('POST', '/api/v1/secrets', { name: nameF.value, value: valF.value, description: descF.value }).then(function (d2) {
          if (d2.secret) secretsPage();
          else errP.textContent = (d2.error && d2.error.message) || 'Error';
        });
      });
      main.appendChild(el('div', { cls: 'wrap' }, [
        el('h2', { text: 'Vault' }),
        el('div', { cls: 'card' }, rows),
        el('div', { cls: 'card' }, [el('h2', { text: 'Store a secret' }), nameF, valF, descF, addBtn, errP]),
      ]));
    });
  }

  function route(path) {
    path = path || '/';
    if (path === '/') renderHome();
    else if (path === '/login') authPage('login');
    else if (path === '/signup') authPage('signup');
    else if (path === '/secrets') secretsPage();
    else renderHome();
  }

  window.addEventListener('popstate', function () { route(location.pathname); });
  history.replaceState({}, '', location.pathname);
  route(location.pathname);
})();
