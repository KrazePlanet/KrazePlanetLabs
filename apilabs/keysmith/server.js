'use strict';
// Keysmith - API key vault for developer teams
// (Broken Authentication: weak JWT signing secret, Medium)
//
// The lab's signing secret is intentionally weak: "password123".
// Set via JWT_SECRET in docker-compose so the shared lab.js uses it.
//
// An attacker who holds any valid JWT can:
//   1. Crack the HS256 secret offline (jwt_tool, hashcat, or john):
//        jwt_tool <token> -C -d /usr/share/wordlists/rockyou.txt
//   2. Re-sign a new payload with the cracked secret:
//        {"sub": <target_id>}   (pick a team member's ID from GET /api/v1/members)
//   3. Use the forged token to call GET /api/v1/keys/{id} and retrieve full secrets
//
// Fix: generate a cryptographically random secret of ≥ 256 bits and rotate it.

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const TEAM = [
  {
    name: 'Alice Nkosi', email: 'alice.nkosi@keysmith.internal', role: 'admin',
    keys: [
      { title: 'Stripe Live Secret', service: 'Stripe', prefix: 'sk_live_4xT9', secret: 'sk_live_4xT9vP2mQr8nB3kL1jZ6wXhY9dCeFs7AuNoKpRtGm0bVqWi' },
      { title: 'AWS Access Key (prod)', service: 'AWS', prefix: 'AKIA4QR5', secret: 'AKIA4QR5T8WKBP7XL2NY\nSecret: wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY' },
      { title: 'GitHub Actions PAT', service: 'GitHub', prefix: 'ghp_xK2m', secret: 'ghp_xK2mP4nQ7rT9vW1yZ3bD5fH8jL0cN6uAeRs2' },
    ],
  },
  {
    name: 'Ben Okafor', email: 'ben.okafor@keysmith.internal', role: 'member',
    keys: [
      { title: 'Twilio Auth Token', service: 'Twilio', prefix: 'SKb2c3d4', secret: 'SKb2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0' },
      { title: 'SendGrid API Key', service: 'SendGrid', prefix: 'SG.xQr2T', secret: 'SG.xQr2TmP4nK8vW0jZ5bC1dH3fA7eY9uL6rX2wQp' },
    ],
  },
  {
    name: 'Chloe Park', email: 'chloe.park@keysmith.internal', role: 'member',
    keys: [
      { title: 'Datadog API Key', service: 'Datadog', prefix: 'dd_api_a', secret: 'dd_api_a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8' },
      { title: 'PagerDuty Service Key', service: 'PagerDuty', prefix: 'r01cp2q', secret: 'r01cp2q3r4s5t6u7v8w9x0y1z2a3b4c5d6e7f8g9' },
    ],
  },
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS api_keys (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(100) NOT NULL,
    service VARCHAR(60) NOT NULL,
    key_prefix VARCHAR(20) NOT NULL,
    secret_value TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') > 10) return;
  for (const u of TEAM) {
    const hash = bcrypt.hashSync(crypto.randomBytes(16).toString('hex'), 10);
    const row = await db.one('INSERT INTO users (name, email, password_hash, role) VALUES ($1,$2,$3,$4) RETURNING id',
      [u.name, u.email, hash, u.role]);
    for (const k of u.keys) {
      await db.query('INSERT INTO api_keys (user_id, title, service, key_prefix, secret_value) VALUES ($1,$2,$3,$4,$5)',
        [row.id, k.title, k.service, k.prefix, k.secret]);
    }
  }
  await db.query("SELECT setval('users_id_seq', 1000 + floor(random() * 100)::int)");
  await db.query("SELECT setval('api_keys_id_seq', 100 + floor(random() * 30)::int)");
}

(async () => {
  const lab = await createLab({
    database: 'keysmith',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }

  const meView = (u) => ({ id: u.id, name: u.name, email: u.email, role: u.role });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });
  const keyListView = (k) => ({ id: k.id, title: k.title, service: k.service, key_prefix: k.key_prefix, created_at: k.created_at });
  const keyFullView = (k) => ({ ...keyListView(k), secret_value: k.secret_value });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (name, email, password_hash) VALUES ($1,$2,$3) RETURNING *',
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10)]);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));

  // All team members, including their IDs — needed to pick a target after cracking the secret.
  app.get('/api/v1/members', auth, async (req, res) => {
    const rows = await db.all('SELECT id, name, email, role, created_at FROM users ORDER BY id');
    res.json({ members: rows });
  });

  // List own keys: prefix only, no secret.
  app.get('/api/v1/keys', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM api_keys WHERE user_id = $1 ORDER BY created_at DESC', [req.user.id]);
    res.json({ keys: rows.map(keyListView) });
  });

  // Single key: returns full secret_value. Ownership check uses JWT sub.
  // With a forged token (sub = another user's ID) this returns their full secret.
  app.get('/api/v1/keys/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const k = id && await db.one('SELECT * FROM api_keys WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!k) return fail(res, 404, 'Key not found.', 'not_found');
    res.json({ key: keyFullView(k) });
  });

  app.post('/api/v1/keys', auth, async (req, res) => {
    const b = req.body || {};
    const title = String(b.title || '').trim();
    const service = String(b.service || '').trim();
    const secret_value = String(b.secret_value || '').trim();
    if (!title || !service || !secret_value) return fail(res, 422, 'title, service and secret_value are required.');
    const prefix = secret_value.slice(0, 10);
    const k = await db.one('INSERT INTO api_keys (user_id, title, service, key_prefix, secret_value) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [req.user.id, title.slice(0, 100), service.slice(0, 60), prefix, secret_value]);
    res.status(201).json({ key: keyFullView(k) });
  });

  app.delete('/api/v1/keys/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const k = id && await db.one('SELECT 1 FROM api_keys WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!k) return fail(res, 404, 'Key not found.', 'not_found');
    await db.query('DELETE FROM api_keys WHERE id = $1', [id]);
    res.json({ ok: true });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/login', '/signup', '/dashboard', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
