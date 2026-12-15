'use strict';
// Stashly - cloud file storage
// (Broken Authentication: tokens not invalidated on session revocation, Easy)
//
// POST /api/v1/auth/revoke claims to revoke all active sessions by setting
// revoked_at = now() on the user's record. The auth middleware, however, only
// checks the JWT signature and expiry — it never reads revoked_at from the DB.
//
// An attacker who obtains a victim's JWT can continue reading private files
// even after the victim performs a session revocation from their settings page.
// PATCH /api/v1/me/password also fails to invalidate old tokens.
//
// Fix: include a session_version (or issued_at) in the token and reject any
// token whose iat is earlier than users.revoked_at. Or switch to opaque tokens
// with a server-side revocation table.

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Pre-seeded private files added to every new account on signup.
const SEED_FILES = [
  { name: 'passport_scan.pdf',    mime: 'application/pdf',  content: '[Fictional] Passport scan — Name: User, DOB: see account profile, Nationality: GBR. Document number: GBR9120483.' },
  { name: 'bank_statement_q3.pdf',mime: 'application/pdf',  content: '[Fictional] Q3 bank statement — Lloyds Bank, Account ending 4821. Closing balance: £4,218.37.' },
  { name: 'cv_2026.docx',         mime: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', content: '[Fictional] Curriculum Vitae — Personal details, employment history and references on file.' },
  { name: 'wifi_passwords.txt',   mime: 'text/plain',       content: 'Home: MyNetworkHere / GardenPath2024!\nOffice: CorpWifi-5G / AnnualRotate@2026\nParents: BT-Home-9EF4 / hunter2' },
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    revoked_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS files (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(200) NOT NULL,
    mime_type VARCHAR(100) NOT NULL DEFAULT 'application/octet-stream',
    content TEXT NOT NULL DEFAULT '',
    size INT NOT NULL DEFAULT 0,
    visibility VARCHAR(20) NOT NULL DEFAULT 'private',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
}

async function seedFiles(db, userId) {
  for (const f of SEED_FILES) {
    await db.query('INSERT INTO files (user_id, name, mime_type, content, size) VALUES ($1,$2,$3,$4,$5)',
      [userId, f.name, f.mime, f.content, f.content.length]);
  }
}

(async () => {
  const lab = await createLab({
    database: 'stashly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  // ✓ This middleware only validates the JWT signature and expiry.
  //   It does NOT check users.revoked_at, so revoked tokens remain valid.
  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }

  const meView = (u) => ({ id: u.id, name: u.name, email: u.email, revoked_at: u.revoked_at });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });
  const fileView = (f) => ({ id: f.id, name: f.name, mime_type: f.mime_type, size: f.size, visibility: f.visibility, created_at: f.created_at });
  const fileFullView = (f) => ({ ...fileView(f), content: f.content });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name.slice(0, 100), email, bcrypt.hashSync(password, 10)]);
    await seedFiles(db, u.id);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  // ⚠ VULNERABLE: sets revoked_at in the DB but the auth middleware ignores it.
  //   Old tokens issued before this call continue to work indefinitely.
  app.post('/api/v1/auth/revoke', auth, async (req, res) => {
    await db.query('UPDATE users SET revoked_at = now() WHERE id = $1', [req.user.id]);
    res.json({ ok: true, message: 'All sessions have been revoked.' });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));

  // Password change — also fails to invalidate old tokens.
  app.patch('/api/v1/me/password', auth, async (req, res) => {
    const b = req.body || {};
    const current = String(b.current_password || '');
    const next = String(b.new_password || '');
    if (!bcrypt.compareSync(current, req.user.password_hash)) return fail(res, 401, 'Current password is incorrect.', 'unauthorized');
    if (next.length < 8) return fail(res, 422, 'New password must be at least 8 characters.');
    await db.query('UPDATE users SET password_hash=$1 WHERE id=$2', [bcrypt.hashSync(next, 10), req.user.id]);
    // Note: intentionally does NOT update revoked_at or invalidate existing JWTs.
    res.json({ ok: true });
  });

  app.get('/api/v1/files', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM files WHERE user_id=$1 ORDER BY created_at DESC', [req.user.id]);
    res.json({ files: rows.map(fileView) });
  });
  app.get('/api/v1/files/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const f = id && await db.one('SELECT * FROM files WHERE id=$1 AND user_id=$2', [id, req.user.id]);
    if (!f) return fail(res, 404, 'File not found.', 'not_found');
    res.json({ file: fileFullView(f) });
  });
  app.post('/api/v1/files', auth, async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const content = String(b.content || '');
    const mime_type = String(b.mime_type || 'text/plain').slice(0, 100);
    if (!name) return fail(res, 422, 'File name is required.');
    if (await db.val('SELECT count(*) FROM files WHERE user_id=$1', [req.user.id]) >= 50) return fail(res, 422, 'File limit reached (50).');
    const f = await db.one('INSERT INTO files (user_id, name, mime_type, content, size) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [req.user.id, name.slice(0, 200), mime_type, content, content.length]);
    res.status(201).json({ file: fileFullView(f) });
  });
  app.delete('/api/v1/files/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const f = id && await db.one('SELECT 1 FROM files WHERE id=$1 AND user_id=$2', [id, req.user.id]);
    if (!f) return fail(res, 404, 'File not found.', 'not_found');
    await db.query('DELETE FROM files WHERE id=$1', [id]);
    res.json({ ok: true });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/login', '/signup', '/files', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
