'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({ database: 'exrate' });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT DEFAULT 'user',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS exchange_rates (
      id BIGSERIAL PRIMARY KEY,
      base_currency TEXT NOT NULL,
      target_currency TEXT NOT NULL,
      rate NUMERIC(18,6) NOT NULL,
      synced_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS partner_rates (
      id INT PRIMARY KEY DEFAULT 1,
      rates JSONB NOT NULL DEFAULT '[]'
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const h1 = await bcrypt.hash('aliceex99', 10);
    const h2 = await bcrypt.hash('bobex88', 10);
    await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', ['Alice Vasquez', 'alice@exrate.example', h1, 'admin']);
    await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', ['Bob Iwamoto', 'bob@exrate.example', h2]);
    await db.query(`INSERT INTO exchange_rates (base_currency,target_currency,rate) VALUES ('USD','EUR',0.921),('USD','GBP',0.788),('USD','JPY',149.42),('EUR','USD',1.085),('GBP','USD',1.269)`);
    await db.query(`INSERT INTO partner_rates (id, rates) VALUES (1, '[{"base_currency":"USD","target_currency":"EUR","rate":0.921},{"base_currency":"USD","target_currency":"GBP","rate":0.788},{"base_currency":"USD","target_currency":"JPY","rate":149.42}]') ON CONFLICT DO NOTHING`);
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

  // ---- Mock currency partner API -----------------------------------------------
  app.get('/partner/rates', async (req, res) => {
    const cfg = await db.one('SELECT rates FROM partner_rates WHERE id=1');
    res.json({ rates: cfg ? cfg.rates : [] });
  });

  app.post('/partner/rates/configure', async (req, res) => {
    const { rates } = req.body || {};
    if (!Array.isArray(rates)) return fail(res, 400, 'rates must be an array', 'validation');
    await db.query('UPDATE partner_rates SET rates=$1 WHERE id=1', [JSON.stringify(rates)]);
    res.json({ ok: true, rates });
  });

  // ---- App endpoints -----------------------------------------------------------
  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email, password (8+) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/rates', auth, async (req, res) => {
    const rates = await db.all('SELECT * FROM exchange_rates ORDER BY base_currency, target_currency');
    res.json({ rates });
  });

  // Safe parameterized sync — the INSERTs use $1/$2 placeholders
  app.post('/api/v1/rates/sync', auth, async (req, res) => {
    const http = require('http');
    const partnerData = await new Promise((resolve, reject) => {
      http.get('http://localhost:3000/partner/rates', (r) => {
        let d = '';
        r.on('data', c => d += c);
        r.on('end', () => { try { resolve(JSON.parse(d)); } catch (e) { reject(e); } });
      }).on('error', reject);
    });

    let synced = 0;
    for (const r of (partnerData.rates || [])) {
      // Safe: parameterized INSERT — base_currency stored without injection here
      await db.query(
        'INSERT INTO exchange_rates (base_currency,target_currency,rate,synced_at) VALUES ($1,$2,$3,now())',
        [r.base_currency, r.target_currency, r.rate]
      );
      synced++;
    }
    res.json({ synced });
  });

  // VULNERABLE: analysis query uses the stored base_currency via string interpolation.
  // The INSERT was safe, but the ANALYZE query trusts the stored value, enabling
  // second-order SQL injection via a poisoned partner rate record.
  app.get('/api/v1/rates/analyze', auth, async (req, res) => {
    // Get the most recently synced base currency (tainted partner data)
    const last = await db.one('SELECT base_currency FROM exchange_rates ORDER BY synced_at DESC LIMIT 1');
    if (!last) return res.json({ analysis: [], message: 'No rates synced yet' });

    // UNSAFE: stored base_currency used in string interpolation
    const result = await db.pool.query(
      `SELECT base_currency, target_currency, rate, synced_at FROM exchange_rates WHERE base_currency = '${last.base_currency}' ORDER BY synced_at DESC`
    );
    res.json({ analysis: result.rows, base_used: last.base_currency });
  });

  app.post('/api/v1/convert', auth, async (req, res) => {
    const { from, to, amount } = req.body || {};
    if (!from || !to || !amount) return fail(res, 400, 'from, to, amount required', 'validation');
    const r = await db.one('SELECT rate FROM exchange_rates WHERE base_currency=$1 AND target_currency=$2 ORDER BY synced_at DESC LIMIT 1', [from, to]);
    if (!r) return fail(res, 404, `No rate found for ${from} -> ${to}`, 'not_found');
    res.json({ from, to, amount: parseFloat(amount), converted: parseFloat(amount) * r.rate, rate: r.rate });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/rates', '/settings']);
  lab.listen();
})();
