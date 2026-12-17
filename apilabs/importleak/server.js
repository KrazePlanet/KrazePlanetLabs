'use strict';
const bcrypt = require('bcryptjs');
const fs = require('fs');
const path = require('path');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const RECEIPTS_DIR = process.env.RECEIPTS_DIR || path.join('/tmp', 'importleak-receipts');

(async () => {
  const lab = await createLab({ database: 'importleak' });
  const { app, db, tokens, bearer, fail } = lab;

  // Create receipts dir and seed files
  if (!fs.existsSync(RECEIPTS_DIR)) fs.mkdirSync(RECEIPTS_DIR, { recursive: true });
  if (!fs.existsSync(path.join(RECEIPTS_DIR, 'ORD-1001')))
    fs.writeFileSync(path.join(RECEIPTS_DIR, 'ORD-1001'), 'RECEIPT\nOrder: ORD-1001\nProduct: Widget Pro x2\nTotal: $99.98\nDate: 2026-11-15\nStatus: Shipped');
  if (!fs.existsSync(path.join(RECEIPTS_DIR, 'ORD-1002')))
    fs.writeFileSync(path.join(RECEIPTS_DIR, 'ORD-1002'), 'RECEIPT\nOrder: ORD-1002\nProduct: Widget Lite x5\nTotal: $99.95\nDate: 2026-11-20\nStatus: Delivered');

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT DEFAULT 'user',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS order_imports (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      order_ref TEXT NOT NULL,
      product TEXT,
      quantity INT,
      total NUMERIC(12,2),
      partner TEXT DEFAULT 'marketplace.example',
      imported_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS partner_orders (
      id INT PRIMARY KEY DEFAULT 1,
      order_list JSONB NOT NULL DEFAULT '[]'
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const h1 = await bcrypt.hash('aliceimp99', 10);
    const r1 = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', ['Alice Nwosu', 'alice@importleak.example', h1]);
    await db.query('INSERT INTO order_imports (owner_id,order_ref,product,quantity,total) VALUES ($1,$2,$3,$4,$5)', [r1.id, 'ORD-1001', 'Widget Pro', 2, 99.98]);
    await db.query('INSERT INTO order_imports (owner_id,order_ref,product,quantity,total) VALUES ($1,$2,$3,$4,$5)', [r1.id, 'ORD-1002', 'Widget Lite', 5, 99.95]);
    await db.query(`INSERT INTO partner_orders (id, order_list) VALUES (1, '[{"order_ref":"ORD-1003","product":"Widget Max","quantity":1,"total":199.99}]') ON CONFLICT DO NOTHING`);
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('order_imports_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  // ---- Mock marketplace partner API -------------------------------------------
  app.get('/partner/orders', async (req, res) => {
    const cfg = await db.one('SELECT order_list FROM partner_orders WHERE id=1');
    res.json({ orders: cfg ? cfg.order_list : [] });
  });

  app.post('/partner/orders/configure', async (req, res) => {
    const { orders } = req.body || {};
    if (!Array.isArray(orders)) return fail(res, 400, 'orders must be an array', 'validation');
    await db.query('UPDATE partner_orders SET order_list=$1 WHERE id=1', [JSON.stringify(orders)]);
    res.json({ ok: true, orders });
  });

  // ---- App endpoints -----------------------------------------------------------
  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email, password (8+) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const orders = await db.all('SELECT * FROM order_imports WHERE owner_id=$1 ORDER BY imported_at DESC', [req.claims.sub]);
    res.json({ orders });
  });

  app.post('/api/v1/orders/import', auth, async (req, res) => {
    const http = require('http');
    const partnerData = await new Promise((resolve, reject) => {
      http.get('http://localhost:3000/partner/orders', (r) => {
        let d = '';
        r.on('data', c => d += c);
        r.on('end', () => { try { resolve(JSON.parse(d)); } catch (e) { reject(e); } });
      }).on('error', reject);
    });

    let imported = 0;
    for (const o of (partnerData.orders || [])) {
      // Safe parameterized INSERT — order_ref stored without injection here
      await db.query(
        'INSERT INTO order_imports (owner_id,order_ref,product,quantity,total) VALUES ($1,$2,$3,$4,$5)',
        [req.claims.sub, o.order_ref, o.product || null, o.quantity || null, o.total || null]
      );
      imported++;
    }
    res.json({ imported });
  });

  // VULNERABLE: uses the stored order_ref from the partner as a filesystem path
  // WITHOUT validation. Path traversal: order_ref = '../../etc/passwd' reads that file.
  app.get('/api/v1/receipts/:importId', auth, async (req, res) => {
    const order = await db.one(
      'SELECT * FROM order_imports WHERE id=$1 AND owner_id=$2',
      [req.params.importId, req.claims.sub]
    );
    if (!order) return fail(res, 404, 'Order not found', 'not_found');

    // UNSAFE: order_ref from partner used directly as filename
    const receiptPath = path.join(RECEIPTS_DIR, order.order_ref);
    try {
      const content = fs.readFileSync(receiptPath, 'utf8');
      res.json({ order_ref: order.order_ref, receipt: content });
    } catch (e) {
      return fail(res, 404, `Receipt not found for order ${order.order_ref}`, 'not_found');
    }
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/orders', '/settings']);
  lab.listen();
})();
