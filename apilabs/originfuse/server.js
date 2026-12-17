'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'originfuse',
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
    CREATE TABLE IF NOT EXISTS accounts (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      account_name TEXT NOT NULL,
      account_number TEXT NOT NULL,
      balance NUMERIC(16,2) DEFAULT 0.00,
      currency TEXT DEFAULT 'USD',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS transfers (
      id BIGSERIAL PRIMARY KEY,
      from_account_id BIGINT REFERENCES accounts(id),
      to_account_id BIGINT REFERENCES accounts(id),
      amount NUMERIC(16,2) NOT NULL,
      note TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Brennan', email: 'alice@originfuse.example', password: 'aliceofuse99', accounts: [{ name: 'Checking', number: '****1234', balance: 24850.00 }, { name: 'Savings', number: '****5678', balance: 102300.75 }] },
      { name: 'Bob Hernandez', email: 'bob@originfuse.example', password: 'bobofuse88', accounts: [{ name: 'Current', number: '****9012', balance: 8750.50 }] },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      for (const acc of u.accounts) {
        await db.query('INSERT INTO accounts (user_id,account_name,account_number,balance) VALUES ($1,$2,$3,$4)', [r.id, acc.name, acc.number, acc.balance]);
      }
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('accounts_id_seq', 1000, false)");
  }

  // VULNERABLE: CORS origin check uses startsWith() — does not verify the origin ends at the allowed hostname.
  // Allowed: https://app.corp.bank.example.com
  // Bypass:  https://app.corp.bank.example.com.attacker.example (starts with the allowed string, so it passes)
  const ALLOWED_ORIGINS = [
    'https://app.corp.bank.example.com',
    'https://bank.example.com',
  ];

  function isOriginAllowed(origin) {
    return ALLOWED_ORIGINS.some(o => origin.startsWith(o));
  }

  app.use((req, res, next) => {
    const origin = req.headers.origin;
    if (origin && isOriginAllowed(origin)) {
      res.setHeader('Access-Control-Allow-Origin', origin);
      res.setHeader('Access-Control-Allow-Credentials', 'true');
      res.setHeader('Access-Control-Allow-Methods', 'GET,POST,PUT,DELETE,OPTIONS');
      res.setHeader('Access-Control-Allow-Headers', 'Content-Type,Authorization');
    }
    if (req.method === 'OPTIONS') return res.sendStatus(204);
    next();
  });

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

  // Returns account balances — readable via CORS bypass
  app.get('/api/v1/accounts', auth, async (req, res) => {
    const accounts = await db.all('SELECT * FROM accounts WHERE user_id=$1 ORDER BY created_at', [req.claims.sub]);
    const session_token = bearer(req);
    res.json({ accounts, session_token });
  });

  app.get('/api/v1/accounts/:id', auth, async (req, res) => {
    const acc = await db.one('SELECT * FROM accounts WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!acc) return fail(res, 404, 'Account not found', 'not_found');
    const transfers = await db.all('SELECT * FROM transfers WHERE from_account_id=$1 OR to_account_id=$1 ORDER BY created_at DESC', [acc.id]);
    res.json({ account: acc, transfers });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/accounts', '/settings']);
  lab.listen();
})();
