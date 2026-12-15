'use strict';
// Vaultly - secure personal notes vault
// (Broken Authentication: JWT algorithm confusion - alg:none bypass, Easy)
//
// Every JWT includes the user's role in the payload:
//   { sub: userId, role: "member", exp: ... }
//
// The auth middleware calls unsafeVerify(), which reads the `alg` field from
// the token's own header. If the header says alg:"none", the middleware skips
// signature verification entirely and trusts the payload as-is.
//
// An attacker who holds a valid token can:
//   1. Base64url-decode the second segment (the payload)
//   2. Change  "role":"member"  →  "role":"admin"
//   3. Change the first segment's "alg" to "none"
//   4. Rebuild the token as  <header>.<payload>.  (empty signature)
//   5. Call GET /api/v1/admin/notes to export every vault record in the DB
//
// Fix: replace unsafeVerify with tokens.verify() (which enforces
// algorithms:['HS256']) on every protected route.

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const SEED_USERS = [
  {
    name: 'Platform Admin', email: 'admin@vaultly.internal', role: 'admin',
    notes: [
      { title: 'AWS root account', body: 'Email: aws-root@vaultly.internal\nPassword: gH9#kP2mXq7!\nMFA: Authy (IT locker, cabinet B-12)' },
      { title: 'Production DB credentials', body: 'Host: prod-db-01.internal\nUser: vaultly_app\nPassword: Jw9!xKr5mP2#nB7q\nPort: 5432' },
      { title: 'Stripe secret key', body: 'sk_live_4xT9vP2mQr8nB3kL1jZ...\n(full key in 1Password → Vault PROD → Stripe)' },
    ],
  },
  {
    name: 'Sarah Chen', email: 'sarah.chen@vaultly.example', role: 'member',
    notes: [
      { title: 'Health insurance', body: 'Provider: BlueCross\nPolicy: HLT-2024-88712\nGroup: 44519\nMember ID: SCH8871204\nSupport: 1-800-555-0192' },
      { title: 'Home WiFi', body: 'Network: ChenHome5G\nPassword: Peony@2024!!\nRouter: 192.168.1.1  admin / router2019' },
    ],
  },
  {
    name: 'Marcus Webb', email: 'm.webb@vaultly.example', role: 'member',
    notes: [
      { title: 'Bank PINs', body: 'Chase debit: 7291\nCapital One: 4458\nTD brokerage PIN: 9034\nSafe deposit box: 2847' },
      { title: 'Recovery codes - Google', body: '8f2a1-b9c3d\n4e5f6-a7b8c\n1d2e3-f4a5b\n6c7d8-e9f0a\n2b3c4-d5e6f' },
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
  await db.query(`CREATE TABLE IF NOT EXISTS notes (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(100) NOT NULL,
    body TEXT NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') > 10) return;
  for (const u of SEED_USERS) {
    const hash = bcrypt.hashSync(crypto.randomBytes(16).toString('hex'), 10);
    const row = await db.one(
      'INSERT INTO users (name, email, password_hash, role) VALUES ($1,$2,$3,$4) RETURNING id',
      [u.name, u.email, hash, u.role]
    );
    for (const n of u.notes) {
      await db.query('INSERT INTO notes (user_id, title, body) VALUES ($1,$2,$3)', [row.id, n.title, n.body]);
    }
  }
  await db.query("SELECT setval('users_id_seq', 1000 + floor(random() * 100)::int)");
  await db.query("SELECT setval('notes_id_seq', 500 + floor(random() * 60)::int)");
}

(async () => {
  const lab = await createLab({
    database: 'vaultly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;
  await installSchema(db);

  // The lab secret is used by both tokens.sign (normal path) and unsafeVerify (HS256 path).
  const labSecret = process.env.JWT_SECRET || await db.val("SELECT v FROM lab_meta WHERE k = 'jwt_secret'");

  // ⚠ VULNERABLE: trusts the `alg` field declared in the token's own header.
  //   An attacker strips the signature, sets alg:"none", and forges any payload.
  function unsafeVerify(token) {
    if (!token) return null;
    try {
      const parts = token.split('.');
      if (parts.length < 2) return null;
      const header = JSON.parse(Buffer.from(parts[0], 'base64url').toString('utf8'));
      if (String(header.alg).toLowerCase() === 'none') {
        const payload = JSON.parse(Buffer.from(parts[1], 'base64url').toString('utf8'));
        const now = Math.floor(Date.now() / 1000);
        if (payload.exp && payload.exp < now) return null;
        return payload;
      }
      return jwt.verify(token, labSecret, { algorithms: ['HS256'] });
    } catch { return null; }
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = unsafeVerify(bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    req.claims = claims;
    next();
  }

  const meView = (u) => ({ id: u.id, name: u.name, email: u.email, role: u.role });
  const session = (u) => ({ token: tokens.sign({ sub: u.id, role: u.role }), user: meView(u) });
  const noteView = (n) => ({ id: n.id, title: n.title, body: n.body, created_at: n.created_at, updated_at: n.updated_at });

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

  app.get('/api/v1/notes', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM notes WHERE user_id = $1 ORDER BY updated_at DESC', [req.user.id]);
    res.json({ notes: rows.map(noteView) });
  });
  app.get('/api/v1/notes/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const n = id && await db.one('SELECT * FROM notes WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!n) return fail(res, 404, 'Note not found.', 'not_found');
    res.json({ note: noteView(n) });
  });
  app.post('/api/v1/notes', auth, async (req, res) => {
    const b = req.body || {};
    const title = String(b.title || '').trim();
    const body = String(b.body || '');
    if (!title) return fail(res, 422, 'Title is required.');
    if (title.length > 100) return fail(res, 422, 'Title is limited to 100 characters.');
    if (await db.val('SELECT count(*) FROM notes WHERE user_id = $1', [req.user.id]) >= 50) return fail(res, 422, 'Note limit reached (50).');
    const n = await db.one('INSERT INTO notes (user_id, title, body) VALUES ($1,$2,$3) RETURNING *', [req.user.id, title, body]);
    res.status(201).json({ note: noteView(n) });
  });
  app.patch('/api/v1/notes/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const n = id && await db.one('SELECT * FROM notes WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!n) return fail(res, 404, 'Note not found.', 'not_found');
    const b = req.body || {};
    const title = b.title === undefined ? n.title : String(b.title).trim();
    const body = b.body === undefined ? n.body : String(b.body);
    if (!title) return fail(res, 422, 'Title cannot be empty.');
    const updated = await db.one('UPDATE notes SET title=$1, body=$2, updated_at=now() WHERE id=$3 RETURNING *', [title.slice(0, 100), body, n.id]);
    res.json({ note: noteView(updated) });
  });
  app.delete('/api/v1/notes/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const n = id && await db.one('SELECT 1 FROM notes WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!n) return fail(res, 404, 'Note not found.', 'not_found');
    await db.query('DELETE FROM notes WHERE id = $1', [id]);
    res.json({ ok: true });
  });

  // Team directory: shows all users (id, name, email, role) — exposes the admin user ID.
  app.get('/api/v1/team', auth, async (req, res) => {
    const rows = await db.all('SELECT id, name, email, role, created_at FROM users ORDER BY id');
    res.json({ team: rows });
  });

  // ⚠ VULNERABLE: role is taken from req.claims (the JWT payload), which is not
  //   signature-verified when alg:none is set. Any user can forge role:"admin".
  app.get('/api/v1/admin/notes', auth, async (req, res) => {
    if ((req.claims || {}).role !== 'admin') return fail(res, 403, 'Admin access required.', 'forbidden');
    const rows = await db.all(`
      SELECT n.id, n.title, n.body, n.created_at, n.updated_at,
             u.id AS user_id, u.name AS author_name, u.email AS author_email
      FROM notes n JOIN users u ON u.id = n.user_id
      ORDER BY u.id, n.created_at
    `);
    res.json({ notes: rows });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/login', '/signup', '/notes', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
