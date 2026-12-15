'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'stockrun',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      credits INTEGER DEFAULT 500,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS products (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      description TEXT,
      price INTEGER NOT NULL,
      stock INTEGER NOT NULL DEFAULT 0,
      max_per_user INTEGER,
      sale_type TEXT DEFAULT 'regular',
      sale_ends_at TIMESTAMPTZ,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS orders (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      product_id BIGINT REFERENCES products(id),
      quantity INTEGER NOT NULL DEFAULT 1,
      unit_price INTEGER NOT NULL,
      ordered_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Chen', email: 'alice@stockrun.example', password: 'alicestock99' },
      { name: 'Bob Patel', email: 'bob@stockrun.example', password: 'bobstock88' },
      { name: 'Carol Reyes', email: 'carol@stockrun.example', password: 'carolstock77' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,credits) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, 500]);
    }
    const saleEnd = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();
    const PRODUCTS = [
      { name: 'AeroMax Pro Headphones', desc: 'Limited-edition wireless headphones. 50 units only.', price: 80, stock: 50, max_per_user: null, type: 'flash', ends: saleEnd },
      { name: 'Velox SSD 2TB', desc: 'High-speed NVMe. Only 30 units at this price.', price: 60, stock: 30, max_per_user: null, type: 'flash', ends: saleEnd },
      { name: 'UltraBook Stand', desc: 'Aluminium laptop stand. No purchase limit.', price: 25, stock: 200, max_per_user: 2, type: 'regular', ends: null },
      { name: 'USB-C Hub 10-Port', desc: 'Multi-port hub. Max 1 per user.', price: 35, stock: 100, max_per_user: 1, type: 'regular', ends: null },
    ];
    for (const p of PRODUCTS) {
      await db.query('INSERT INTO products (name,description,price,stock,max_per_user,sale_type,sale_ends_at) VALUES ($1,$2,$3,$4,$5,$6,$7)', [p.name, p.desc, p.price, p.stock, p.max_per_user, p.type, p.ends]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('products_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,credits,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, credits: u.credits } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,credits,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/products', async (req, res) => {
    const products = await db.all("SELECT * FROM products WHERE stock > 0 ORDER BY sale_type DESC, id", []);
    res.json({ products });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const orders = await db.all('SELECT o.*,p.name AS product_name FROM orders o LEFT JOIN products p ON p.id=o.product_id WHERE o.user_id=$1 ORDER BY o.ordered_at DESC', [req.claims.sub]);
    res.json({ orders });
  });

  // VULNERABLE: flash sale items have no per-user purchase limit enforced
  // Regular items check max_per_user but flash sale items skip the check entirely
  app.post('/api/v1/products/:id/buy', auth, async (req, res) => {
    const product = await db.one('SELECT * FROM products WHERE id=$1', [req.params.id]);
    if (!product) return fail(res, 404, 'Product not found', 'not_found');
    if (product.stock <= 0) return fail(res, 409, 'Out of stock', 'conflict');

    // Per-user limit enforced only for regular products
    if (product.sale_type === 'regular' && product.max_per_user) {
      const bought = await db.val('SELECT COUNT(*) FROM orders WHERE user_id=$1 AND product_id=$2', [req.claims.sub, product.id]);
      if (Number(bought) >= product.max_per_user) return fail(res, 409, `Limit of ${product.max_per_user} per customer reached`, 'conflict');
    }

    const user = await db.one('SELECT * FROM users WHERE id=$1', [req.claims.sub]);
    if (user.credits < product.price) return fail(res, 402, 'Insufficient credits', 'payment_required');

    await db.query('UPDATE products SET stock=stock-1 WHERE id=$1 AND stock>0', [product.id]);
    await db.query('UPDATE users SET credits=credits-$1 WHERE id=$2', [product.price, user.id]);
    const order = await db.one('INSERT INTO orders (user_id,product_id,quantity,unit_price) VALUES ($1,$2,1,$3) RETURNING *', [user.id, product.id, product.price]);
    res.status(201).json({ order, product_name: product.name, credits_remaining: user.credits - product.price });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/products', '/orders', '/settings']);
  lab.listen();
})();
