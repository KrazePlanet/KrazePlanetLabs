'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'tradeloop',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      wallet_balance NUMERIC(10,2) DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS items (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      description TEXT,
      rarity TEXT DEFAULT 'common',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS trades (
      id BIGSERIAL PRIMARY KEY,
      seller_id BIGINT REFERENCES users(id),
      buyer_id BIGINT REFERENCES users(id),
      item_id BIGINT REFERENCES items(id),
      price NUMERIC(10,2) NOT NULL,
      status TEXT DEFAULT 'open',
      listed_at TIMESTAMPTZ DEFAULT now(),
      completed_at TIMESTAMPTZ
    );
    CREATE TABLE IF NOT EXISTS wallet_transactions (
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
    const SEEDS = [
      { name: 'Apex Trader', email: 'apex@tradeloop.example', password: 'apextrade99', balance: 50.00 },
      { name: 'Shadow Market', email: 'shadow@tradeloop.example', password: 'shadowtrade88', balance: 200.00 },
      { name: 'Iron Guild', email: 'iron@tradeloop.example', password: 'irontrade77', balance: 15.00 },
      { name: 'Nova Exchange', email: 'nova@tradeloop.example', password: 'novatrade66', balance: 320.00 },
    ];
    const ids = [];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,wallet_balance) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.balance]);
      ids.push(r.id);
    }
    const ITEMS = [
      { owner: 1, name: 'Obsidian Blade', desc: 'A rare melee weapon from the Season 3 event.', rarity: 'rare' },
      { owner: 1, name: 'Neon Shield', desc: 'Glowing energy shield skin. Season 2 limited drop.', rarity: 'epic' },
      { owner: 2, name: 'Ghost Cloak', desc: 'Legendary stealth item — only 50 ever minted.', rarity: 'legendary' },
      { owner: 2, name: 'Fire Rune', desc: 'Common consumable rune. Boosts fire damage for 1 match.', rarity: 'common' },
      { owner: 3, name: 'Iron Helmet', desc: 'Standard tier-1 helmet. No bonus stats.', rarity: 'common' },
    ];
    const itemIds = [];
    for (const it of ITEMS) {
      const r = await db.one('INSERT INTO items (owner_id,name,description,rarity) VALUES ($1,$2,$3,$4) RETURNING id', [ids[it.owner - 1], it.name, it.desc, it.rarity]);
      itemIds.push(r.id);
    }
    // List two items for sale
    await db.query('INSERT INTO trades (seller_id,item_id,price,status) VALUES ($1,$2,$3,$4)', [ids[0], itemIds[0], 45.00, 'open']);
    await db.query('INSERT INTO trades (seller_id,item_id,price,status) VALUES ($1,$2,$3,$4)', [ids[1], itemIds[2], 180.00, 'open']);
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('items_id_seq', 1000, false)");
    await db.query("SELECT setval('trades_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash,wallet_balance) VALUES ($1,$2,$3,$4) RETURNING id,name,email,wallet_balance,created_at', [name, email, hash, 50.00]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, wallet_balance: u.wallet_balance } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,wallet_balance,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/marketplace', async (req, res) => {
    const trades = await db.all("SELECT t.*,i.name AS item_name,i.description,i.rarity,u.name AS seller_name FROM trades t LEFT JOIN items i ON i.id=t.item_id LEFT JOIN users u ON u.id=t.seller_id WHERE t.status='open' ORDER BY t.listed_at DESC", []);
    res.json({ trades });
  });

  app.get('/api/v1/items', auth, async (req, res) => {
    const items = await db.all('SELECT * FROM items WHERE owner_id=$1 ORDER BY rarity DESC', [req.claims.sub]);
    res.json({ items });
  });

  app.post('/api/v1/trades', auth, async (req, res) => {
    const { item_id, price } = req.body || {};
    if (!item_id || !price) return fail(res, 400, 'item_id and price required', 'validation');
    const item = await db.one('SELECT * FROM items WHERE id=$1 AND owner_id=$2', [item_id, req.claims.sub]);
    if (!item) return fail(res, 404, 'Item not found or not yours', 'not_found');
    const existing = await db.one("SELECT * FROM trades WHERE item_id=$1 AND status='open'", [item.id]);
    if (existing) return fail(res, 409, 'Item already listed for sale', 'conflict');
    const trade = await db.one('INSERT INTO trades (seller_id,item_id,price) VALUES ($1,$2,$3) RETURNING *', [req.claims.sub, item.id, price]);
    res.status(201).json({ trade });
  });

  // VULNERABLE: TOCTOU — balance read and deduct are separate queries with no row lock
  // Sending two concurrent accept requests can double-spend the wallet balance
  app.post('/api/v1/trades/:id/accept', auth, async (req, res) => {
    const trade = await db.one("SELECT t.*,i.name AS item_name,i.rarity FROM trades t LEFT JOIN items i ON i.id=t.item_id WHERE t.id=$1 AND t.status='open'", [req.params.id]);
    if (!trade) return fail(res, 404, 'Trade not found or already completed', 'not_found');
    if (trade.seller_id === req.claims.sub) return fail(res, 409, 'Cannot buy your own listing', 'conflict');

    // RACE WINDOW: read balance without locking the row
    const buyer = await db.one('SELECT * FROM users WHERE id=$1', [req.claims.sub]);
    if (buyer.wallet_balance < trade.price) return fail(res, 402, `Insufficient funds — need $${trade.price}, have $${buyer.wallet_balance}`, 'payment_required');

    // Brief delay that widens the TOCTOU window
    await new Promise(r => setTimeout(r, 40));

    // Deduct from buyer, pay seller, transfer item — no transaction or SELECT FOR UPDATE
    await db.query('UPDATE users SET wallet_balance=wallet_balance-$1 WHERE id=$2', [trade.price, buyer.id]);
    await db.query('UPDATE users SET wallet_balance=wallet_balance+$1 WHERE id=$2', [trade.price, trade.seller_id]);
    await db.query('UPDATE items SET owner_id=$1 WHERE id=$2', [buyer.id, trade.item_id]);
    await db.query("UPDATE trades SET status='completed',buyer_id=$1,completed_at=now() WHERE id=$2", [buyer.id, trade.id]);
    await db.query('INSERT INTO wallet_transactions (user_id,amount,type,reference_id) VALUES ($1,$2,$3,$4)', [buyer.id, -trade.price, 'trade_purchase', trade.id]);
    await db.query('INSERT INTO wallet_transactions (user_id,amount,type,reference_id) VALUES ($1,$2,$3,$4)', [trade.seller_id, trade.price, 'trade_sale', trade.id]);

    const updated = await db.one('SELECT wallet_balance FROM users WHERE id=$1', [buyer.id]);
    res.json({ ok: true, item: trade.item_name, price: trade.price, new_balance: updated.wallet_balance });
  });

  app.get('/api/v1/wallet/transactions', auth, async (req, res) => {
    const txns = await db.all('SELECT * FROM wallet_transactions WHERE user_id=$1 ORDER BY created_at DESC LIMIT 50', [req.claims.sub]);
    res.json({ transactions: txns });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/marketplace', '/inventory', '/settings']);
  lab.listen();
})();
