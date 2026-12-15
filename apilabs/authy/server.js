'use strict';
// Authy - personal finance dashboard
// (Broken Authentication: OTP brute force — missing lockout on /auth/verify, Medium)
//
// Login is a two-step flow:
//   1. POST /api/v1/auth/login → password check → 4-digit OTP stored in DB,
//      returns { session_token, requires_otp: true }
//   2. POST /api/v1/auth/verify → OTP check → JWT
//
// The verify endpoint has NO lockout and NO delay. An attacker who knows a
// victim's password (or uses the same approach on their own account) can try
// all 10 000 OTPs (0000–9999) in roughly 100 seconds to bypass 2FA.
//
// If you created your own account, the OTP is stored server-side — there is no
// real email delivery. Brute-force is the only way to complete login.
//
// Fix: add an attempt counter per session_token; lock after 5 wrong guesses and
// expire the pending session. Add a minimum 300 ms delay per attempt.

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const ACCOUNT_TYPES = ['Checking', 'Savings', 'Credit Card'];
const MERCHANTS = ['Tesco', 'Uber', 'Netflix', 'Sainsbury\'s', 'Spotify', 'Deliveroo', 'Amazon', 'Pret A Manger', 'TfL', 'Google Play'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS pending_sessions (
    id SERIAL PRIMARY KEY,
    session_token VARCHAR(64) NOT NULL UNIQUE,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    otp CHAR(4) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at TIMESTAMPTZ NOT NULL DEFAULT now() + interval '10 minutes'
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS accounts (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(60) NOT NULL,
    account_number VARCHAR(20) NOT NULL,
    sort_code VARCHAR(10) NOT NULL,
    account_type VARCHAR(20) NOT NULL,
    balance NUMERIC(12,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS transactions (
    id SERIAL PRIMARY KEY,
    account_id INT NOT NULL REFERENCES accounts(id) ON DELETE CASCADE,
    description VARCHAR(120) NOT NULL,
    amount NUMERIC(10,2) NOT NULL,
    balance_after NUMERIC(12,2) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
}

function randomAccountNumber() {
  return String(Math.floor(10000000 + Math.random() * 90000000));
}
function randomSortCode() {
  const n = () => String(Math.floor(10 + Math.random() * 90));
  return `${n()}-${n()}-${n()}`;
}

async function seedUserAccounts(db, userId) {
  const checking = await db.one(
    'INSERT INTO accounts (user_id, name, account_number, sort_code, account_type, balance) VALUES ($1,$2,$3,$4,$5,$6) RETURNING *',
    [userId, 'Current Account', randomAccountNumber(), randomSortCode(), 'Checking', (1200 + Math.random() * 3000).toFixed(2)]
  );
  const savings = await db.one(
    'INSERT INTO accounts (user_id, name, account_number, sort_code, account_type, balance) VALUES ($1,$2,$3,$4,$5,$6) RETURNING *',
    [userId, 'Savings Account', randomAccountNumber(), randomSortCode(), 'Savings', (5000 + Math.random() * 15000).toFixed(2)]
  );
  // 8 recent transactions on checking
  let bal = Number(checking.balance);
  const txs = [
    ['Salary - Employer Ltd', 3200, 1], ['Tesco', -42.17, 2], ['TfL', -4.50, 3],
    ['Netflix', -17.99, 4], ['Uber', -12.40, 5], ['Amazon', -89.00, 6],
    ['Deliveroo', -28.50, 7], ['Pret A Manger', -7.80, 8],
  ];
  for (const [desc, amt, daysAgo] of txs) {
    bal = +(bal + amt).toFixed(2);
    await db.query(
      "INSERT INTO transactions (account_id, description, amount, balance_after, created_at) VALUES ($1,$2,$3,$4, now() - ($5 || ' days')::interval)",
      [checking.id, desc, amt, bal, String(daysAgo)]
    );
  }
  // 2 on savings
  await db.query(
    "INSERT INTO transactions (account_id, description, amount, balance_after, created_at) VALUES ($1,$2,$3,$4, now() - '14 days'::interval)",
    [savings.id, 'Standing order from Current', 500, Number(savings.balance)]
  );
}

(async () => {
  const lab = await createLab({
    database: 'authy',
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

  const meView = (u) => ({ id: u.id, name: u.name, email: u.email });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });
  const acctView = (a) => ({ id: a.id, name: a.name, account_number: a.account_number, sort_code: a.sort_code, account_type: a.account_type, balance: a.balance });
  const txView = (t) => ({ id: t.id, description: t.description, amount: t.amount, balance_after: t.balance_after, created_at: t.created_at });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name.slice(0, 100), email, bcrypt.hashSync(password, 10)]);
    await seedUserAccounts(db, u.id);
    res.status(201).json({ ok: true, message: 'Account created. Please sign in.' });
  });

  // Step 1: password check → pending session + OTP.
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    // Clean up expired pending sessions.
    await db.query('DELETE FROM pending_sessions WHERE user_id=$1 OR expires_at < now()', [u.id]);
    const sessionToken = crypto.randomBytes(32).toString('hex');
    const otp = String(Math.floor(Math.random() * 10000)).padStart(4, '0');
    await db.query('INSERT INTO pending_sessions (session_token, user_id, otp) VALUES ($1,$2,$3)', [sessionToken, u.id, otp]);
    // Mask email: a***@example.com
    const [local, domain] = u.email.split('@');
    const masked = local[0] + '***@' + domain;
    res.json({ session_token: sessionToken, requires_otp: true, masked_email: masked });
  });

  // Step 2: OTP check. ⚠ VULNERABLE: no lockout, no delay.
  app.post('/api/v1/auth/verify', async (req, res) => {
    const b = req.body || {};
    const sessionToken = String(b.session_token || '');
    const otp = String(b.otp || '').padStart(4, '0');
    const ps = await db.one('SELECT * FROM pending_sessions WHERE session_token=$1 AND expires_at > now()', [sessionToken]);
    if (!ps) return fail(res, 401, 'Invalid or expired session. Please log in again.', 'unauthorized');
    if (ps.otp !== otp) return fail(res, 401, 'Incorrect verification code.', 'unauthorized');
    await db.query('DELETE FROM pending_sessions WHERE id = $1', [ps.id]);
    const u = await db.one('SELECT * FROM users WHERE id = $1', [ps.user_id]);
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));

  app.get('/api/v1/accounts', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM accounts WHERE user_id=$1 ORDER BY created_at', [req.user.id]);
    res.json({ accounts: rows.map(acctView) });
  });
  app.get('/api/v1/accounts/:id/transactions', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const a = id && await db.one('SELECT * FROM accounts WHERE id=$1 AND user_id=$2', [id, req.user.id]);
    if (!a) return fail(res, 404, 'Account not found.', 'not_found');
    const rows = await db.all('SELECT * FROM transactions WHERE account_id=$1 ORDER BY created_at DESC LIMIT 50', [a.id]);
    res.json({ account: acctView(a), transactions: rows.map(txView) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/login', '/signup', '/verify', '/accounts', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
