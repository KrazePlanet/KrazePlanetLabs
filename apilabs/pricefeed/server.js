'use strict';
const bcrypt = require('bcryptjs');
const http = require('http');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

function httpGet(url) {
  return new Promise((resolve, reject) => {
    http.get(url, (r) => {
      let d = '';
      r.on('data', c => d += c);
      r.on('end', () => { try { resolve(JSON.parse(d)); } catch (e) { reject(e); } });
    }).on('error', reject);
  });
}

(async () => {
  const lab = await createLab({ database: 'pricefeed' });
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
    CREATE TABLE IF NOT EXISTS products (
      id BIGSERIAL PRIMARY KEY,
      sku TEXT UNIQUE NOT NULL,
      name TEXT NOT NULL,
      description TEXT,
      price NUMERIC(12,2),
      promo_label TEXT,
      synced_at TIMESTAMPTZ
    );
    CREATE TABLE IF NOT EXISTS partner_config (
      id INT PRIMARY KEY DEFAULT 1,
      catalog JSONB NOT NULL DEFAULT '[]'
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const hash = await bcrypt.hash('aliceprice99', 10);
    await db.query('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3)', ['Alice Chen', 'alice@pricefeed.example', hash]);
    await db.query("INSERT INTO products (sku,name,description,price,promo_label) VALUES ('WGT-001','Widget Pro','Professional-grade widget',49.99,'Best seller!'),('WGT-002','Widget Lite','Compact everyday widget',19.99,'New arrival'),('WGT-003','Widget Max','Enterprise widget bundle',199.99,'Limited time offer') ON CONFLICT DO NOTHING");
    await db.query(`INSERT INTO partner_config (id, catalog) VALUES (1, '[{"sku":"WGT-001","label":"Best seller!","price":49.99},{"sku":"WGT-002","label":"New arrival","price":19.99},{"sku":"WGT-003","label":"Limited time offer","price":199.99}]') ON CONFLICT DO NOTHING`);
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

  // ---- Mock partner pricing API (simulates the external service) ---------------
  // GET /partner/prices — what the app fetches during sync
  app.get('/partner/prices', async (req, res) => {
    const cfg = await db.one('SELECT catalog FROM partner_config WHERE id=1');
    res.json({ prices: cfg ? cfg.catalog : [] });
  });

  // POST /partner/prices/configure — student controls what the partner returns
  app.post('/partner/prices/configure', async (req, res) => {
    const { catalog } = req.body || {};
    if (!Array.isArray(catalog)) return fail(res, 400, 'catalog must be an array', 'validation');
    await db.query('UPDATE partner_config SET catalog=$1 WHERE id=1', [JSON.stringify(catalog)]);
    res.json({ ok: true, catalog });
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

  // VULNERABLE: sync fetches from partner and stores promo_label WITHOUT sanitizing.
  // The label is later rendered as innerHTML in the storefront, enabling stored XSS.
  app.post('/api/v1/sync', auth, async (req, res) => {
    let partnerData;
    try {
      partnerData = await httpGet('http://localhost:3000/partner/prices');
    } catch (e) {
      return fail(res, 502, 'Partner API unavailable', 'partner_error');
    }

    for (const item of (partnerData.prices || [])) {
      await db.query(
        'UPDATE products SET promo_label=$1, price=$2, synced_at=now() WHERE sku=$3',
        [item.label, item.price, item.sku]
      );
    }
    const products = await db.all('SELECT id,sku,name,description,price,promo_label,synced_at FROM products ORDER BY id');
    res.json({ synced: products.length, products });
  });

  app.get('/api/v1/products', auth, async (req, res) => {
    const products = await db.all('SELECT id,sku,name,description,price,promo_label,synced_at FROM products ORDER BY id');
    res.json({ products });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/products', '/settings']);
  lab.listen();
})();
