'use strict';
// ============================================================
// Dropkart - 20-minute grocery delivery (Broken Object Level Authorization, Easy)
//
// Customers keep saved delivery addresses. The app edits one with
//     PUT /api/v1/addresses/update   {"address_id": 1043, "city": "Mumbai", ...}
// The address to change is named by an id inside the JSON body, and the server
// looks it up by that id alone - it never checks that the address belongs to the
// caller. Address ids are sequential, so the neighbouring ids are other
// customers' addresses:
//
//   PUT /api/v1/addresses/update {"address_id": 1042, "line1": "attacker's flat"}
//      -> another customer's address is overwritten, their out-for-delivery
//         order is silently re-routed, and the response leaks their name + phone
//
// Listing, deleting and setting a default address ARE owner-checked, which is
// why the update endpoint looks safe at a glance.
//
// Fix: load the address WHERE id = $1 AND user_id = <caller>, and answer 404 if
// there is no such row.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Every student gets their own copy of these neighbours (fictional people).
// The lab's targets are always these, never another student.
const NEIGHBOURS = [
  { name: 'Ritika Sharma', phone: '+91 98201 47730', addrs: [
    ['Home', 'Flat 1203, Tower B, Lodha Amara', 'Kolshet Road', 'Near D-Mart', 'Thane', 'Maharashtra', '400607'],
  ], order: ['DK-58213', 'Amul Gold Milk 1L ×2, Brown Bread, Eggs ×12', 214] },
  { name: 'Arjun Mehta', phone: '+91 99300 18264', addrs: [
    ['Home', 'B-402, Sea Breeze CHS', 'Carter Road, Bandra West', 'Opp. Otters Club', 'Mumbai', 'Maharashtra', '400050'],
    ['Office', '9th Floor, One BKC', 'G Block, Bandra Kurla Complex', '', 'Mumbai', 'Maharashtra', '400051'],
  ], order: ['DK-58219', 'Basmati Rice 5kg, Toor Dal 1kg, Sunflower Oil 1L', 1186] },
  { name: 'Sneha Kulkarni', phone: '+91 97690 55102', addrs: [
    ['Home', '14, Gulmohar Lane, Kothrud', 'Paud Road', 'Behind City Pride', 'Pune', 'Maharashtra', '411038'],
  ], order: ['DK-58224', 'iPhone 15 Case, 20W Charger, Screen Guard', 2397] },
  { name: 'Farhan Qureshi', phone: '+91 98670 39921', addrs: [
    ['Home', '7th Cross, 3rd Main, HSR Layout Sector 2', '', 'Near BDA Complex', 'Bengaluru', 'Karnataka', '560102'],
  ], order: ['DK-58230', 'Baby Diapers L ×2, Wet Wipes, Formula 400g', 2145] },
  { name: 'Meera Iyer', phone: '+91 99870 62418', addrs: [
    ['Home', 'A-11, Shanti Kunj, Sector 17', 'Vashi', 'Near Inorbit Mall', 'Navi Mumbai', 'Maharashtra', '400703'],
    ['Parents', '22, Lakshmi Nivas, Matunga East', 'Telang Road', '', 'Mumbai', 'Maharashtra', '400019'],
  ], order: ['DK-58236', 'Cold-pressed Juice ×6, Greek Yogurt ×4', 894] },
];
const PENDING = ['packed', 'out_for_delivery'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    phone VARCHAR(20) NOT NULL DEFAULT '',
    password_hash VARCHAR(255),
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS addresses (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    label VARCHAR(30) NOT NULL DEFAULT 'Home',
    recipient VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL DEFAULT '',
    line1 VARCHAR(160) NOT NULL,
    line2 VARCHAR(160) NOT NULL DEFAULT '',
    landmark VARCHAR(100) NOT NULL DEFAULT '',
    city VARCHAR(60) NOT NULL,
    state VARCHAR(60) NOT NULL,
    pincode VARCHAR(6) NOT NULL,
    is_default BOOLEAN NOT NULL DEFAULT false,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    reference VARCHAR(20) NOT NULL,
    items VARCHAR(200) NOT NULL,
    total INT NOT NULL,
    status VARCHAR(20) NOT NULL,
    address_id INT REFERENCES addresses(id) ON DELETE SET NULL,
    placed_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  // Start ids past 1000 so they look like a live system's.
  if (await db.val('SELECT last_value FROM addresses_id_seq') < 1000) {
    await db.query(`SELECT setval('addresses_id_seq', 1000 + floor(random() * 30)::int)`);
    await db.query(`SELECT setval('users_id_seq', 7000 + floor(random() * 30)::int)`);
    await db.query(`SELECT setval('orders_id_seq', 90000)`);
  }
}

const addressView = (a) => ({
  address_id: a.id, label: a.label, recipient: a.recipient, phone: a.phone, line1: a.line1, line2: a.line2,
  landmark: a.landmark, city: a.city, state: a.state, pincode: a.pincode, is_default: a.is_default, updated_at: a.updated_at,
});
const FIELDS = { label: 30, recipient: 100, phone: 20, line1: 160, line2: 160, landmark: 100, city: 60, state: 60, pincode: 6 };

function cleanFields(body, requireAll) {
  const out = {};
  for (const [k, max] of Object.entries(FIELDS)) {
    if (body[k] === undefined || body[k] === null) continue;
    if (typeof body[k] !== 'string' && typeof body[k] !== 'number') return { error: `${k} must be a string.` };
    const v = String(body[k]).trim();
    if (v.length > max) return { error: `${k} is too long (max ${max}).` };
    out[k] = v;
  }
  if (out.pincode !== undefined && !/^[1-9]\d{5}$/.test(out.pincode)) return { error: 'pincode must be a 6-digit PIN code.' };
  if (requireAll) {
    for (const k of ['recipient', 'line1', 'city', 'state', 'pincode']) if (!out[k]) return { error: `${k} is required.` };
  }
  for (const k of ['recipient', 'line1', 'city', 'state']) if (out[k] === '') return { error: `${k} cannot be empty.` };
  return { fields: out };
}
const readId = (v) => (Number.isSafeInteger(v) && v > 0 ? v : (typeof v === 'string' && /^\d{1,9}$/.test(v) ? Number(v) : null));

(async () => {
  const lab = await createLab({
    database: 'dropkart',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1 AND password_hash IS NOT NULL', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, full_name: u.full_name, email: u.email, phone: u.phone } });

  // New customer + their neighbourhood: the student's address id ends up in the
  // middle of other customers' ids, the way it would on a real platform.
  async function createCustomer(c, { name, email, phone, hash }) {
    const me = (await c.query('INSERT INTO users (full_name, email, phone, password_hash) VALUES ($1,$2,$3,$4) RETURNING *', [name, email, phone, hash])).rows[0];
    await c.query('UPDATE users SET sandbox = id WHERE id = $1', [me.id]);
    const box = me.id;
    const addNeighbour = async (n) => {
      const nu = (await c.query('INSERT INTO users (full_name, phone, sandbox, created_at) VALUES ($1,$2,$3, now() - interval \'200 days\') RETURNING id', [n.name, n.phone, box])).rows[0];
      let first = null;
      for (const [i, a] of n.addrs.entries()) {
        const row = (await c.query(`INSERT INTO addresses (user_id, sandbox, label, recipient, phone, line1, line2, landmark, city, state, pincode, is_default, updated_at)
          VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12, now() - interval '40 days') RETURNING id`,
        [nu.id, box, a[0], n.name, n.phone, a[1], a[2], a[3], a[4], a[5], a[6], i === 0])).rows[0];
        first = first || row.id;
      }
      await c.query(`INSERT INTO orders (user_id, reference, items, total, status, address_id, placed_at) VALUES ($1,$2,$3,$4,'out_for_delivery',$5, now() - interval '9 minutes')`,
        [nu.id, n.order[0], n.order[1], n.order[2], first]);
    };
    const order = [...NEIGHBOURS].sort(() => crypto.randomInt(3) - 1);
    await addNeighbour(order[0]);
    await addNeighbour(order[1]);
    const mine = (await c.query(`INSERT INTO addresses (user_id, sandbox, label, recipient, phone, line1, line2, landmark, city, state, pincode, is_default)
      VALUES ($1,$2,'Home',$3,$4,'Flat 502, Sai Darshan CHS','Andheri East','Near Marol Metro','Mumbai','Maharashtra','400059',true) RETURNING id`,
    [me.id, box, name, phone])).rows[0];
    for (const n of order.slice(2)) await addNeighbour(n);
    const ref = () => `DK-${58240 + crypto.randomInt(900)}`;
    await c.query(`INSERT INTO orders (user_id, reference, items, total, status, address_id, placed_at) VALUES
      ($1,$2,'Bananas 1 dozen, Atta 5kg, Paneer 200g',412,'delivered',$3, now() - interval '3 days'),
      ($1,$4,'Coffee Beans 250g, Oat Milk 1L ×2',689,'out_for_delivery',$3, now() - interval '6 minutes')`, [me.id, ref(), mine.id, ref()]);
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const phone = String(b.phone || '').trim();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Full name and a valid email are required.');
    if (!/^\+?[0-9 ]{10,16}$/.test(phone)) return fail(res, 422, 'Enter a valid mobile number.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createCustomer(c, { name: name.slice(0, 100), email, phone, hash: bcrypt.hashSync(password, 10) }));
    res.status(201).json(session(me));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1 AND password_hash IS NOT NULL', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: { id: req.user.id, full_name: req.user.full_name, email: req.user.email, phone: req.user.phone } }));

  // Your saved addresses (owner-checked).
  app.get('/api/v1/addresses', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM addresses WHERE user_id = $1 ORDER BY is_default DESC, id', [req.user.id]);
    res.json({ addresses: rows.map(addressView) });
  });

  app.post('/api/v1/addresses', auth, async (req, res) => {
    const { fields, error } = cleanFields(req.body || {}, true);
    if (error) return fail(res, 422, error);
    if (await db.val('SELECT count(*) FROM addresses WHERE user_id = $1', [req.user.id]) >= 8) return fail(res, 422, 'You can save up to 8 addresses.');
    const a = await db.one(`INSERT INTO addresses (user_id, sandbox, label, recipient, phone, line1, line2, landmark, city, state, pincode)
      VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11) RETURNING *`,
    [req.user.id, req.user.sandbox, fields.label || 'Other', fields.recipient, fields.phone || req.user.phone, fields.line1, fields.line2 || '',
      fields.landmark || '', fields.city, fields.state, fields.pincode]);
    res.status(201).json({ address: addressView(a) });
  });

  // Edit a saved address. The address is chosen by address_id in the JSON body.
  // ⚠ VULNERABLE (BOLA): the address is looked up by id only; nothing checks that
  //    it belongs to the caller. (The sandbox check only keeps students apart.)
  app.put('/api/v1/addresses/update', auth, async (req, res) => {
    const b = req.body && typeof req.body === 'object' ? req.body : {};
    const id = readId(b.address_id);
    if (!id) return fail(res, 422, 'address_id is required.');
    const a = await db.one('SELECT * FROM addresses WHERE id = $1', [id]);
    if (!a || a.sandbox !== req.user.sandbox) return fail(res, 404, 'Address not found.', 'not_found');
    const { fields, error } = cleanFields(b, false);
    if (error) return fail(res, 422, error);
    const keys = Object.keys(fields);
    if (!keys.length) return fail(res, 422, 'Nothing to update.');
    const vals = keys.map((k) => fields[k]);
    const set = keys.map((k, i) => `${k} = $${i + 1}`).join(', ');
    const updated = await db.one(`UPDATE addresses SET ${set}, updated_at = now() WHERE id = $${keys.length + 1} RETURNING *`, [...vals, id]);
    const rerouted = await db.val(`SELECT count(*) FROM orders WHERE address_id = $1 AND status = ANY($2)`, [id, PENDING]);
    res.json({ address: addressView(updated), orders_rerouted: rerouted });
  });

  // These two check ownership correctly.
  app.post('/api/v1/addresses/default', auth, async (req, res) => {
    const id = readId((req.body || {}).address_id);
    const a = id && await db.one('SELECT * FROM addresses WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!a) return fail(res, 404, 'Address not found.', 'not_found');
    await db.query('UPDATE addresses SET is_default = (id = $1) WHERE user_id = $2', [id, req.user.id]);
    res.json({ ok: true });
  });
  app.post('/api/v1/addresses/delete', auth, async (req, res) => {
    const id = readId((req.body || {}).address_id);
    const a = id && await db.one('SELECT * FROM addresses WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!a) return fail(res, 404, 'Address not found.', 'not_found');
    if (await db.val('SELECT count(*) FROM orders WHERE address_id = $1 AND status = ANY($2)', [id, PENDING]) > 0) {
      return fail(res, 409, 'This address has an order on the way. Try again after delivery.', 'conflict');
    }
    await db.query('DELETE FROM addresses WHERE id = $1', [id]);
    res.json({ ok: true });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const rows = await db.all(`SELECT o.*, a.label, a.recipient, a.line1, a.line2, a.city, a.pincode
      FROM orders o LEFT JOIN addresses a ON a.id = o.address_id WHERE o.user_id = $1 ORDER BY o.placed_at DESC`, [req.user.id]);
    res.json({
      orders: rows.map((o) => ({
        reference: o.reference, items: o.items, total: o.total, status: o.status, placed_at: o.placed_at,
        deliver_to: o.address_id ? { address_id: o.address_id, label: o.label, recipient: o.recipient, line1: o.line1, line2: o.line2, city: o.city, pincode: o.pincode } : null,
      })),
    });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/addresses', '/orders']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
