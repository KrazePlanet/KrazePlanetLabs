'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'versionly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      phone TEXT,
      address TEXT,
      bio TEXT,
      company TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS posts (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      title TEXT NOT NULL,
      body TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Mercer', email: 'alice@versionly.example', password: 'alicever99', phone: '+1-555-010-1234', address: '12 Elm Street, Springfield, IL 62701', bio: 'Senior engineer at Acme Corp.', company: 'Acme Corp' },
      { name: 'Bob Tanaka', email: 'bob@versionly.example', password: 'bobver88', phone: '+1-555-020-5678', address: '99 Oak Ave, Portland, OR 97201', bio: 'Product designer.', company: 'Designly Inc' },
      { name: 'Carol Singh', email: 'carol@versionly.example', password: 'carolsign77', phone: '+1-555-030-9012', address: '7 Pine Road, Austin, TX 78701', bio: 'Freelance consultant.', company: 'Self' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,phone,address,bio,company) VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING id', [u.name, u.email, hash, u.phone, u.address, u.bio, u.company]);
      await db.query('INSERT INTO posts (user_id,title,body) VALUES ($1,$2,$3)', [r.id, 'Hello World', 'My first post on Versionly!']);
    }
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
    const u = await db.one('SELECT id,name,email,phone,address,bio,company,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  // VULNERABLE: v1 user endpoint — no ownership check; any authenticated user can read any profile
  app.get('/api/v1/users/:id', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,phone,address,bio,company,created_at FROM users WHERE id=$1', [req.params.id]);
    if (!u) return fail(res, 404, 'User not found', 'not_found');
    res.json({ user: u });
  });

  // SECURE: v2 user endpoint — ownership enforced
  app.get('/api/v2/users/:id', auth, async (req, res) => {
    if (req.claims.sub !== parseInt(req.params.id, 10)) return fail(res, 403, 'You can only view your own profile', 'forbidden');
    const u = await db.one('SELECT id,name,email,phone,address,bio,company,created_at FROM users WHERE id=$1', [req.params.id]);
    if (!u) return fail(res, 404, 'User not found', 'not_found');
    res.json({ user: u });
  });

  app.patch('/api/v2/users/:id', auth, async (req, res) => {
    if (req.claims.sub !== parseInt(req.params.id, 10)) return fail(res, 403, 'You can only edit your own profile', 'forbidden');
    const { name, phone, address, bio, company } = req.body || {};
    const u = await db.one('UPDATE users SET name=COALESCE($1,name),phone=COALESCE($2,phone),address=COALESCE($3,address),bio=COALESCE($4,bio),company=COALESCE($5,company) WHERE id=$6 RETURNING id,name,email,phone,address,bio,company',
      [name||null, phone||null, address||null, bio||null, company||null, req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v2/users/:id/posts', auth, async (req, res) => {
    const posts = await db.all('SELECT * FROM posts WHERE user_id=$1 ORDER BY created_at DESC', [req.params.id]);
    res.json({ posts });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/profile', '/settings']);
  lab.listen();
})();
