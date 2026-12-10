'use strict';
// ============================================================
// Cartly - online electronics store (Mass Assignment, Medium)
//
// You shop with store credit. New accounts get a small credit balance to try a
// purchase; real money top-ups are "coming soon", so you can only afford the
// cheap items. The flagship laptop costs far more than your credit.
//
// The cart sends each line as {product_id, quantity}, and the server looks up the
// real price from its own catalog. But when it writes each line into order_items
// it auto-binds every key of the line object that matches a column ("mass
// assignment") - and order_items has a `price` column. So the client can send its
// own price and the server charges that instead of the catalog price.
//
//   POST /api/v1/checkout {"items":[{"product_id":3,"quantity":1,"price":1}]}
//      -> the $1,299 laptop is charged as $1, order succeeds within your credit
//
// Fix: price must ALWAYS come from the server catalog, never from the request.
// Build the order line from an allow-list (product_id, quantity) and compute the
// price server-side.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Product catalog (static reference data). Prices here are the "real" prices.
const PRODUCTS = [
  { id: 1, name: 'Cartly USB-C Cable (2m)', price: 12.0, tag: 'Accessories', blurb: 'Braided 100W charge + data cable.' },
  { id: 2, name: 'Cartly Wireless Earbuds', price: 39.0, tag: 'Audio', blurb: 'Noise-isolating, 24h battery case.' },
  { id: 3, name: 'Aurora Pro 14" Laptop', price: 1299.0, tag: 'Computers', blurb: 'Flagship ultrabook. The one everyone wants.' },
  { id: 4, name: 'Cartly 4K Webcam', price: 79.0, tag: 'Video', blurb: 'Sharp 4K with auto-framing.' },
  { id: 5, name: 'Aurora Mechanical Keyboard', price: 119.0, tag: 'Computers', blurb: 'Hot-swap switches, aluminum frame.' },
];
const START_CREDIT = 50.0;

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    store_credit NUMERIC(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    reference VARCHAR(24) NOT NULL,
    total NUMERIC(10,2) NOT NULL,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS order_items (
    id SERIAL PRIMARY KEY,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price NUMERIC(10,2) NOT NULL DEFAULT 0
  )`);
}

const userView = (u) => ({ id: u.id, name: u.name, email: u.email, store_credit: Number(u.store_credit) });
const clampQty = (q) => Math.max(1, Math.min(10, Number.parseInt(q, 10) || 1));

(async () => {
  const lab = await createLab({
    database: 'cartly',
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
    const u = await db.one('INSERT INTO users (name, email, password_hash, store_credit) VALUES ($1,$2,$3,$4) RETURNING *',
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10), START_CREDIT]);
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
  app.get('/api/v1/products', (req, res) => res.json({ products: PRODUCTS }));

  // Place an order. The cart is supposed to send only {product_id, quantity} per line.
  app.post('/api/v1/checkout', auth, async (req, res) => {
    const items = (req.body || {}).items;
    if (!Array.isArray(items) || !items.length) return fail(res, 422, 'Your cart is empty.');
    const cols = await db.columns('order_items');
    const lines = [];
    let total = 0;
    for (const item of items) {
      if (!item || typeof item !== 'object') continue;
      const pid = Number.parseInt(item.product_id, 10);
      const p = PRODUCTS.find((x) => x.id === pid);
      if (!p) return fail(res, 422, `Unknown product in cart: ${item.product_id}`);

      // Build the order line, starting from the server catalog.
      const line = { product_id: pid, name: p.name, quantity: clampQty(item.quantity), price: p.price };
      // ⚠ VULNERABLE (mass assignment): merge every field of the client line
      //    whose key matches an order_items column. `price` is a column, so the
      //    client's own price silently overwrites the catalog price above.
      //    A correct checkout would ONLY read product_id + quantity here and keep
      //    the catalog price.
      for (const [k, v] of Object.entries(item)) {
        if (!cols.includes(k) || v === null || typeof v === 'object') continue;
        if (k === 'id' || k === 'order_id' || k === 'name') continue;
        line[k] = v;
      }
      line.quantity = clampQty(line.quantity);
      line.price = Number(line.price);
      if (!Number.isFinite(line.price)) return fail(res, 422, 'Invalid price for a cart line.');
      total += line.price * line.quantity;
      lines.push(line);
    }
    if (!lines.length) return fail(res, 422, 'Your cart is empty.');
    total = Math.round(total * 100) / 100;
    if (total < 0) return fail(res, 422, 'Invalid order total.');

    const ref = `CT-${crypto.randomBytes(3).toString('hex').toUpperCase()}`;
    let credit;
    try {
      credit = await db.tx(async (c) => {
        const paid = (await c.query('UPDATE users SET store_credit = store_credit - $1 WHERE id = $2 AND store_credit >= $1 RETURNING store_credit',
          [total, req.user.id])).rows[0];
        if (!paid) return null;
        const oid = (await c.query('INSERT INTO orders (user_id, reference, total) VALUES ($1,$2,$3) RETURNING id', [req.user.id, ref, total])).rows[0].id;
        for (const l of lines) {
          await c.query('INSERT INTO order_items (order_id, product_id, name, quantity, price) VALUES ($1,$2,$3,$4,$5)',
            [oid, l.product_id, l.name, l.quantity, l.price]);
        }
        return Number(paid.store_credit);
      });
    } catch (e) {
      return fail(res, 422, 'Invalid price for a cart line.');
    }
    if (credit === null) return fail(res, 402, 'Not enough store credit for this order. Real-money top-ups are coming soon.', 'payment_required');
    res.status(201).json({
      ok: true,
      order: { reference: ref, total, items: lines.map((l) => ({ name: l.name, quantity: l.quantity, price: l.price })) },
      store_credit: credit,
    });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const orders = await db.all('SELECT id, reference, total, created_at FROM orders WHERE user_id = $1 ORDER BY id DESC LIMIT 20', [req.user.id]);
    for (const o of orders) o.items = await db.all('SELECT name, quantity, price FROM order_items WHERE order_id = $1 ORDER BY id', [o.id]);
    res.json({ orders });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/shop', '/orders']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
