'use strict';
const bcrypt = require('bcryptjs');
const http = require('http');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

function httpGetJSON(url) {
  return new Promise((resolve, reject) => {
    http.get(url, { headers: { 'Accept': 'application/json' } }, (r) => {
      let d = '';
      r.on('data', c => d += c);
      r.on('end', () => { try { resolve(JSON.parse(d)); } catch (e) { reject(new Error('Partner returned non-JSON: ' + d.slice(0, 80))); } });
    }).on('error', reject);
  });
}

(async () => {
  const lab = await createLab({ database: 'trustlink' });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT DEFAULT 'user',
      partner_url TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS documents (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      title TEXT NOT NULL,
      content TEXT,
      visibility TEXT DEFAULT 'private',
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  // In-memory mock partner state (per-container, resets on restart)
  let mockPartnerState = { role: 'user', name: 'Legitimate Partner User', email: 'user@partner.example', verified: true };

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const h1 = await bcrypt.hash('alicetrust99', 10);
    const h2 = await bcrypt.hash('bobtrust88', 10);
    const r1 = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', ['Alice Brennan', 'alice@trustlink.example', h1, 'admin']);
    const r2 = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', ['Bob Sharma', 'bob@trustlink.example', h2]);
    await db.query("INSERT INTO documents (owner_id,title,content,visibility) VALUES ($1,'Internal Roadmap','Q1 targets: 40% growth, launch v3 API, expand to APAC.','private')", [r1.id]);
    await db.query("INSERT INTO documents (owner_id,title,content,visibility) VALUES ($1,'Admin Notes','Service token: svc-prod-9f2a1b3c. DB replica password: Str0ngR3plPass!','private')", [r1.id]);
    await db.query("SELECT setval('users_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function requireAdmin(req, res, next) {
    if (req.claims.role !== 'admin') return fail(res, 403, 'Admin access required', 'forbidden');
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  // ---- Mock attacker-controlled partner endpoint ------------------------------
  // Student configures this to return whatever role/claims they want.
  app.post('/mock-partner/configure', (req, res) => {
    const { role, name, email } = req.body || {};
    if (role) mockPartnerState.role = role;
    if (name) mockPartnerState.name = name;
    if (email) mockPartnerState.email = email;
    res.json({ ok: true, configured: mockPartnerState });
  });

  app.get('/mock-partner/me', (req, res) => {
    res.json(mockPartnerState);
  });

  // ---- App endpoints -----------------------------------------------------------
  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email, password (8+) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,partner_url,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role, partner_url: u.partner_url } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,partner_url,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.patch('/api/v1/me', auth, async (req, res) => {
    const { name, partner_url } = req.body || {};
    const u = await db.one(
      'UPDATE users SET name=COALESCE($1,name), partner_url=COALESCE($2,partner_url) WHERE id=$3 RETURNING id,name,email,role,partner_url',
      [name || null, partner_url || null, req.claims.sub]
    );
    res.json({ user: u });
  });

  // VULNERABLE: trusts identity claims (including `role`) returned by an external URL
  // set by the user. No domain whitelist, no signature, no scope validation.
  // Attack: set partner_url to http://localhost:3000/mock-partner, configure the mock
  // to return role:admin, then call this endpoint to elevate privileges.
  app.post('/api/v1/auth/partner-verify', auth, async (req, res) => {
    const u = await db.one('SELECT * FROM users WHERE id=$1', [req.claims.sub]);
    if (!u.partner_url) {
      return fail(res, 400, 'No partner URL set. Update via PATCH /api/v1/me with {"partner_url":"..."}', 'validation');
    }

    let identity;
    try {
      identity = await httpGetJSON(`${u.partner_url}/me`);
    } catch (e) {
      return fail(res, 502, `Partner verification failed: ${e.message}`, 'partner_error');
    }

    // UNSAFE: trusts role from partner without validating domain or signing key
    const newRole = identity.role || u.role;
    await db.query('UPDATE users SET role=$1 WHERE id=$2', [newRole, u.id]);

    const updated = await db.one('SELECT id,name,email,role,partner_url FROM users WHERE id=$1', [u.id]);
    const newToken = tokens.sign({ sub: updated.id, role: updated.role });
    res.json({ token: newToken, user: updated, partner_identity: identity });
  });

  app.get('/api/v1/documents', auth, async (req, res) => {
    const docs = await db.all('SELECT id,title,content,visibility,created_at FROM documents WHERE owner_id=$1', [req.claims.sub]);
    res.json({ documents: docs });
  });

  // Admin-only: all documents from all users
  app.get('/api/v1/admin/documents', auth, requireAdmin, async (req, res) => {
    const docs = await db.all('SELECT d.*,u.name AS owner_name,u.email AS owner_email FROM documents d JOIN users u ON u.id=d.owner_id ORDER BY d.created_at DESC');
    res.json({ documents: docs });
  });

  app.get('/api/v1/admin/users', auth, requireAdmin, async (req, res) => {
    const users = await db.all('SELECT id,name,email,role,partner_url,created_at FROM users ORDER BY id');
    res.json({ users });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/documents', '/settings']);
  lab.listen();
})();
