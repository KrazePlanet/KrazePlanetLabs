'use strict';
// ============================================================
// Pillora - online pharmacy (Broken Object Level Authorization, Easy)
//
// The web app talks to API v3, which checks ownership properly:
//     GET /api/v3/orders/48213   (not yours) -> 404 Order not found
// v2 was retired (410 Gone). But v1 is still running because old Android
// builds use it, and v1's order endpoint never got the ownership check:
//     GET /api/v1/orders/48213   (not yours) -> 200 the full order
// It even returns MORE than v3 does - date of birth, phone, email, NHS number,
// prescriber - the usual story with forgotten API versions (OWASP API9 +
// API1). The same bearer token works on both versions.
//
// Fix: retire v1, or route every version through the same authorization code
// (WHERE id = $1 AND customer_id = <caller>). Keep an inventory of what is live.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Every student gets their own copy of these patients (fictional people and
// data; phone numbers are in Ofcom's drama range, NHS numbers in the 999 test
// range). The lab's targets are always these, never another student.
const PATIENTS = [
  { name: 'Hannah Whitfield', email: 'hannah.whitfield@fastmail.example', phone: '07700 900412', dob: '1991-04-17', nhs: '999 412 7730',
    line1: '14 Elmbridge Road', city: 'Bristol', postcode: 'BS6 7QT', card: ['Visa', '4417'], gp: 'Dr A. Lindqvist, Redland Green Surgery',
    items: [['Sertraline 50mg tablets', 28, 9.35], ['Propranolol 10mg tablets', 28, 9.35]] },
  { name: 'Oliver Grant', email: 'ogrant82@mailbox.example', phone: '07700 900287', dob: '1982-11-03', nhs: '999 287 1164',
    line1: 'Flat 6, 41 Kingsland Road', city: 'London', postcode: 'E2 8AA', card: ['Mastercard', '9031'], gp: 'Dr R. Osei, Hoxton Medical Centre',
    items: [['Metformin 500mg tablets', 56, 9.35], ['Atorvastatin 20mg tablets', 28, 9.35]] },
  { name: 'Rhea Kapoor', email: 'rhea.kapoor@mailbox.example', phone: '07700 900951', dob: '1998-06-25', nhs: '999 951 0282',
    line1: '3 Albion Street', city: 'Leeds', postcode: 'LS1 6HX', card: ['Visa', '2208'], gp: 'Dr S. Mahmood, Leeds City Practice',
    items: [['Combined oral contraceptive (3 months)', 63, 0], ['Folic acid 400mcg tablets', 90, 3.49]] },
  { name: 'Daniel Moss', email: 'dmoss.design@fastmail.example', phone: '07700 900638', dob: '1989-02-09', nhs: '999 638 4419',
    line1: '27 Canal Street', city: 'Manchester', postcode: 'M1 3HE', card: ['Amex', '1005'], gp: 'Pillora Online Clinic (sexual health)',
    items: [['Emtricitabine/Tenofovir 200/245mg (PrEP)', 30, 22.5]] },
  { name: 'Grace O\'Neill', email: 'grace.oneill@mailbox.example', phone: '07700 900174', dob: '1976-09-30', nhs: '999 174 6627',
    line1: '88 Botanic Avenue', city: 'Belfast', postcode: 'BT7 1JR', card: ['Mastercard', '6650'], gp: 'Dr C. Byrne, Botanic Family Practice',
    items: [['Sumatriptan 50mg tablets', 6, 9.35], ['Naproxen 500mg tablets', 28, 9.35]] },
];
const STATUSES = ['dispatched', 'delivered', 'processing'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS customers (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255),
    phone VARCHAR(20) NOT NULL DEFAULT '',
    date_of_birth VARCHAR(10) NOT NULL DEFAULT '',
    nhs_number VARCHAR(14) NOT NULL DEFAULT '',
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  // Contact email of a patient record (login email stays unique; patients are
  // copied into every student's sandbox, so theirs can repeat).
  await db.query(`ALTER TABLE customers ADD COLUMN IF NOT EXISTS contact_email VARCHAR(190) NOT NULL DEFAULT ''`);
  await db.query(`CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    customer_id INT NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    reference VARCHAR(16) NOT NULL,
    status VARCHAR(20) NOT NULL,
    items JSONB NOT NULL,
    total NUMERIC(8,2) NOT NULL,
    ship_name VARCHAR(100) NOT NULL,
    ship_line1 VARCHAR(160) NOT NULL,
    ship_city VARCHAR(60) NOT NULL,
    ship_postcode VARCHAR(10) NOT NULL,
    card_brand VARCHAR(20) NOT NULL,
    card_last4 VARCHAR(4) NOT NULL,
    prescriber VARCHAR(120) NOT NULL DEFAULT '',
    placed_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM orders_id_seq') < 48000) {
    await db.query(`SELECT setval('orders_id_seq', 48000 + floor(random() * 200)::int)`);
    await db.query(`SELECT setval('customers_id_seq', 31000 + floor(random() * 200)::int)`);
  }
}

const ref = () => `PL-${crypto.randomBytes(3).toString('hex').toUpperCase()}`;
const total = (items) => Math.round(items.reduce((s, i) => s + i[2], 0) * 100) / 100;

// v3 shape: what the current apps use. Only what the customer needs to see.
const v3Order = (o) => ({
  id: o.id, reference: o.reference, status: o.status, placed_at: o.placed_at,
  items: o.items.map((i) => ({ name: i[0], quantity: i[1], price: i[2] })), total: Number(o.total),
  delivery: { name: o.ship_name, line1: o.ship_line1, city: o.ship_city, postcode: o.ship_postcode },
  payment: { brand: o.card_brand, last4: o.card_last4 },
});
// v1 shape: the legacy mobile format. Flat, and it carries the patient record.
const v1Order = (o, c) => ({
  order_id: o.id, ref: o.reference, status: o.status.toUpperCase(), created: o.placed_at,
  patient: { id: c.id, name: c.full_name, email: c.contact_email || c.email, phone: c.phone, dob: c.date_of_birth, nhs_number: c.nhs_number },
  ship_to: `${o.ship_name}, ${o.ship_line1}, ${o.ship_city} ${o.ship_postcode}`,
  items_txt: o.items.map((i) => `${i[0]} x${i[1]}`).join('; '),
  prescriber: o.prescriber, card: `${o.card_brand} ****${o.card_last4}`, total_pence: Math.round(Number(o.total) * 100),
});

(async () => {
  const lab = await createLab({
    database: 'pillora',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM customers WHERE id = $1 AND password_hash IS NOT NULL', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, full_name: u.full_name, email: u.email } });

  // Signup: the student's orders are placed in between other patients' orders,
  // so the order ids on either side of theirs belong to someone else.
  async function createAccount(c, { name, email, hash }) {
    const me = (await c.query('INSERT INTO customers (full_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await c.query('UPDATE customers SET sandbox = id WHERE id = $1', [me.id]);
    const box = me.id;
    const addOrder = (cust, p, items, status, hoursAgo) => c.query(`INSERT INTO orders (customer_id, sandbox, reference, status, items, total, ship_name, ship_line1, ship_city,
        ship_postcode, card_brand, card_last4, prescriber, placed_at) VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13, now() - ($14 || ' hours')::interval)`,
    [cust, box, ref(), status, JSON.stringify(items), total(items), p.name, p.line1, p.city, p.postcode, p.card[0], p.card[1], p.gp, String(hoursAgo)]);
    const addPatient = async (p, i) => {
      const cu = (await c.query(`INSERT INTO customers (full_name, contact_email, phone, date_of_birth, nhs_number, sandbox, created_at)
        VALUES ($1,$2,$3,$4,$5,$6, now() - interval '400 days') RETURNING id`, [p.name, p.email, p.phone, p.dob, p.nhs, box])).rows[0];
      await addOrder(cu.id, p, p.items, STATUSES[i % STATUSES.length], 40 + crypto.randomInt(30));
    };
    const ps = [...PATIENTS].sort(() => crypto.randomInt(3) - 1);
    const mine = { name, line1: '12 Harrow Lane', city: 'Reading', postcode: 'RG1 4PQ', card: ['Visa', String(1000 + crypto.randomInt(9000))], gp: '' };
    await addPatient(ps[0], 0);
    await addPatient(ps[1], 1);
    await addOrder(me.id, mine, [['Cetirizine 10mg tablets', 30, 3.99], ['Ibuprofen 200mg tablets', 24, 2.49]], 'delivered', 30);
    await addPatient(ps[2], 2);
    await addOrder(me.id, mine, [['Vitamin D3 1000IU capsules', 90, 6.99]], 'dispatched', 3);
    await addPatient(ps[3], 0);
    await addPatient(ps[4], 1);
    return me;
  }

  // ---------- API v3 (current) ----------
  app.post('/api/v3/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM customers WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createAccount(c, { name: name.slice(0, 100), email, hash: bcrypt.hashSync(password, 10) }));
    res.status(201).json(session(me));
  });
  app.post('/api/v3/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM customers WHERE email = $1 AND password_hash IS NOT NULL', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v3/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v3/me', auth, (req, res) => res.json({ user: { id: req.user.id, full_name: req.user.full_name, email: req.user.email } }));

  app.get('/api/v3/orders', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM orders WHERE customer_id = $1 ORDER BY placed_at DESC', [req.user.id]);
    res.json({ orders: rows.map(v3Order) });
  });
  // Correct: the order is looked up together with its owner.
  app.get('/api/v3/orders/:id', auth, async (req, res) => {
    const o = /^\d{1,9}$/.test(req.params.id)
      ? await db.one('SELECT * FROM orders WHERE id = $1 AND customer_id = $2', [Number(req.params.id), req.user.id]) : null;
    if (!o) return fail(res, 404, 'Order not found.', 'not_found');
    res.json({ order: v3Order(o) });
  });

  // ---------- API v2 (retired) ----------
  app.all('/api/v2/{*any}', (req, res) => fail(res, 410, 'API v2 was retired on 2025-11-01. Please upgrade to /api/v3.', 'gone'));

  // ---------- API v1 (legacy, still live for Android app < 4.2) ----------
  app.use('/api/v1', (req, res, next) => {
    res.set('Deprecation', 'true');
    res.set('Sunset', 'Wed, 30 Jun 2027 23:59:59 GMT');
    next();
  });
  app.get('/api/v1/orders', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM orders WHERE customer_id = $1 ORDER BY placed_at DESC', [req.user.id]);
    res.json({ success: true, data: rows.map((o) => v1Order(o, req.user)) });
  });
  // ⚠ VULNERABLE (BOLA): the legacy handler looks the order up by id only.
  //    (The sandbox check below only keeps students apart.)
  app.get('/api/v1/orders/:id', auth, async (req, res) => {
    const o = /^\d{1,9}$/.test(req.params.id) ? await db.one('SELECT * FROM orders WHERE id = $1', [Number(req.params.id)]) : null;
    if (!o || o.sandbox !== req.user.sandbox) return res.status(404).json({ success: false, error: 'ORDER_NOT_FOUND' });
    const c = await db.one('SELECT * FROM customers WHERE id = $1', [o.customer_id]);
    res.json({ success: true, data: v1Order(o, c) });
  });
  app.use('/api/v1', (req, res) => res.status(404).json({ success: false, error: 'NOT_FOUND' }));

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/orders', '/order']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
