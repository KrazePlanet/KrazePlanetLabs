'use strict';
// ============================================================
// Feastly - food delivery ordering app (Mass Assignment, Medium)
//
// You order food and pay from a small wallet balance. Promo codes can apply a
// discount, but only Feastly's own promo engine is allowed to set one - the
// checkout form just sends the items and, optionally, a promo code string.
//
// But POST /api/v1/orders builds the order row by auto-binding every key of the
// request body that matches an orders column ("mass assignment"), and orders has
// a `discount_percent` column. So the client can send its own discount and knock
// any amount off the bill - including 100%.
//
//   POST /api/v1/orders {"items":[{"item_id":5,"quantity":1}],"discount_percent":100}
//      -> total becomes $0.00, order placed for free
//
// Fix: discount_percent must be derived server-side from a validated promo code,
// never read from the request body. Build the order from an allow-list
// (items, promo_code, address) and compute the discount yourself.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Menu (static reference data).
const MENU = [
  { id: 1, name: 'Margherita Pizza', price: 11.5, kitchen: 'Napoli Corner', emoji: '🍕' },
  { id: 2, name: 'Double Cheeseburger', price: 9.0, kitchen: 'Grill House', emoji: '🍔' },
  { id: 3, name: 'Chicken Katsu Bowl', price: 10.75, kitchen: 'Rice & Roll', emoji: '🍱' },
  { id: 4, name: 'Falafel Wrap', price: 7.25, kitchen: 'Green Pita', emoji: '🌯' },
  { id: 5, name: 'Family Feast Platter', price: 34.0, kitchen: 'Grill House', emoji: '🍗' },
  { id: 6, name: 'Mango Lassi', price: 3.5, kitchen: 'Rice & Roll', emoji: '🥭' },
];
// The ONLY valid promo code and its real discount (server-controlled).
const PROMOS = { WELCOME5: 5 }; // 5% off, first order
const START_WALLET = 25.0;

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    wallet NUMERIC(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    reference VARCHAR(24) NOT NULL,
    subtotal NUMERIC(10,2) NOT NULL,
    discount_percent INT NOT NULL DEFAULT 0,
    total NUMERIC(10,2) NOT NULL,
    promo_code VARCHAR(40) DEFAULT '',
    address VARCHAR(190) DEFAULT '',
    items_json JSONB NOT NULL DEFAULT '[]',
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
}

const userView = (u) => ({ id: u.id, name: u.name, email: u.email, wallet: Number(u.wallet) });

(async () => {
  const lab = await createLab({
    database: 'feastly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: userView(u) });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (name, email, password_hash, wallet) VALUES ($1,$2,$3,$4) RETURNING *',
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10), START_WALLET]);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: userView(req.user) }));
  app.get('/api/v1/menu', (req, res) => res.json({ menu: MENU }));

  // Place a food order. The checkout is supposed to send only items + an optional promo_code.
  app.post('/api/v1/orders', auth, async (req, res) => {
    const input = req.body && typeof req.body === 'object' ? req.body : {};
    const items = input.items;
    if (!Array.isArray(items) || !items.length) return fail(res, 422, 'Your basket is empty.');

    let subtotal = 0;
    const lines = [];
    for (const item of items) {
      if (!item || typeof item !== 'object') continue;
      const m = MENU.find((x) => x.id === Number.parseInt(item.item_id, 10));
      if (!m) return fail(res, 422, `Unknown menu item: ${item.item_id}`);
      const qty = Math.max(1, Math.min(20, Number.parseInt(item.quantity, 10) || 1));
      subtotal += m.price * qty;
      lines.push({ name: m.name, quantity: qty, price: m.price });
    }
    if (!lines.length) return fail(res, 422, 'Your basket is empty.');
    subtotal = Math.round(subtotal * 100) / 100;

    // Validate the promo code server-side (this part is correct).
    const promo = String(input.promo_code || '').trim().toUpperCase();
    const validDiscount = PROMOS[promo] || 0;

    // Build the order row from the request body.
    const cols = await db.columns('orders');
    const row = {
      user_id: req.user.id,
      reference: `FS-${crypto.randomBytes(3).toString('hex').toUpperCase()}`,
      subtotal,
      discount_percent: validDiscount, // server-computed value...
      promo_code: validDiscount ? promo : '',
      address: '',
      items_json: JSON.stringify(lines),
    };
    // ⚠ VULNERABLE (mass assignment): merge every body key that matches a column.
    //    `discount_percent` is a column, so the client's own value overwrites the
    //    validated discount above. A correct checkout would NEVER read
    //    discount_percent from the body - it should only trust the promo lookup.
    for (const [k, v] of Object.entries(input)) {
      if (!cols.includes(k) || v === null || typeof v === 'object') continue;
      if (['id', 'user_id', 'reference', 'subtotal', 'total', 'items_json', 'created_at'].includes(k)) continue;
      row[k] = v;
    }
    const disc = Math.max(0, Math.min(100, Number.parseInt(row.discount_percent, 10) || 0));
    row.discount_percent = disc;
    const total = Math.round(subtotal * (1 - disc / 100) * 100) / 100;

    let wallet;
    try {
      wallet = await db.tx(async (c) => {
        const paid = (await c.query('UPDATE users SET wallet = wallet - $1 WHERE id = $2 AND wallet >= $1 RETURNING wallet', [total, req.user.id])).rows[0];
        if (!paid) return null;
        await c.query(`INSERT INTO orders (user_id, reference, subtotal, discount_percent, total, promo_code, address, items_json)
                       VALUES ($1,$2,$3,$4,$5,$6,$7,$8)`,
        [row.user_id, row.reference, row.subtotal, row.discount_percent, total, String(row.promo_code).slice(0, 40), String(row.address).slice(0, 190), row.items_json]);
        return Number(paid.wallet);
      });
    } catch (e) {
      return fail(res, 422, 'One of the fields has an invalid value.');
    }
    if (wallet === null) return fail(res, 402, 'Not enough wallet balance for this order.', 'payment_required');
    res.status(201).json({
      ok: true,
      order: { reference: row.reference, subtotal, discount_percent: disc, total, items: lines },
      wallet,
    });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const rows = await db.all(`SELECT reference, subtotal, discount_percent, total, promo_code, items_json AS items, created_at
                               FROM orders WHERE user_id = $1 ORDER BY id DESC LIMIT 20`, [req.user.id]);
    res.json({ orders: rows });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/order', '/orders']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
