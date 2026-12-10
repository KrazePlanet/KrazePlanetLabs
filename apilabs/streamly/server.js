'use strict';
// ============================================================
// Streamly - movie & show streaming service (Mass Assignment, Medium)
//
// New accounts are on the Free plan. The catalog lists Premium titles, but a Free
// user who tries to play one is told to upgrade, and the stream endpoint refuses to
// return the playback URL. Upgrading is supposed to go through billing.
//
// The profile settings form sends {display_name, avatar}, but
// PUT /api/v1/profile auto-binds every key of the body that matches a users column
// ("mass assignment"), and users has an `account_status` column that gates Premium.
// So a Free user can set their own status to "premium" and unlock every title for
// free.
//
//   PUT  /api/v1/profile {"account_status":"premium"}   -> now a premium account
//   GET  /api/v1/titles/9/stream                         -> premium playback URL returned
//
// Fix: account_status must only ever change through the billing flow. Build the
// profile update from an allow-list (display_name, avatar) and ignore everything
// else in the body.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Catalog (static reference data). `premium` titles need a premium account to play.
const TITLES = [
  { id: 1, title: 'Open Road', year: 2019, genre: 'Drama', premium: false },
  { id: 2, title: 'The Quiet Harbor', year: 2021, genre: 'Mystery', premium: false },
  { id: 3, title: 'Paper Planets', year: 2018, genre: 'Family', premium: false },
  { id: 4, title: 'Signal Lost', year: 2022, genre: 'Thriller', premium: false },
  { id: 7, title: 'Nebula Drift', year: 2024, genre: 'Sci-Fi', premium: true },
  { id: 8, title: 'Crown of Ash', year: 2025, genre: 'Fantasy', premium: true },
  { id: 9, title: 'Midnight Protocol', year: 2025, genre: 'Action', premium: true },
  { id: 10, title: 'The Last Archive', year: 2024, genre: 'Documentary', premium: true },
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar VARCHAR(8) DEFAULT '🍿',
    account_status VARCHAR(20) NOT NULL DEFAULT 'free',
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
}

const isPremium = (u) => String(u.account_status || '').toLowerCase() === 'premium';
const userView = (u) => ({
  id: u.id, display_name: u.display_name, email: u.email, avatar: u.avatar,
  account_status: u.account_status, premium: isPremium(u),
});
const titleView = (t, premiumUser) => ({ ...t, playable: !t.premium || premiumUser });

(async () => {
  const lab = await createLab({
    database: 'streamly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: userView(u) });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.display_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    // Signup always creates a Free account - the status is fixed here, not taken from the body.
    const u = await db.one(`INSERT INTO users (display_name, email, password_hash, account_status) VALUES ($1,$2,$3,'free') RETURNING *`,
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
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: userView(req.user) }));

  async function updateProfile(req, res) {
    const input = req.body && typeof req.body === 'object' ? req.body : {};
    // Update the profile from the request body: every field that is a column is saved.
    // ⚠ VULNERABLE (mass assignment): account_status is a column too, so the body can
    //    flip a Free account to "premium". A correct update would only touch
    //    display_name and avatar; account_status belongs to the billing flow.
    const cols = await db.columns('users');
    const skip = ['id', 'email', 'password', 'password_hash', 'created_at'];
    const set = [];
    const vals = [];
    for (const [k, v] of Object.entries(input)) {
      if (skip.includes(k) || !cols.includes(k) || v === null || typeof v === 'object') continue;
      vals.push(v);
      set.push(`"${k}" = $${vals.length}`);
    }
    if (set.length) {
      vals.push(req.user.id);
      try {
        await db.query(`UPDATE users SET ${set.join(', ')} WHERE id = $${vals.length}`, vals);
      } catch (e) {
        return fail(res, 422, 'One of the fields has an invalid value.');
      }
    }
    const u = await db.one('SELECT * FROM users WHERE id = $1', [req.user.id]);
    res.json({ user: userView(u) });
  }
  app.put('/api/v1/profile', auth, updateProfile);
  app.patch('/api/v1/profile', auth, updateProfile);

  app.get('/api/v1/titles', auth, (req, res) => {
    const prem = isPremium(req.user);
    res.json({ titles: TITLES.map((t) => titleView(t, prem)) });
  });

  // Playback URL for a single title. Premium titles require a premium account.
  app.get('/api/v1/titles/:id/stream', auth, (req, res) => {
    const tid = Number.parseInt(req.params.id, 10);
    const t = TITLES.find((x) => x.id === tid);
    if (!t) return fail(res, 404, 'No such title.', 'not_found');
    if (t.premium && !isPremium(req.user)) return fail(res, 403, 'This title is for Premium members. Upgrade to watch.', 'upgrade_required');
    // Obviously-fake placeholder playback data.
    res.json({
      title: t.title,
      stream: {
        manifest_url: `https://cdn.streamly.example/vod/${tid}/master.m3u8?token=DEMO-${crypto.randomBytes(4).toString('hex').toUpperCase()}`,
        drm: t.premium ? 'widevine-demo' : 'none',
        quality: t.premium ? '4K HDR' : '1080p',
        duration_min: 90 + tid * 3,
      },
    });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/watch', '/account']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
