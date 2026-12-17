'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({ database: 'payhook' });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT DEFAULT 'user',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS payments (
      id BIGSERIAL PRIMARY KEY,
      payment_id TEXT NOT NULL,
      amount NUMERIC(12,2) NOT NULL,
      currency TEXT DEFAULT 'USD',
      customer_name TEXT,
      customer_email TEXT,
      status TEXT DEFAULT 'completed',
      received_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const h1 = await bcrypt.hash('alicepay99', 10);
    const h2 = await bcrypt.hash('bobpay88', 10);
    const r1 = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', ['Alice Okafor', 'alice@payhook.example', h1, 'admin']);
    const r2 = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', ['Bob Larsson', 'bob@payhook.example', h2]);
    // Seed some clean payment records
    await db.query("INSERT INTO payments (payment_id,amount,currency,customer_name,customer_email,status) VALUES ('pay_abc123',149.99,'USD','Globex Corp','billing@globex.example','completed'),('pay_def456',79.00,'EUR','Acme Ltd','payments@acme.example','completed')");
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('payments_id_seq', 1000, false)");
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

  // VULNERABLE: webhook receiver — no HMAC signature verification.
  // customer_name is stored raw from the webhook body and later rendered as innerHTML.
  app.post('/webhooks/payment', async (req, res) => {
    const { payment_id, amount, currency, customer_name, customer_email, status } = req.body || {};
    if (!payment_id || amount == null) return fail(res, 400, 'payment_id and amount required', 'validation');
    // No signature check — any caller can POST here.
    // customer_name is stored without sanitization.
    await db.query(
      'INSERT INTO payments (payment_id,amount,currency,customer_name,customer_email,status) VALUES ($1,$2,$3,$4,$5,$6)',
      [payment_id, amount, currency || 'USD', customer_name || 'Unknown', customer_email || null, status || 'completed']
    );
    res.status(201).json({ ok: true, received: true });
  });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email, password (8+) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/payments', auth, async (req, res) => {
    const payments = await db.all('SELECT * FROM payments ORDER BY received_at DESC LIMIT 50');
    res.json({ payments });
  });

  app.get('/api/v1/payments/stats', auth, async (req, res) => {
    const total = await db.val('SELECT SUM(amount) FROM payments');
    const count = await db.val('SELECT COUNT(*) FROM payments');
    res.json({ total_revenue: total || 0, payment_count: count });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/dashboard', '/settings']);
  lab.listen();
})();
