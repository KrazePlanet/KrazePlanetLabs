'use strict';
// ============================================================
// Roamly - business travel expenses (Broken Object Level Authorization, Medium)
//
// Receipts are nested under trips:
//     GET /api/v1/trips/{trip_id}/receipts/{receipt_id}
// The handler checks that {trip_id} is yours - and then loads the receipt by
// {receipt_id} alone. It never checks that the receipt belongs to that trip.
//     /trips/<someone else's trip>/receipts/9012   -> 404 (trip check works)
//     /trips/<YOUR trip>/receipts/9012             -> 200, someone else's receipt
// Receipt ids come from one shared counter, so they are easy to walk.
//
// Listing, adding and deleting receipts all scope by trip correctly.
//
// Fix: load the child through its parent:
//     WHERE r.id = $receipt AND r.trip_id = $trip   (trip already owner-checked)
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Colleagues at the same (fictional) company in every student's copy.
const COLLEAGUES = [
  { name: 'Hannah Okafor', title: 'Head of Sales', trip: ['Client summit - Berlin', 'Berlin', 18], receipts: [
    ['Hotel Adlon Kempinski', 'lodging', 1240.00, 'EUR', '3 nights. Upgraded to suite - approved by CFO verbally.'],
    ['Lufthansa', 'flights', 412.60, 'EUR', 'LHR-BER return, business class.'],
    ['Restaurant Tim Raue', 'meals', 968.00, 'EUR', 'Dinner with Vantor GmbH procurement (4). Discussed 2027 renewal at 15% discount - keep confidential.'],
  ] },
  { name: 'Marcus Feld', title: 'Senior Engineer', trip: ['AWS re:Invent', 'Las Vegas', 40], receipts: [
    ['The Venetian Resort', 'lodging', 1876.40, 'USD', '5 nights, conference rate.'],
    ['Uber', 'transport', 64.20, 'USD', 'Airport transfer.'],
    ['Lavo Italian', 'meals', 312.00, 'USD', 'Team dinner. Interviewed with Cloudnest during the trip - please do not expense-review this one.'],
  ] },
  { name: 'Grace Lindqvist', title: 'CFO', trip: ['Board offsite', 'Edinburgh', 9], receipts: [
    ['The Balmoral', 'lodging', 2140.00, 'GBP', 'Board offsite, 2 nights, 3 rooms.'],
    ['Edinburgh Car Hire', 'transport', 186.00, 'GBP', ''],
    ['The Witchery', 'meals', 1420.00, 'GBP', 'Board dinner. Agenda: acquisition of Fernway Analytics (project "Heron") - strictly confidential until announcement.'],
  ] },
  { name: 'Tom Akers', title: 'Account Manager', trip: ['Customer visits - Manchester', 'Manchester', 25], receipts: [
    ['Premier Inn Manchester', 'lodging', 178.00, 'GBP', '2 nights.'],
    ['Avanti West Coast', 'transport', 142.30, 'GBP', ''],
    ['Hawksmoor', 'meals', 386.50, 'GBP', 'Client lunch, Halden Retail - they are unhappy and considering switching vendor.'],
  ] },
];
const MY_TRIPS = [
  ['Sales kickoff - Amsterdam', 'Amsterdam', 30, [
    ['Hotel V Nesplein', 'lodging', 489.00, 'EUR', '2 nights.'],
    ['KLM', 'flights', 238.40, 'EUR', 'LCY-AMS return.'],
  ]],
  ['Partner meeting - Dublin', 'Dublin', 6, [
    ['Aircoach', 'transport', 18.00, 'EUR', ''],
  ]],
];
const CATEGORIES = ['lodging', 'flights', 'transport', 'meals', 'other'];
const CURRENCIES = ['GBP', 'EUR', 'USD'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255),
    job_title VARCHAR(80) NOT NULL DEFAULT 'Employee',
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS trips (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    destination VARCHAR(80) NOT NULL,
    starts_on DATE NOT NULL,
    status VARCHAR(12) NOT NULL DEFAULT 'open'
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS receipts (
    id SERIAL PRIMARY KEY,
    trip_id INT NOT NULL REFERENCES trips(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    merchant VARCHAR(120) NOT NULL,
    category VARCHAR(20) NOT NULL,
    amount NUMERIC(10,2) NOT NULL,
    currency CHAR(3) NOT NULL,
    note VARCHAR(400) NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM trips_id_seq') < 500) await db.query(`SELECT setval('trips_id_seq', 500 + floor(random() * 50)::int)`);
  if (await db.val('SELECT last_value FROM receipts_id_seq') < 9000) await db.query(`SELECT setval('receipts_id_seq', 9000 + floor(random() * 200)::int)`);
}

const tripView = (t) => ({ id: t.id, name: t.name, destination: t.destination, starts_on: t.starts_on, status: t.status, receipt_count: t.receipt_count === undefined ? undefined : Number(t.receipt_count), total: t.total === undefined ? undefined : t.total });
const receiptView = (r) => ({
  id: r.id, trip_id: r.trip_id, merchant: r.merchant, category: r.category, amount: Number(r.amount), currency: r.currency, note: r.note, created_at: r.created_at,
  submitted_by: r.full_name ? { name: r.full_name, job_title: r.job_title } : undefined,
});

(async () => {
  const lab = await createLab({
    database: 'roamly',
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
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, full_name: u.full_name, email: u.email } });

  // Signup: trips and receipts of the student and colleagues are created
  // interleaved, so receipt ids around the student's own belong to others.
  async function createAccount(c, { name, email, hash }) {
    const me = (await c.query('INSERT INTO users (full_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await c.query('UPDATE users SET sandbox = id WHERE id = $1', [me.id]);
    const box = me.id;
    const addTrip = async (owner, [tname, dest, daysAgo]) => (await c.query(
      "INSERT INTO trips (owner_id, sandbox, name, destination, starts_on, status) VALUES ($1,$2,$3,$4, (now() - ($5 || ' days')::interval)::date, $6) RETURNING id",
      [owner, box, tname, dest, String(daysAgo), daysAgo > 20 ? 'submitted' : 'open'])).rows[0].id;

    const queue = [];
    for (const col of COLLEAGUES) {
      const uid = (await c.query("INSERT INTO users (full_name, job_title, sandbox, created_at) VALUES ($1,$2,$3, now() - interval '400 days') RETURNING id", [col.name, col.title, box])).rows[0].id;
      const tid = await addTrip(uid, col.trip);
      col.receipts.forEach((r) => queue.push([tid, r]));
    }
    for (const [tname, dest, daysAgo, receipts] of MY_TRIPS) {
      const tid = await addTrip(me.id, [tname, dest, daysAgo]);
      receipts.forEach((r) => queue.push([tid, r]));
    }
    for (let i = queue.length - 1; i > 0; i--) { const j = crypto.randomInt(i + 1); [queue[i], queue[j]] = [queue[j], queue[i]]; }
    for (const [k, [tid, [merchant, cat, amount, cur, note]]] of queue.entries()) {
      await c.query(`INSERT INTO receipts (trip_id, sandbox, merchant, category, amount, currency, note, created_at)
        VALUES ($1,$2,$3,$4,$5,$6,$7, now() - ($8 || ' hours')::interval)`, [tid, box, merchant, cat, amount, cur, note, String((queue.length - k) * 7)]);
    }
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createAccount(c, { name: name.slice(0, 100), email, hash: bcrypt.hashSync(password, 10) }));
    res.status(201).json(session(me));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1 AND password_hash IS NOT NULL', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: { id: req.user.id, full_name: req.user.full_name, email: req.user.email } }));

  const toId = (v) => (/^\d{1,9}$/.test(String(v)) ? Number(v) : null);

  // Loads :tripId and makes sure it is the caller's (correct).
  async function ownTrip(req, res, next) {
    const id = toId(req.params.tripId);
    const trip = id && await db.one('SELECT * FROM trips WHERE id = $1 AND owner_id = $2', [id, req.user.id]);
    if (!trip) return fail(res, 404, 'Trip not found.', 'not_found');
    req.trip = trip;
    next();
  }

  app.get('/api/v1/trips', auth, async (req, res) => {
    const rows = await db.all(`SELECT t.*, count(r.id) AS receipt_count FROM trips t LEFT JOIN receipts r ON r.trip_id = t.id
      WHERE t.owner_id = $1 GROUP BY t.id ORDER BY t.starts_on DESC`, [req.user.id]);
    res.json({ trips: rows.map(tripView) });
  });
  app.post('/api/v1/trips', auth, async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim().slice(0, 120);
    const dest = String(b.destination || '').trim().slice(0, 80);
    if (!name || !dest) return fail(res, 422, 'name and destination are required.');
    if (await db.val('SELECT count(*) FROM trips WHERE owner_id = $1', [req.user.id]) >= 20) return fail(res, 422, 'Trip limit reached (20).');
    const t = await db.one('INSERT INTO trips (owner_id, sandbox, name, destination, starts_on) VALUES ($1,$2,$3,$4, now()::date) RETURNING *', [req.user.id, req.user.sandbox, name, dest]);
    res.status(201).json({ trip: tripView(t) });
  });
  app.get('/api/v1/trips/:tripId', auth, ownTrip, (req, res) => res.json({ trip: tripView(req.trip) }));

  app.get('/api/v1/trips/:tripId/receipts', auth, ownTrip, async (req, res) => {
    const rows = await db.all('SELECT * FROM receipts WHERE trip_id = $1 ORDER BY id', [req.trip.id]);
    res.json({ receipts: rows.map(receiptView) });
  });

  app.post('/api/v1/trips/:tripId/receipts', auth, ownTrip, async (req, res) => {
    const b = req.body || {};
    const merchant = String(b.merchant || '').trim().slice(0, 120);
    const amount = Number(b.amount);
    const category = CATEGORIES.includes(b.category) ? b.category : 'other';
    const currency = CURRENCIES.includes(b.currency) ? b.currency : 'GBP';
    if (!merchant) return fail(res, 422, 'merchant is required.');
    if (!Number.isFinite(amount) || amount <= 0 || amount > 100000) return fail(res, 422, 'amount must be a positive number.');
    if (await db.val('SELECT count(*) FROM receipts WHERE trip_id = $1', [req.trip.id]) >= 40) return fail(res, 422, 'Receipt limit reached for this trip.');
    const r = await db.one(`INSERT INTO receipts (trip_id, sandbox, merchant, category, amount, currency, note)
      VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING *`, [req.trip.id, req.user.sandbox, merchant, category, amount.toFixed(2), currency, String(b.note || '').slice(0, 400)]);
    res.status(201).json({ receipt: receiptView(r) });
  });

  // One receipt.
  // ⚠ VULNERABLE (BOLA): the trip is owner-checked by ownTrip, but the receipt
  //    is fetched by id only - it is never tied back to req.trip. (The sandbox
  //    filter only keeps students apart.)
  app.get('/api/v1/trips/:tripId/receipts/:receiptId', auth, ownTrip, async (req, res) => {
    const rid = toId(req.params.receiptId);
    const r = rid && await db.one(`SELECT r.*, u.full_name, u.job_title FROM receipts r
      JOIN trips t ON t.id = r.trip_id JOIN users u ON u.id = t.owner_id
      WHERE r.id = $1 AND r.sandbox = $2`, [rid, req.user.sandbox]);
    if (!r) return fail(res, 404, 'Receipt not found.', 'not_found');
    res.json({ receipt: receiptView(r) });
  });

  // Delete: scoped to the trip (correct).
  app.delete('/api/v1/trips/:tripId/receipts/:receiptId', auth, ownTrip, async (req, res) => {
    const rid = toId(req.params.receiptId);
    const r = rid && await db.one('DELETE FROM receipts WHERE id = $1 AND trip_id = $2 RETURNING id', [rid, req.trip.id]);
    if (!r) return fail(res, 404, 'Receipt not found.', 'not_found');
    res.status(204).end();
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/trips', '/trip']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
