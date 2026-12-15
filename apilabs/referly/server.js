'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'referly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      referral_code TEXT UNIQUE,
      referred_by BIGINT REFERENCES users(id),
      credit_balance NUMERIC(10,2) DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS referrals (
      id BIGSERIAL PRIMARY KEY,
      referrer_id BIGINT REFERENCES users(id),
      referee_id BIGINT REFERENCES users(id),
      status TEXT DEFAULT 'pending',
      referrer_credit NUMERIC(10,2) DEFAULT 10,
      referee_credit NUMERIC(10,2) DEFAULT 5,
      claimed_at TIMESTAMPTZ,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS credit_transactions (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      amount NUMERIC(10,2) NOT NULL,
      type TEXT NOT NULL,
      reference_id BIGINT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const makeCode = (name) => name.toUpperCase().replace(/\s/g,'').substring(0,6) + Math.floor(Math.random()*900+100);
    const SEEDS = [
      { name: 'Alice Nkosi', email: 'alice@referly.example', password: 'aliceref99', credits: 25.00 },
      { name: 'Bob Tanaka', email: 'bob@referly.example', password: 'bobref88', credits: 15.00 },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const code = makeCode(u.name);
      await db.query('INSERT INTO users (name,email,password_hash,referral_code,credit_balance) VALUES ($1,$2,$3,$4,$5)', [u.name, u.email, hash, code, u.credits]);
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

  function makeCode(name) {
    return name.toUpperCase().replace(/\s/g,'').substring(0,6) + Math.floor(Math.random()*900+100);
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  // Signup accepts an optional referral_code — no rate limiting, no IP check, no abuse detection
  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password, referral_code } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const myCode = makeCode(name);

    let referrerId = null;
    if (referral_code) {
      const referrer = await db.one('SELECT * FROM users WHERE referral_code=$1', [referral_code.toUpperCase()]);
      if (referrer) referrerId = referrer.id;
    }

    const u = await db.one('INSERT INTO users (name,email,password_hash,referral_code,referred_by) VALUES ($1,$2,$3,$4,$5) RETURNING id,name,email,referral_code,credit_balance,created_at', [name, email, hash, myCode, referrerId]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, referral_code: u.referral_code, credit_balance: u.credit_balance } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,referral_code,credit_balance,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/referrals', auth, async (req, res) => {
    const referrals = await db.all('SELECT r.*,u.name AS referee_name,u.email AS referee_email FROM referrals r LEFT JOIN users u ON u.id=r.referee_id WHERE r.referrer_id=$1 ORDER BY r.created_at DESC', [req.claims.sub]);
    res.json({ referrals });
  });

  // VULNERABLE: no rate limiting on signup + no cooldown on claim = referral farming
  // Any newly signed-up user can claim referral credit immediately after signup
  app.post('/api/v1/referrals/claim', auth, async (req, res) => {
    const me = await db.one('SELECT * FROM users WHERE id=$1', [req.claims.sub]);
    if (!me) return fail(res, 404, 'User not found', 'not_found');
    if (!me.referred_by) return fail(res, 400, 'No referral code was used during signup', 'validation');

    const existing = await db.one('SELECT * FROM referrals WHERE referee_id=$1', [me.id]);
    if (existing) return fail(res, 409, 'Referral reward already claimed', 'conflict');

    const REFERRER_CREDIT = 10.00;
    const REFEREE_CREDIT = 5.00;

    const ref = await db.one('INSERT INTO referrals (referrer_id,referee_id,status,referrer_credit,referee_credit,claimed_at) VALUES ($1,$2,$3,$4,$5,now()) RETURNING *', [me.referred_by, me.id, 'completed', REFERRER_CREDIT, REFEREE_CREDIT]);
    await db.query('UPDATE users SET credit_balance=credit_balance+$1 WHERE id=$2', [REFERRER_CREDIT, me.referred_by]);
    await db.query('UPDATE users SET credit_balance=credit_balance+$1 WHERE id=$2', [REFEREE_CREDIT, me.id]);
    await db.query('INSERT INTO credit_transactions (user_id,amount,type,reference_id) VALUES ($1,$2,$3,$4)', [me.referred_by, REFERRER_CREDIT, 'referral_earned', ref.id]);
    await db.query('INSERT INTO credit_transactions (user_id,amount,type,reference_id) VALUES ($1,$2,$3,$4)', [me.id, REFEREE_CREDIT, 'referral_bonus', ref.id]);

    const updated = await db.one('SELECT credit_balance FROM users WHERE id=$1', [me.id]);
    res.status(201).json({ referral: ref, your_credit: REFEREE_CREDIT, new_balance: updated.credit_balance });
  });

  app.get('/api/v1/transactions', auth, async (req, res) => {
    const txns = await db.all('SELECT * FROM credit_transactions WHERE user_id=$1 ORDER BY created_at DESC LIMIT 50', [req.claims.sub]);
    res.json({ transactions: txns });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/referrals', '/settings']);
  lab.listen();
})();
