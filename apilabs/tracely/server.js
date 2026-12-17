'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'tracely',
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
    CREATE TABLE IF NOT EXISTS expenses (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      title TEXT NOT NULL,
      amount NUMERIC(12,2) NOT NULL,
      category TEXT,
      notes TEXT,
      date DATE DEFAULT CURRENT_DATE,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Morrow', email: 'alice@tracely.example', password: 'alicetrace99' },
      { name: 'Bob Ferreira', email: 'bob@tracely.example', password: 'bobtrace88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query("INSERT INTO expenses (user_id,title,amount,category) VALUES ($1,'Office Supplies',42.50,'office'),($1,'Team Lunch',128.00,'meals')", [r.id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('expenses_id_seq', 1000, false)");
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

  app.get('/api/v1/expenses', auth, async (req, res) => {
    const expenses = await db.all('SELECT * FROM expenses WHERE user_id=$1 ORDER BY date DESC', [req.claims.sub]);
    res.json({ expenses });
  });

  // VULNERABLE: passes raw DB error and full stack trace to the client
  // Trigger with a non-integer ID like /api/v1/expenses/abc or /api/v1/expenses/0;DROP
  app.get('/api/v1/expenses/:id', auth, async (req, res) => {
    try {
      const expense = await db.one('SELECT * FROM expenses WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
      if (!expense) return fail(res, 404, 'Not found', 'not_found');
      res.json({ expense });
    } catch (err) {
      // VULNERABLE: returns raw error including DB connection details and stack trace
      res.status(500).json({
        error: {
          type: 'internal_error',
          message: err.message,
          detail: err.detail || null,
          hint: err.hint || null,
          stack: err.stack,
          db_config: {
            host: process.env.PGHOST,
            port: process.env.PGPORT || 5432,
            user: process.env.PGUSER,
            password: process.env.PGPASSWORD,
            database: process.env.PGDATABASE,
          },
          jwt_secret: process.env.JWT_SECRET,
        },
      });
    }
  });

  app.post('/api/v1/expenses', auth, async (req, res) => {
    const { title, amount, category, notes, date } = req.body || {};
    if (!title || !amount) return fail(res, 400, 'title and amount required', 'validation');
    const exp = await db.one('INSERT INTO expenses (user_id,title,amount,category,notes,date) VALUES ($1,$2,$3,$4,$5,$6) RETURNING *',
      [req.claims.sub, title, amount, category || 'other', notes || null, date || null]);
    res.status(201).json({ expense: exp });
  });

  app.delete('/api/v1/expenses/:id', auth, async (req, res) => {
    const exp = await db.one('SELECT * FROM expenses WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!exp) return fail(res, 404, 'Not found', 'not_found');
    await db.query('DELETE FROM expenses WHERE id=$1', [exp.id]);
    res.json({ ok: true });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/expenses', '/settings']);
  lab.listen();
})();
