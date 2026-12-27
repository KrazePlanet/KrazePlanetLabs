/* Dropkart customer web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  const KEY = 'dropkart_token';
  let token = localStorage.getItem(KEY) || '';
  let me = null;
  const $ = (sel, root) => (root || document).querySelector(sel);
  const $app = $('#app');

  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const inr = (n) => '₹' + Number(n).toLocaleString('en-IN');
  const go = (p) => location.assign(p);
  const join = (...parts) => parts.filter(Boolean).map(esc).join(', ');

  async function api(path, opts = {}) {
    const headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    const res = await fetch(path, { method: opts.method || 'GET', headers, body: opts.body ? JSON.stringify(opts.body) : undefined });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong. Please try again.');
    return data;
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  let toastTimer;
  function toast(text) {
    const el = $('#toast');
    el.textContent = text;
    el.classList.add('on');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.classList.remove('on'), 4200);
  }

  // ---- drawings -------------------------------------------------------------

  const LOGO = '<svg viewBox="0 0 40 40" aria-hidden="true"><path d="M20 2C11 2 5 8.300 5 16.500 5 27 20 39 20 39s15-12 15-22.500C35 8.300 29 2 20 2z" fill="#ffc928"/><path d="M12 15h16l-1.600 12H13.600z" fill="#3a0f1b"/><path d="M16 15v-2a4 4 0 0 1 8 0v2" fill="none" stroke="#3a0f1b" stroke-width="2.400"/></svg>';
  const logo = (href) => '<a class="logo" href="' + href + '">' + LOGO + 'dropkart</a>';
  const ICON = {
    orders: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.400" stroke-linejoin="round" aria-hidden="true"><path d="M4 8h16l-1.500 13h-13z"/><path d="M8.500 11V7a3.500 3.500 0 0 1 7 0v4" stroke-linecap="round"/></svg>',
    addresses: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.400" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.500c-4.700 0-8 3.300-8 7.700C4 15.700 12 22 12 22s8-6.300 8-11.800c0-4.400-3.300-7.700-8-7.700z"/><circle cx="12" cy="10" r="2.600"/></svg>',
  };

  // A full paper bag. Light comes from the left; `bag` is the paper colour.
  const bagArt = (bag, shade, print, banana, bananaShade) => `
<svg viewBox="0 0 640 620" role="img" aria-label="A paper bag full of groceries">
  <!-- leek -->
  <g transform="rotate(-14 190 250)"><path d="M170 330V130h44v200z" fill="#f4f8dc"/><path d="M198 330V130h16v200z" fill="#d6e6a8"/>
    <path d="M170 140C150 90 128 60 96 40c44 2 74 20 92 60C190 60 200 28 226 4c4 40 2 70-8 104 16-24 34-38 60-44-16 30-34 54-64 82z" fill="#1f7a3d"/><path d="M192 140c0-50 8-92 34-136 4 40 2 70-8 104l-4 38z" fill="#176030"/></g>
  <!-- baguette -->
  <g transform="rotate(12 420 220)"><rect x="372" y="20" width="84" height="330" rx="42" fill="#e59a3c"/><path d="M424 24c20 8 32 22 32 42v284h-32z" fill="#c97b25"/>
    <g stroke="#ffd691" stroke-width="13" stroke-linecap="round"><path d="M392 96l40-26M392 152l44-28M392 208l44-28M392 264l44-28"/></g></g>
  <!-- milk carton -->
  <path d="M262 130l28-52h92l28 52v220H262z" fill="#fff"/><path d="M364 130l18-52 28 52v220h-46z" fill="#dfe6f2"/><path d="M290 78h92V58h-92z" fill="#2f66c4"/><path d="M262 190h102v66H262z" fill="#2f66c4"/><path d="M364 190h46v66h-46z" fill="#234f9c"/>
  <text x="313" y="235" text-anchor="middle" font-family="Baloo 2,sans-serif" font-weight="800" font-size="36" fill="#fff">milk</text>
  <!-- bananas -->
  <path d="M470 210c34 52 24 120-22 160h70c44-46 40-118-22-172z" fill="${banana}"/><path d="M496 198c40 44 48 110 8 172h36c34-60 20-128-30-178z" fill="${bananaShade}"/><path d="M466 212l12-24 34-4 2 14z" fill="#6b4a16"/>
  <!-- tomatoes -->
  <circle cx="196" cy="318" r="56" fill="#f0482c"/><path d="M196 262a56 56 0 0 1 0 112c30-26 34-80 0-112z" fill="#c9301a"/><path d="M196 276l-26-14 22 0 4-16 6 16 24-2z" fill="#1f7a3d"/><ellipse cx="172" cy="300" rx="9" ry="14" fill="#ff8d74" transform="rotate(24 172 300)"/>
  <!-- bag -->
  <path d="M122 330l20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16 20 16 20-16v290H122z" fill="${bag}"/>
  <path d="M442 330l20 16 20-16 20 16 20-16v290h-54z" fill="${shade}"/><path d="M122 620l48-74v74z" fill="${shade}" opacity=".55"/>
  <g transform="translate(236 396) scale(4.100)"><path d="M20 2C11 2 5 8.300 5 16.500 5 27 20 39 20 39s15-12 15-22.500C35 8.300 29 2 20 2z" fill="${print}"/><path d="M12 15h16l-1.600 12H13.600z" fill="${bag}"/><path d="M16 15v-2a4 4 0 0 1 8 0v2" fill="none" stroke="${bag}" stroke-width="2.400"/></g>
</svg>`;

  // Rider on the road to the student's door; `done` runs from 0 to 1.
  const roadArt = (done) => {
    const x = Math.round(40 + done * 640);
    return `
<svg viewBox="0 0 960 190" aria-hidden="true">
  <g fill="#f5b400"><path d="M0 150V84h70V54h64v96zM150 150V92h90v58zM262 150V40h72v110zM350 150V88h110v62zM486 150V62h66v88zM566 150V98h104v52zM694 150V48h58v102z"/></g>
  <g fill="#ffe08a"><path d="M84 68h12v14H84zM108 68h12v14h-12zM278 58h14v16h-14zM304 58h14v16h-14zM278 90h14v16h-14zM304 90h14v16h-14zM502 80h12v14h-12zM526 80h12v14h-12zM708 66h12v14h-12zM730 66h12v14h-12z"/></g>
  <path d="M0 150h960v40H0z" fill="#3a0f1b"/><path d="M0 170h${x}" stroke="#ffc928" stroke-width="5"/><path d="M${x} 170h960" stroke="#8a5f69" stroke-width="5" stroke-dasharray="20 16"/>
  <g><path d="M812 150V78l58-46 58 46v72z" fill="#fff"/><path d="M870 32l58 46v72h-26V72z" fill="#f3d9cf"/><path d="M800 84l70-58 70 58-9 10-61-50-61 50z" fill="#d92f16"/><path d="M850 150v-44h36v44z" fill="#d92f16"/><circle cx="879" cy="129" r="3" fill="#ffc928"/></g>
  <g transform="translate(${x} 58)">
    <path d="M4 26h46v42H4z" fill="#d92f16"/><path d="M36 26h14v42H36z" fill="#b32210"/><path d="M4 38h46v7H4z" fill="#fff"/>
    <path d="M10 72h52l12 16h22l-6-40h10" fill="none" stroke="#3a0f1b" stroke-width="8" stroke-linecap="round" stroke-linejoin="round"/><path d="M8 70h48c8 0 12 8 12 18H18C8 88 4 80 8 70z" fill="#fff"/>
    <path d="M54 68c-2-22 2-34 12-38l10 6 14 14-5 7-15-9 2 14 12 4v20h-9V72z" fill="#1f7a3d"/>
    <circle cx="72" cy="17" r="13" fill="#3a0f1b"/><path d="M74 14h13v8H76z" fill="#f2b48c"/>
    <circle cx="24" cy="92" r="14" fill="#3a0f1b"/><circle cx="24" cy="92" r="5" fill="#fff"/><circle cx="98" cy="92" r="14" fill="#3a0f1b"/><circle cx="98" cy="92" r="5" fill="#fff"/>
  </g>
</svg>`;
  };

  // ---- shell ----------------------------------------------------------------

  function shell(title, active, html) {
    document.title = title + ' · Dropkart';
    const tab = (id, name) => '<a href="/' + id + '"' + (active === id ? ' class="on" aria-current="page"' : '') + '>' + ICON[id] + name + '</a>';
    $app.innerHTML = '<div class="shell"><aside class="rail">' + logo('/orders') +
      '<nav aria-label="Main">' + tab('orders', 'Orders') + tab('addresses', 'Addresses') + '</nav>' +
      '<div class="who"><b>' + esc(me.full_name) + '</b><button class="text-btn" id="logout">Sign out</button></div></aside>' +
      '<main class="stage">' + html + '</main></div>';
    $('#logout').addEventListener('click', async () => {
      await api('/api/v1/auth/logout', { method: 'POST' }).catch(() => {});
      setToken('');
      go('/');
    });
  }

  // ---- pages ----------------------------------------------------------------

  function home() {
    if (me) return go('/orders');
    document.title = 'Groceries in 20 minutes · Dropkart';
    $app.innerHTML = '<div class="front"><header class="front-bar">' + logo('/') + '<a href="/login">Sign in</a></header>' +
      '<main class="hero"><div class="hero-copy"><h1>Out of milk? Give us 20 minutes.</h1>' +
      '<p>Fresh produce, daily essentials and electronics, brought to your door in Mumbai, Pune and Bengaluru.</p>' +
      '<div class="go"><a class="btn mango" href="/signup">Create account</a><a class="btn line" href="/login">Sign in</a></div></div>' +
      '<div class="hero-art">' + bagArt('#ffc928', '#eda90c', '#d92f16', '#ffd84a', '#f2b81d') + '</div></main>' +
      '<section class="counter"><div><h2>Stores near you</h2><p>We pack your order at a small store in your own neighbourhood.</p></div>' +
      '<div><h2>Home, office, parents</h2><p>Save every address once and pick one when you check out.</p></div>' +
      '<div><h2>Moved? So does your order</h2><p>Edit an address and orders on the way go to the new place.</p></div></section></div>';
  }

  const field = (name, label, attrs, value, cls) => '<label class="field ' + (cls || '') + '"><span>' + label + '</span><input name="' + name + '" value="' + esc(value) + '" ' + (attrs || '') + '></label>';

  function auth(signup) {
    if (me) return go('/orders');
    document.title = (signup ? 'Create account' : 'Sign in') + ' · Dropkart';
    $app.innerHTML = '<div class="gate"><section class="gate-art">' + logo('/') +
      '<h2>' + (signup ? 'Your first order ships free.' : 'Your bag is almost at the door.') + '</h2>' +
      '<div class="art">' + bagArt('#d92f16', '#b32210', '#ffc928', '#a9c93f', '#86a628') + '</div></section>' +
      '<main class="gate-form"><form id="f"><h1>' + (signup ? 'Create account' : 'Sign in') + '</h1>' +
      '<p class="sub">' + (signup ? 'It takes less time than finding your shoes.' : 'Track your orders and manage your addresses.') + '</p>' +
      (signup ? field('full_name', 'Full name', 'required autocomplete="name"') + field('phone', 'Mobile number', 'required type="tel" placeholder="+91 98XXX XXXXX" autocomplete="tel"') : '') +
      field('email', 'Email', 'type="email" required autocomplete="email"') +
      field('password', signup ? 'Password (at least 8 characters)' : 'Password', 'type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '"') +
      '<div class="msg" id="err" role="alert"></div><button class="btn">' + (signup ? 'Create account' : 'Sign in') + '</button>' +
      '<p class="swap">' + (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Dropkart? <a href="/signup">Create an account</a>') + '</p></form></main></div>';
    $('#f').addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('.btn', e.target);
      btn.disabled = true;
      $('#err').textContent = '';
      try {
        const d = await api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: Object.fromEntries(new FormData(e.target)) });
        setToken(d.token);
        go('/orders');
      } catch (err) {
        $('#err').textContent = err.message;
        btn.disabled = false;
      }
    });
  }

  const when = (iso) => new Date(iso).toLocaleString('en-IN', { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
  const place = (to) => (to ? join(to.line1, to.line2, to.city + ' ' + to.pincode) : 'Address removed');

  function liveOrder(o) {
    const gone = (Date.now() - new Date(o.placed_at)) / 60000;
    const left = Math.ceil(20 - gone);
    const done = o.status === 'packed' ? 0 : Math.min(1, Math.max(0.05, gone / 20));
    const eta = o.status === 'packed' ? '<div class="eta words"><b>Packed and ready</b></div>'
      : left > 0 ? '<div class="eta"><b>' + left + '</b><span>' + (left === 1 ? 'minute' : 'minutes') + ' away</span></div>'
        : '<div class="eta words"><b>Any minute now</b></div>';
    return '<article class="live"><div class="live-top">' + eta + '<dl>' +
      '<dt>Order</dt><dd>' + esc(o.reference) + '</dd><dt>In the bag</dt><dd>' + esc(o.items) + '</dd>' +
      '<dt>Going to</dt><dd>' + (o.deliver_to ? '<b>' + esc(o.deliver_to.label) + '</b>, ' : '') + place(o.deliver_to) + '</dd>' +
      '<dt>Total</dt><dd>' + inr(o.total) + '</dd></dl></div><div class="road">' + roadArt(done) + '</div></article>';
  }
  const receipt = (o) => '<article class="receipt"><header><b>' + esc(o.reference) + '</b><span>' + (o.status === 'delivered' ? 'Delivered' : esc(o.status)) + '</span></header>' +
    '<ul>' + String(o.items).split(', ').map((i) => '<li>' + esc(i) + '</li>').join('') + '</ul>' +
    '<div class="sum">Total <b>' + inr(o.total) + '</b></div><small>' + esc(when(o.placed_at)) + '<br>' + place(o.deliver_to) + '</small></article>';

  async function orders() {
    if (!me) return go('/login');
    shell('Orders', 'orders', '<div class="stage-head"><h1>Your orders</h1></div><div id="list">Loading your orders…</div>');
    try {
      const list = (await api('/api/v1/orders')).orders;
      const live = list.filter((o) => o.status === 'out_for_delivery' || o.status === 'packed');
      const past = list.filter((o) => !live.includes(o));
      $('#list').innerHTML = (live.map(liveOrder).join('') +
        (past.length ? '<h2>Past orders</h2><div class="till">' + past.map(receipt).join('') + '</div>' : '')) || '<p class="empty">No orders yet.</p>';
    } catch (err) { $('#list').innerHTML = '<p class="empty">' + esc(err.message) + '</p>'; }
  }

  const FORM = [
    ['label', 'Name this address', 'placeholder="Home, Office, Parents" maxlength="30"', 'wide'],
    ['recipient', 'Recipient', 'required maxlength="100"'], ['phone', 'Phone', 'type="tel" maxlength="20"'],
    ['line1', 'Flat, house, building', 'required maxlength="160"', 'wide'], ['line2', 'Street and area', 'maxlength="160"', 'wide'],
    ['landmark', 'Landmark', 'maxlength="100"', 'wide'], ['city', 'City', 'required maxlength="60"'], ['state', 'State', 'required maxlength="60"'],
    ['pincode', 'PIN code', 'required inputmode="numeric" maxlength="6"'],
  ];

  // One editor for new and saved addresses. onSave gets the form values.
  function openSheet(a, onSave) {
    const d = document.createElement('dialog');
    d.setAttribute('aria-labelledby', 'sheetTitle');
    d.innerHTML = '<form class="sheet"><div class="sheet-head"><h2 id="sheetTitle">' + (a ? 'Edit address' : 'New address') + '</h2><button type="button" class="text-btn" data-close>Close</button></div>' +
      '<div class="sheet-body">' + FORM.map((f) => field(f[0], f[1], f[2], a ? a[f[0]] : '', f[3])).join('') + '<div class="msg" role="alert"></div></div>' +
      '<div class="sheet-foot"><button class="btn">' + (a ? 'Save changes' : 'Save address') + '</button></div></form>';
    document.body.append(d);
    d.addEventListener('close', () => d.remove());
    d.addEventListener('click', (e) => { if (e.target === d) d.close(); });
    $('[data-close]', d).addEventListener('click', () => d.close());
    $('form', d).addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = $('.sheet-foot .btn', d);
      btn.disabled = true;
      $('.msg', d).textContent = '';
      try { await onSave(Object.fromEntries(new FormData(e.target))); d.close(); } catch (err) { $('.msg', d).textContent = err.message; btn.disabled = false; }
    });
    d.showModal();
    $('input', d).focus(); // not the Close button, so Enter saves
  }

  async function addresses() {
    if (!me) return go('/login');
    shell('Addresses', 'addresses', '<div class="stage-head"><div><h1>Your addresses</h1><p>Orders on the way follow the address you edit.</p></div>' +
      '<button class="btn" id="add">Add address</button></div><div id="list">Loading your addresses…</div>');
    const $list = $('#list');
    let cache = [];

    async function load() {
      try {
        cache = (await api('/api/v1/addresses')).addresses;
        $list.innerHTML = cache.length ? '<div class="labels">' + cache.map((a) => '<article class="label"><header><h3>' + esc(a.label) + '</h3>' + (a.is_default ? '<span>Default</span>' : '') + '</header>' +
          '<address><b>' + esc(a.recipient) + '</b>' + esc(a.phone) + '<br>' + join(a.line1, a.line2) + (a.landmark ? '<br>' + esc(a.landmark) : '') + '</address>' +
          '<div class="pin"><b>' + esc(a.pincode) + '</b><span>' + esc(a.city) + '<br>' + esc(a.state) + '</span></div>' +
          '<footer><button class="text-btn edit" data-do="edit" data-id="' + a.address_id + '">Edit</button>' +
          (a.is_default ? '' : '<button class="text-btn" data-do="default" data-id="' + a.address_id + '">Make default</button><button class="text-btn" data-do="delete" data-id="' + a.address_id + '">Delete</button>') +
          '</footer></article>').join('') + '</div>' : '<p class="empty">No saved addresses yet.</p>';
      } catch (err) { $list.innerHTML = '<p class="empty">' + esc(err.message) + '</p>'; }
    }

    const actions = {
      edit(id) {
        openSheet(cache.find((x) => x.address_id === id), async (body) => {
          const r = await api('/api/v1/addresses/update', { method: 'PUT', body: Object.assign(body, { address_id: id }) });
          const n = r.orders_rerouted;
          toast('Address updated.' + (n ? ' ' + n + (n === 1 ? ' order' : ' orders') + ' on the way will be delivered here.' : ''));
          load();
        });
      },
      async default(id) { await api('/api/v1/addresses/default', { method: 'POST', body: { address_id: id } }); toast('Default address changed.'); load(); },
      async delete(id) {
        if (!confirm('Delete this address?')) return;
        await api('/api/v1/addresses/delete', { method: 'POST', body: { address_id: id } });
        toast('Address deleted.');
        load();
      },
    };
    $list.addEventListener('click', async (e) => {
      const b = e.target.closest('[data-do]');
      if (!b) return;
      try { await actions[b.dataset.do](Number(b.dataset.id)); } catch (err) { toast(err.message); }
    });
    $('#add').addEventListener('click', () => openSheet(null, async (body) => {
      await api('/api/v1/addresses', { method: 'POST', body });
      toast('Address saved.');
      load();
    }));
    load();
  }

  function route() {
    const p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/orders') return orders();
    if (p === '/addresses') return addresses();
    document.title = 'Page not found · Dropkart';
    $app.innerHTML = '<main class="lost">' + logo('/') + '<h1>Nothing on this shelf.</h1><p>This page doesn\'t exist.</p><a class="btn" href="/">Back to Dropkart</a></main>';
  }

  if (token) api('/api/v1/me').then((d) => { me = d.user; }).catch(() => setToken('')).then(route);
  else route();
})();
