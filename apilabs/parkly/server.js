'use strict';
// ============================================================
// Parkly - parking wallet app (Mass Assignment, Easy)
//
// You pay for parking from a prepaid wallet. New accounts get a small promo
// credit; you are supposed to add money with a card to park for longer.
//
// The account settings form only sends {display_name, vehicle_plate, phone}, but
// PUT /api/v1/account builds the update straight from the JSON body ("auto-
// binding"): every key that matches a column of the accounts table is saved,
// including wallet_balance. So a user can set their own balance to any amount.
//
//   PUT /api/v1/account {"wallet_balance": 100000}  -> balance overwritten
//   POST /api/v1/sessions {"zone_id":4,"hours":12}  -> park for free, forever
//
// Fix: build the update from an allow-list (display_name, vehicle_plate, phone).
// wallet_balance only ever changes through a real top-up or a parking charge.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Parking zones with hourly rates (static reference data).
const ZONES = [
  { id: 1, name: 'Downtown Street Parking', code: 'DT-01', rate: 3.5 },
  { id: 2, name: 'Riverside Lot', code: 'RS-04', rate: 2.0 },
  { id: 3, name: 'Central Garage', code: 'CG-12', rate: 4.25 },
  { id: 4, name: 'Airport Long-Stay', code: 'AP-09', rate: 6.0 },
];
const START_CREDIT = 5.0;

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS accounts (
    id SERIAL PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    vehicle_plate VARCHAR(20) DEFAULT '',
    phone VARCHAR(40) DEFAULT '',
    wallet_balance NUMERIC(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS ledger (
    id SERIAL PRIMARY KEY,
    account_id INT NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
    label VARCHAR(120) NOT NULL,
    amount NUMERIC(10,2) NOT NULL,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS sessions_log (
    id SERIAL PRIMARY KEY,
    account_id INT NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
    zone VARCHAR(80) NOT NULL,
    hours INT NOT NULL,
    cost NUMERIC(10,2) NOT NULL,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
}

const accountView = (u) => ({
  id: u.id, display_name: u.display_name, email: u.email,
  vehicle_plate: u.vehicle_plate, phone: u.phone, wallet_balance: Number(u.wallet_balance),
});

(async () => {
  const lab = await createLab({
    database: 'parkly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM accounts WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), account: accountView(u) });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.display_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM accounts WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    // Signup uses an allow-list + a fixed promo credit - the bug is in the account update.
    const u = await db.one(
      'INSERT INTO accounts (display_name, email, password_hash, vehicle_plate, wallet_balance) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10), String(b.vehicle_plate || '').trim().toUpperCase().slice(0, 20), START_CREDIT]);
    await db.query('INSERT INTO ledger (account_id, label, amount) VALUES ($1,$2,$3)', [u.id, 'Welcome promo credit', START_CREDIT]);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM accounts WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v1/account', auth, (req, res) => res.json({ account: accountView(req.user) }));

  // Update the account from the request body: every field that is a column is saved.
  // ⚠ VULNERABLE (mass assignment): wallet_balance is a column too, so the body can set it.
  //    A correct update would only touch display_name, vehicle_plate and phone.
  async function updateAccount(req, res) {
    const input = req.body && typeof req.body === 'object' ? req.body : {};
    const cols = await db.columns('accounts');
    const skip = ['id', 'email', 'password', 'password_hash', 'created_at'];
    const sets = [];
    const vals = [];
    for (const [k, v] of Object.entries(input)) {
      if (skip.includes(k) || !cols.includes(k) || v === null || typeof v === 'object') continue;
      vals.push(v);
      sets.push(`"${k}" = $${vals.length}`);
    }
    if (sets.length) {
      vals.push(req.user.id);
      try {
        await db.query(`UPDATE accounts SET ${sets.join(', ')} WHERE id = $${vals.length}`, vals);
      } catch (e) {
        return fail(res, 422, 'One of the fields has an invalid value.');
      }
    }
    res.json({ account: accountView(await db.one('SELECT * FROM accounts WHERE id = $1', [req.user.id])) });
  }
  app.put('/api/v1/account', auth, updateAccount);
  app.patch('/api/v1/account', auth, updateAccount);

  app.get('/api/v1/wallet', auth, async (req, res) => {
    const ledger = await db.all('SELECT label, amount, created_at FROM ledger WHERE account_id = $1 ORDER BY id DESC LIMIT 20', [req.user.id]);
    res.json({ wallet_balance: Number(req.user.wallet_balance), ledger });
  });

  app.get('/api/v1/zones', auth, (req, res) => res.json({ zones: ZONES }));

  app.post('/api/v1/sessions', auth, async (req, res) => {
    const b = req.body || {};
    const zone = ZONES.find((z) => z.id === Number.parseInt(b.zone_id, 10));
    const hours = Number.parseInt(b.hours, 10);
    if (!zone || !(hours >= 1 && hours <= 72)) return fail(res, 422, 'Pick a zone and 1-72 hours.');
    const cost = Math.round(zone.rate * hours * 100) / 100;
    // Charge atomically: only if the balance covers it.
    const charged = await db.one('UPDATE accounts SET wallet_balance = wallet_balance - $1 WHERE id = $2 AND wallet_balance >= $1 RETURNING wallet_balance', [cost, req.user.id]);
    if (!charged) return fail(res, 402, 'Insufficient wallet balance. Add money to your wallet to start this session.', 'payment_required');
    await db.query('INSERT INTO ledger (account_id, label, amount) VALUES ($1,$2,$3)', [req.user.id, `Parking · ${zone.name} · ${hours}h`, -cost]);
    await db.query('INSERT INTO sessions_log (account_id, zone, hours, cost) VALUES ($1,$2,$3,$4)', [req.user.id, zone.name, hours, cost]);
    res.status(201).json({ ok: true, charged: cost, wallet_balance: Number(charged.wallet_balance), ticket: `${zone.code.slice(0, 2)}-${crypto.randomInt(1000, 10000)}` });
  });

  app.get('/api/v1/sessions', auth, async (req, res) => {
    res.json({ sessions: await db.all('SELECT zone, hours, cost, created_at FROM sessions_log WHERE account_id = $1 ORDER BY id DESC LIMIT 20', [req.user.id]) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/app', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
