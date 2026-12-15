'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const SMS_COST = 0.08;

const SEED_PACKAGES = [
  { tracking: 'TB-UK-001', recipient: 'Oliver Marsh', address: '14 Baker Street, London, W1U 6AP', status: 'in_transit', carrier: 'Royal Mail' },
  { tracking: 'TB-UK-002', recipient: 'Priya Sharma', address: '7 Victoria Road, Manchester, M14 5TT', status: 'out_for_delivery', carrier: 'DPD UK' },
  { tracking: 'TB-UK-003', recipient: 'James Whitfield', address: '3 Princes Gate, Edinburgh, EH2 2DH', status: 'delayed', carrier: 'Evri' },
  { tracking: 'TB-UK-004', recipient: 'Aisha Okonkwo', address: '28 Pembroke Road, Bristol, BS8 3BB', status: 'in_transit', carrier: 'Hermes' },
  { tracking: 'TB-UK-005', recipient: 'Leo Chen', address: '52 Westgate Road, Newcastle, NE1 4BT', status: 'in_transit', carrier: 'Royal Mail' },
  { tracking: 'TB-UK-006', recipient: 'Sarah Gallagher', address: '1 Deansgate, Manchester, M3 1SQ', status: 'delivered', carrier: 'UPS' },
  { tracking: 'TB-UK-007', recipient: 'Daniel Brooks', address: '99 Queensway, Birmingham, B15 2LQ', status: 'out_for_delivery', carrier: 'DPD UK' },
  { tracking: 'TB-UK-008', recipient: 'Mei Huang', address: '5 New Street, Sheffield, S1 2HH', status: 'in_transit', carrier: 'Evri' },
];

(async () => {
  const lab = await createLab({
    database: 'textblast',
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
    CREATE TABLE IF NOT EXISTS packages (
      id BIGSERIAL PRIMARY KEY,
      tracking_number TEXT UNIQUE NOT NULL,
      recipient_name TEXT NOT NULL,
      delivery_address TEXT NOT NULL,
      status TEXT DEFAULT 'in_transit',
      carrier TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS notifications (
      id BIGSERIAL PRIMARY KEY,
      package_id BIGINT REFERENCES packages(id),
      phone_number TEXT,
      sent_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS cost_log (
      id BIGSERIAL PRIMARY KEY,
      package_id BIGINT REFERENCES packages(id),
      cost NUMERIC(10,4) DEFAULT 0.08,
      logged_at TIMESTAMPTZ DEFAULT now()
    );
  `);
  const pkgCount = await db.val('SELECT COUNT(*) FROM packages');
  if (Number(pkgCount) === 0) {
    for (const p of SEED_PACKAGES) {
      await db.query('INSERT INTO packages (tracking_number,recipient_name,delivery_address,status,carrier) VALUES ($1,$2,$3,$4,$5)',
        [p.tracking, p.recipient, p.address, p.status, p.carrier]);
    }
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

  app.get('/api/v1/packages', async (req, res) => {
    const packages = await db.all('SELECT * FROM packages ORDER BY id', []);
    res.json({ packages });
  });

  app.get('/api/v1/packages/:id', async (req, res) => {
    const pkg = await db.one('SELECT * FROM packages WHERE id=$1', [req.params.id]);
    if (!pkg) return fail(res, 404, 'Package not found', 'not_found');
    res.json({ package: pkg });
  });

  // VULNERABLE: no rate limit — each call logs £0.08 to cost_log
  app.post('/api/v1/packages/:id/notify', async (req, res) => {
    const pkg = await db.one('SELECT * FROM packages WHERE id=$1', [req.params.id]);
    if (!pkg) return fail(res, 404, 'Package not found', 'not_found');
    const phone = (req.body || {}).phone_number || '+44700000000';
    await db.query('INSERT INTO notifications (package_id,phone_number) VALUES ($1,$2)', [pkg.id, phone]);
    await db.query('INSERT INTO cost_log (package_id,cost) VALUES ($1,$2)', [pkg.id, SMS_COST]);
    res.json({ ok: true, message: `SMS sent to ${phone} for ${pkg.tracking_number}`, cost: SMS_COST });
  });

  app.get('/api/v1/billing', auth, async (req, res) => {
    const total = await db.val('SELECT COALESCE(SUM(cost),0) FROM cost_log');
    const count = await db.val('SELECT COUNT(*) FROM cost_log');
    const recent = await db.all('SELECT c.*, p.tracking_number AS package_tracking FROM cost_log c LEFT JOIN packages p ON p.id=c.package_id ORDER BY c.logged_at DESC LIMIT 20', []);
    res.json({ total_cost: Number(total), sms_count: Number(count), cost_per_sms: SMS_COST, recent });
  });
  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/packages', '/billing', '/settings']);
  lab.listen();
})();



