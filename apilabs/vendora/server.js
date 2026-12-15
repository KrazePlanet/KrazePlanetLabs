'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'vendora',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'vendor',
      company TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS invoices (
      id BIGSERIAL PRIMARY KEY,
      vendor_id BIGINT REFERENCES users(id),
      invoice_number TEXT UNIQUE NOT NULL,
      amount NUMERIC(12,2) NOT NULL,
      description TEXT,
      status TEXT DEFAULT 'pending',
      approved_by BIGINT REFERENCES users(id),
      approved_at TIMESTAMPTZ,
      submitted_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS approval_log (
      id BIGSERIAL PRIMARY KEY,
      invoice_id BIGINT REFERENCES invoices(id),
      actor_id BIGINT REFERENCES users(id),
      action TEXT NOT NULL,
      note TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Finance Admin', email: 'finance@vendora.example', password: 'Finance@Secure24', role: 'finance', company: 'Acme Corp' },
      { name: 'Apex Supplies Ltd', email: 'billing@apex-supplies.example', password: 'apex2024vendor', role: 'vendor', company: 'Apex Supplies Ltd' },
      { name: 'Meridian Tech', email: 'accounts@meridian-tech.example', password: 'meridian99', role: 'vendor', company: 'Meridian Tech' },
      { name: 'Bluewave Services', email: 'invoice@bluewave-services.example', password: 'bluewave77', role: 'vendor', company: 'Bluewave Services' },
    ];
    const ids = [];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role,company) VALUES ($1,$2,$3,$4,$5) RETURNING id', [u.name, u.email, hash, u.role, u.company]);
      ids.push(r.id);
    }
    const INVOICES = [
      { vendor: 1, num: 'INV-APX-2024-001', amount: 12400.00, desc: 'Office supplies Q3 2024', status: 'pending' },
      { vendor: 1, num: 'INV-APX-2024-002', amount: 8750.50, desc: 'Cleaning services — October', status: 'approved' },
      { vendor: 2, num: 'INV-MRD-2024-001', amount: 45000.00, desc: 'Software licences annual renewal', status: 'pending' },
      { vendor: 2, num: 'INV-MRD-2024-002', amount: 3200.00, desc: 'Support contract — Q4', status: 'pending' },
      { vendor: 3, num: 'INV-BWS-2024-001', amount: 22100.00, desc: 'Consulting services September', status: 'pending' },
      { vendor: 3, num: 'INV-BWS-2024-002', amount: 9800.00, desc: 'Staff training programme', status: 'approved' },
    ];
    for (const inv of INVOICES) {
      const approvedBy = inv.status === 'approved' ? ids[0] : null;
      await db.query('INSERT INTO invoices (vendor_id,invoice_number,amount,description,status,approved_by,approved_at) VALUES ($1,$2,$3,$4,$5,$6,$7)',
        [ids[inv.vendor], inv.num, inv.amount, inv.desc, inv.status, approvedBy, approvedBy ? new Date() : null]);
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

  function financeOnly(req, res, next) {
    if (req.claims.role !== 'finance') return fail(res, 403, 'Finance team access required', 'forbidden');
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password, company } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash,role,company) VALUES ($1,$2,$3,$4,$5) RETURNING id,name,email,role,company,created_at', [name, email, hash, 'vendor', company || null]);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role, company: u.company } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,company,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/invoices', auth, async (req, res) => {
    const isFinance = req.claims.role === 'finance';
    const invoices = isFinance
      ? await db.all('SELECT i.*,u.name AS vendor_name,u.company FROM invoices i LEFT JOIN users u ON u.id=i.vendor_id ORDER BY i.submitted_at DESC', [])
      : await db.all('SELECT i.*,u.name AS vendor_name,u.company FROM invoices i LEFT JOIN users u ON u.id=i.vendor_id WHERE i.vendor_id=$1 ORDER BY i.submitted_at DESC', [req.claims.sub]);
    res.json({ invoices });
  });

  app.post('/api/v1/invoices', auth, async (req, res) => {
    const { amount, description } = req.body || {};
    if (!amount) return fail(res, 400, 'amount required', 'validation');
    const num = 'INV-' + Date.now();
    const inv = await db.one('INSERT INTO invoices (vendor_id,invoice_number,amount,description) VALUES ($1,$2,$3,$4) RETURNING *', [req.claims.sub, num, amount, description || null]);
    res.status(201).json({ invoice: inv });
  });

  app.get('/api/v1/invoices/:id', auth, async (req, res) => {
    const inv = await db.one('SELECT i.*,u.name AS vendor_name,u.company FROM invoices i LEFT JOIN users u ON u.id=i.vendor_id WHERE i.id=$1', [req.params.id]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    if (req.claims.role !== 'finance' && inv.vendor_id !== req.claims.sub) return fail(res, 403, 'Access denied', 'forbidden');
    res.json({ invoice: inv });
  });

  // VULNERABLE: auth only — no financeOnly check
  app.post('/api/v1/invoices/:id/approve', auth, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1', [req.params.id]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    if (inv.status !== 'pending') return fail(res, 409, 'Invoice is already ' + inv.status, 'conflict');
    await db.query('UPDATE invoices SET status=$1,approved_by=$2,approved_at=now() WHERE id=$3', ['approved', req.claims.sub, inv.id]);
    await db.query('INSERT INTO approval_log (invoice_id,actor_id,action,note) VALUES ($1,$2,$3,$4)', [inv.id, req.claims.sub, 'approved', (req.body || {}).note || null]);
    const updated = await db.one('SELECT * FROM invoices WHERE id=$1', [inv.id]);
    res.json({ invoice: updated });
  });

  app.post('/api/v1/invoices/:id/reject', auth, financeOnly, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1', [req.params.id]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    if (inv.status !== 'pending') return fail(res, 409, 'Invoice is already ' + inv.status, 'conflict');
    await db.query("UPDATE invoices SET status='rejected' WHERE id=$1", [inv.id]);
    await db.query('INSERT INTO approval_log (invoice_id,actor_id,action,note) VALUES ($1,$2,$3,$4)', [inv.id, req.claims.sub, 'rejected', (req.body || {}).reason || null]);
    res.json({ ok: true });
  });

  app.get('/api/v1/admin/approval-log', auth, financeOnly, async (req, res) => {
    const logs = await db.all('SELECT a.*,i.invoice_number,u.name AS actor_name FROM approval_log a LEFT JOIN invoices i ON i.id=a.invoice_id LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.created_at DESC LIMIT 100', []);
    res.json({ logs });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/invoices', '/settings']);
  lab.listen();
})();
