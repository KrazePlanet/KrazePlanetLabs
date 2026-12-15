'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'webhookr',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS stores (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      webhook_url TEXT,
      secret_key TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS orders (
      id BIGSERIAL PRIMARY KEY,
      store_id BIGINT REFERENCES stores(id),
      customer_email TEXT,
      product TEXT,
      amount NUMERIC(10,2),
      status TEXT DEFAULT 'pending',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS webhook_deliveries (
      id BIGSERIAL PRIMARY KEY,
      store_id BIGINT REFERENCES stores(id),
      order_id BIGINT REFERENCES orders(id),
      target_url TEXT,
      status TEXT,
      response_code INTEGER,
      error_code TEXT,
      response_time_ms INTEGER,
      delivered_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Brennan', email: 'alice@webhookr.example', password: 'alicewh99' },
      { name: 'Bob Tanaka', email: 'bob@webhookr.example', password: 'bobwh88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query("INSERT INTO stores (owner_id,name,webhook_url,secret_key) VALUES ($1,$2,$3,$4)", [r.id, u.name + "'s Store", null, 'whsec_' + Math.random().toString(36).slice(2, 18)]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('stores_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  // VULNERABLE: fires to any URL including internal services / metadata endpoint
  async function fireWebhook(store, order) {
    if (!store.webhook_url) return null;
    const payload = JSON.stringify({
      event: 'order.created',
      store_id: store.id,
      order: { id: order.id, product: order.product, amount: order.amount, customer_email: order.customer_email, status: order.status },
      timestamp: new Date().toISOString(),
    });
    const start = Date.now();
    let status = 'failed', responseCode = null, errorCode = null;
    try {
      const ctrl = new AbortController();
      const timer = setTimeout(() => ctrl.abort(), 5000);
      const r = await fetch(store.webhook_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Webhookr-Signature': store.secret_key },
        body: payload,
        signal: ctrl.signal,
      });
      clearTimeout(timer);
      responseCode = r.status;
      status = r.ok ? 'delivered' : 'failed';
    } catch (err) {
      const causeCode = (err.cause && err.cause.code) || '';
      const causeMsg = (err.cause && err.cause.message) || '';
      const msg = String(err.message || '') + causeCode + causeMsg;
      if (causeCode === 'ECONNREFUSED' || msg.includes('ECONNREFUSED') || msg.includes('connection refused')) errorCode = 'ECONNREFUSED';
      else if (causeCode === 'ENOTFOUND' || msg.includes('ENOTFOUND') || msg.includes('getaddrinfo')) errorCode = 'ENOTFOUND';
      else if (msg.includes('abort') || causeCode === 'ETIMEDOUT' || msg.includes('ETIMEDOUT') || msg.includes('timeout')) errorCode = 'ETIMEDOUT';
      else errorCode = 'ERROR';
      status = 'failed';
    }
    const ms = Date.now() - start;
    const d = await db.one('INSERT INTO webhook_deliveries (store_id,order_id,target_url,status,response_code,error_code,response_time_ms) VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING *',
      [store.id, order.id, store.webhook_url, status, responseCode, errorCode, ms]);
    return d;
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,created_at', [name, email, hash]);
    const store = await db.one("INSERT INTO stores (owner_id,name,secret_key) VALUES ($1,$2,$3) RETURNING *", [u.id, name + "'s Store", 'whsec_' + Math.random().toString(36).slice(2, 18)]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email }, store });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/store', auth, async (req, res) => {
    const store = await db.one('SELECT * FROM stores WHERE owner_id=$1', [req.claims.sub]);
    res.json({ store });
  });

  app.put('/api/v1/store/webhook', auth, async (req, res) => {
    const { webhook_url } = req.body || {};
    if (!webhook_url) return fail(res, 400, 'webhook_url required', 'validation');
    const store = await db.one('UPDATE stores SET webhook_url=$1 WHERE owner_id=$2 RETURNING *', [webhook_url, req.claims.sub]);
    res.json({ store });
  });

  app.post('/api/v1/orders', auth, async (req, res) => {
    const { product, amount, customer_email } = req.body || {};
    if (!product || !amount) return fail(res, 400, 'product and amount required', 'validation');
    const store = await db.one('SELECT * FROM stores WHERE owner_id=$1', [req.claims.sub]);
    if (!store) return fail(res, 404, 'Store not found', 'not_found');
    const order = await db.one('INSERT INTO orders (store_id,customer_email,product,amount) VALUES ($1,$2,$3,$4) RETURNING *',
      [store.id, customer_email || 'customer@example.com', product, amount]);
    const delivery = await fireWebhook(store, order);
    res.status(201).json({ order, webhook_delivery: delivery });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const store = await db.one('SELECT id FROM stores WHERE owner_id=$1', [req.claims.sub]);
    const orders = await db.all('SELECT * FROM orders WHERE store_id=$1 ORDER BY created_at DESC', [store.id]);
    res.json({ orders });
  });

  app.get('/api/v1/deliveries', auth, async (req, res) => {
    const store = await db.one('SELECT id FROM stores WHERE owner_id=$1', [req.claims.sub]);
    const deliveries = await db.all('SELECT * FROM webhook_deliveries WHERE store_id=$1 ORDER BY delivered_at DESC LIMIT 50', [store.id]);
    res.json({ deliveries });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/dashboard', '/settings']);
  lab.listen();
})();
