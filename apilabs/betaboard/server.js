'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'betaboard',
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
    CREATE TABLE IF NOT EXISTS invoices (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      client_name TEXT NOT NULL,
      amount NUMERIC(12,2) NOT NULL,
      status TEXT DEFAULT 'draft',
      card_last4 TEXT,
      payment_processor_ref TEXT,
      cost_note TEXT,
      due_date DATE,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Volkov', email: 'alice@betaboard.example', password: 'alicebeta99' },
      { name: 'Bob Mensah', email: 'bob@betaboard.example', password: 'bobbeta88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query('INSERT INTO invoices (owner_id,client_name,amount,status,card_last4,payment_processor_ref,cost_note,due_date) VALUES ($1,$2,$3,$4,$5,$6,$7,$8)',
        [r.id, 'Globex Corp', 4800.00, 'paid', '4242', 'pi_3OAbc1234XYZ', 'Cost: $1200 margin: 75%', '2026-11-30']);
      await db.query('INSERT INTO invoices (owner_id,client_name,amount,status,card_last4,payment_processor_ref,cost_note,due_date) VALUES ($1,$2,$3,$4,$5,$6,$7,$8)',
        [r.id, 'Initech LLC', 2250.00, 'sent', null, null, 'Cost: $900 margin: 60%', '2026-12-31']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('invoices_id_seq', 1000, false)");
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

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,created_at', [name, email, hash]);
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
    const u = await db.one('SELECT id,name,email,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  // SECURE: v1 invoice endpoints — BOLA enforced, sensitive fields omitted
  app.get('/api/v1/invoices', auth, async (req, res) => {
    const invoices = await db.all('SELECT id,client_name,amount,status,due_date,created_at FROM invoices WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ invoices });
  });

  app.get('/api/v1/invoices/:id', auth, async (req, res) => {
    const inv = await db.one('SELECT id,client_name,amount,status,due_date,created_at FROM invoices WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    res.json({ invoice: inv });
  });

  // VULNERABLE: beta endpoint — no BOLA check, returns ALL invoices regardless of owner,
  // and leaks card_last4, payment_processor_ref, cost_note (fields stripped from v1 for PCI compliance)
  app.get('/api/beta/invoices', auth, async (req, res) => {
    const invoices = await db.all('SELECT * FROM invoices ORDER BY created_at DESC');
    res.json({ invoices });
  });

  app.get('/api/beta/invoices/:id', auth, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1', [req.params.id]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    res.json({ invoice: inv });
  });

  app.post('/api/v1/invoices', auth, async (req, res) => {
    const { client_name, amount, due_date } = req.body || {};
    if (!client_name || !amount) return fail(res, 400, 'client_name and amount required', 'validation');
    const inv = await db.one('INSERT INTO invoices (owner_id,client_name,amount,due_date) VALUES ($1,$2,$3,$4) RETURNING id,client_name,amount,status,due_date,created_at',
      [req.claims.sub, client_name, amount, due_date || null]);
    res.status(201).json({ invoice: inv });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/invoices', '/settings']);
  lab.listen();
})();
