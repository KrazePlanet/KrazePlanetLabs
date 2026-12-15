'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const RENDER_COST = 0.08;
const INITIAL_CREDITS = 10.00;

(async () => {
  const lab = await createLab({
    database: 'renderfly',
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
    CREATE TABLE IF NOT EXISTS settings (
      key TEXT PRIMARY KEY,
      value TEXT NOT NULL
    );
    CREATE TABLE IF NOT EXISTS invoices (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      invoice_number TEXT UNIQUE NOT NULL,
      client_name TEXT NOT NULL,
      amount NUMERIC(12,2) NOT NULL,
      description TEXT,
      status TEXT DEFAULT 'unpaid',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS renders (
      id BIGSERIAL PRIMARY KEY,
      invoice_id BIGINT REFERENCES invoices(id),
      user_id BIGINT REFERENCES users(id),
      cost NUMERIC(10,4) DEFAULT 0.08,
      rendered_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  await db.query('INSERT INTO settings (key,value) VALUES ($1,$2) ON CONFLICT DO NOTHING', ['credit_balance', String(INITIAL_CREDITS)]);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEED_USERS = [
      { name: 'Fatima Al-Hassan', email: 'fatima.alhassan@renderfly.example', password: 'Invoice$2024' },
      { name: 'Leon Park', email: 'leon.park@renderfly.example', password: 'Render!99' },
    ];
    for (const u of SEED_USERS) {
      const hash = await bcrypt.hash(u.password, 10);
      const row = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      const invs = [
        { number: 'INV-' + (1000 + row.id * 10), client: 'Brightfield Media Ltd', amount: 3400.00, description: 'Web development services — Q3 2024', status: 'unpaid' },
        { number: 'INV-' + (1001 + row.id * 10), client: 'Nexgen Solutions', amount: 1250.00, description: 'Monthly retainer — October 2024', status: 'paid' },
        { number: 'INV-' + (1002 + row.id * 10), client: 'Acme Corp', amount: 7800.00, description: 'Brand strategy workshop + deliverables', status: 'unpaid' },
      ];
      for (const inv of invs) {
        await db.query('INSERT INTO invoices (user_id,invoice_number,client_name,amount,description,status) VALUES ($1,$2,$3,$4,$5,$6)',
          [row.id, inv.number, inv.client, inv.amount, inv.description, inv.status]);
      }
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

  app.get('/api/v1/invoices', auth, async (req, res) => {
    const invoices = await db.all('SELECT * FROM invoices WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ invoices });
  });

  app.post('/api/v1/invoices', auth, async (req, res) => {
    const { client_name, amount, description } = req.body || {};
    if (!client_name || !amount) return fail(res, 400, 'client_name and amount required', 'validation');
    const num = 'INV-' + Date.now();
    const inv = await db.one('INSERT INTO invoices (user_id,invoice_number,client_name,amount,description) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [req.claims.sub, num, client_name, amount, description || null]);
    res.status(201).json({ invoice: inv });
  });

  app.get('/api/v1/invoices/:id', auth, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    res.json({ invoice: inv });
  });

  // VULNERABLE: no rate limit — each call deducts £0.08 from shared credit pool
  app.post('/api/v1/invoices/:id/render', auth, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    const creditStr = await db.val("SELECT value FROM settings WHERE key='credit_balance'");
    const balance = Number(creditStr);
    if (balance < RENDER_COST) return fail(res, 402, 'Credit balance exhausted. Please top up.', 'insufficient_credits');
    const newBalance = Math.max(0, +(balance - RENDER_COST).toFixed(4));
    await db.query("UPDATE settings SET value=$1 WHERE key='credit_balance'", [String(newBalance)]);
    await db.query('INSERT INTO renders (invoice_id,user_id,cost) VALUES ($1,$2,$3)', [inv.id, req.claims.sub, RENDER_COST]);
    res.json({ ok: true, pdf_url: '/api/v1/invoices/' + inv.id + '/pdf', render_id: 'RFY-' + Date.now(), cost: RENDER_COST, credits_remaining: newBalance });
  });

  app.get('/api/v1/invoices/:id/pdf', auth, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    const renders = await db.val('SELECT COUNT(*) FROM renders WHERE invoice_id=$1', [inv.id]);
    if (Number(renders) === 0) return fail(res, 404, 'No rendered PDF found. Call /render first.', 'not_found');
    res.json({ invoice: inv, pdf_meta: { pages: 1, size_kb: 48, rendered_at: new Date() } });
  });

  app.get('/api/v1/credits', auth, async (req, res) => {
    const balance = await db.val("SELECT value FROM settings WHERE key='credit_balance'");
    const totalRenders = await db.val('SELECT COUNT(*) FROM renders');
    const totalSpend = await db.val('SELECT COALESCE(SUM(cost),0) FROM renders');
    res.json({ credit_balance: Number(balance), total_renders: Number(totalRenders), total_spend: Number(totalSpend), cost_per_render: RENDER_COST });
  });
  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/invoices', '/credits', '/settings']);
  lab.listen();
})();



