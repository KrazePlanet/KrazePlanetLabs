'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'voucherx',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      balance NUMERIC(10,2) DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS coupons (
      id BIGSERIAL PRIMARY KEY,
      code TEXT UNIQUE NOT NULL,
      description TEXT,
      discount_amount NUMERIC(10,2) NOT NULL,
      max_uses INTEGER NOT NULL DEFAULT 1,
      usage_count INTEGER NOT NULL DEFAULT 0,
      expires_at TIMESTAMPTZ,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS redemptions (
      id BIGSERIAL PRIMARY KEY,
      coupon_id BIGINT REFERENCES coupons(id),
      user_id BIGINT REFERENCES users(id),
      amount NUMERIC(10,2) NOT NULL,
      redeemed_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Morton', email: 'alice@voucherx.example', password: 'alicevoucher99' },
      { name: 'Bob Okafor', email: 'bob@voucherx.example', password: 'bobvoucher88' },
      { name: 'Carol Singh', email: 'carol@voucherx.example', password: 'carolvoucher77' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,balance) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, 10.00]);
    }
    const exp = new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString();
    await db.query('INSERT INTO coupons (code,description,discount_amount,max_uses,expires_at) VALUES ($1,$2,$3,$4,$5)', ['WELCOME10', 'New user welcome voucher — $10 off, one use only', 10.00, 1, exp]);
    await db.query('INSERT INTO coupons (code,description,discount_amount,max_uses,expires_at) VALUES ($1,$2,$3,$4,$5)', ['SAVE25', 'Seasonal discount — $25 off, max 5 uses total', 25.00, 5, exp]);
    await db.query('INSERT INTO coupons (code,description,discount_amount,max_uses,expires_at) VALUES ($1,$2,$3,$4,$5)', ['FLASH50', 'Flash promotion — $50 off, one redemption ever', 50.00, 1, exp]);
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('coupons_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,balance,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, balance: u.balance } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,balance,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/coupons', auth, async (req, res) => {
    const coupons = await db.all('SELECT id,code,description,discount_amount,max_uses,usage_count,expires_at FROM coupons ORDER BY id', []);
    res.json({ coupons });
  });

  app.get('/api/v1/redemptions', auth, async (req, res) => {
    const redemptions = await db.all('SELECT r.*,c.code FROM redemptions r LEFT JOIN coupons c ON c.id=r.coupon_id WHERE r.user_id=$1 ORDER BY r.redeemed_at DESC', [req.claims.sub]);
    res.json({ redemptions });
  });

  // VULNERABLE: non-atomic check-then-update — race condition allows over-redemption
  app.post('/api/v1/coupons/:code/redeem', auth, async (req, res) => {
    const coupon = await db.one('SELECT * FROM coupons WHERE code=$1', [req.params.code.toUpperCase()]);
    if (!coupon) return fail(res, 404, 'Coupon not found', 'not_found');
    if (coupon.expires_at && new Date(coupon.expires_at) < new Date()) return fail(res, 410, 'Coupon has expired', 'gone');

    // RACE WINDOW: check and update are separate queries — concurrent requests all see the same usage_count
    if (coupon.usage_count >= coupon.max_uses) return fail(res, 409, 'Coupon has reached its maximum uses', 'conflict');

    // Simulate a brief processing delay that widens the race window
    await new Promise(r => setTimeout(r, 50));

    await db.query('UPDATE coupons SET usage_count=usage_count+1 WHERE id=$1', [coupon.id]);
    await db.query('UPDATE users SET balance=balance+$1 WHERE id=$2', [coupon.discount_amount, req.claims.sub]);
    const redemption = await db.one('INSERT INTO redemptions (coupon_id,user_id,amount) VALUES ($1,$2,$3) RETURNING *', [coupon.id, req.claims.sub, coupon.discount_amount]);
    const user = await db.one('SELECT balance FROM users WHERE id=$1', [req.claims.sub]);
    res.status(201).json({ redemption, coupon_code: coupon.code, amount: coupon.discount_amount, new_balance: user.balance });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/coupons', '/settings']);
  lab.listen();
})();
