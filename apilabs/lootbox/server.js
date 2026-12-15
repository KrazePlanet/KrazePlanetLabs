'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const PRIZES = [
  { name: 'Common: 10 Coins', rarity: 'common', value: 10, weight: 50 },
  { name: 'Common: 25 Coins', rarity: 'common', value: 25, weight: 25 },
  { name: 'Rare: 100 Coins', rarity: 'rare', value: 100, weight: 15 },
  { name: 'Rare: 250 Coins', rarity: 'rare', value: 250, weight: 7 },
  { name: 'Epic: 500 Coins', rarity: 'epic', value: 500, weight: 2 },
  { name: 'Legendary: 2000 Coins', rarity: 'legendary', value: 2000, weight: 1 },
];

function rollPrize() {
  const total = PRIZES.reduce((s, p) => s + p.weight, 0);
  let r = Math.random() * total;
  for (const p of PRIZES) { r -= p.weight; if (r <= 0) return p; }
  return PRIZES[0];
}

(async () => {
  const lab = await createLab({
    database: 'lootbox',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      coin_balance INTEGER DEFAULT 0,
      last_free_box_at TIMESTAMPTZ,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS loot_history (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      prize_name TEXT NOT NULL,
      rarity TEXT NOT NULL,
      coins_won INTEGER NOT NULL,
      box_type TEXT DEFAULT 'free',
      opened_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'GrindKing', email: 'grindking@lootbox.example', password: 'grindking99', coins: 350 },
      { name: 'LuckyAce', email: 'luckyace@lootbox.example', password: 'luckyace88', coins: 1250 },
      { name: 'VaultHunter', email: 'vaulthunter@lootbox.example', password: 'vaulthunter77', coins: 80 },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,coin_balance) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, u.coins]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('loot_history_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,coin_balance,last_free_box_at,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, coin_balance: u.coin_balance, last_free_box_at: u.last_free_box_at } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,coin_balance,last_free_box_at,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/loot/history', auth, async (req, res) => {
    const history = await db.all('SELECT * FROM loot_history WHERE user_id=$1 ORDER BY opened_at DESC LIMIT 50', [req.claims.sub]);
    res.json({ history });
  });

  // VULNERABLE: non-atomic daily check — concurrent requests all pass before any update lands
  app.post('/api/v1/lootbox/open', auth, async (req, res) => {
    const user = await db.one('SELECT * FROM users WHERE id=$1', [req.claims.sub]);

    // Check daily limit — RACE WINDOW: read and update are separate queries
    const today = new Date().toISOString().slice(0, 10);
    const lastOpened = user.last_free_box_at ? new Date(user.last_free_box_at).toISOString().slice(0, 10) : null;
    if (lastOpened === today) return fail(res, 429, 'Daily free box already opened. Come back tomorrow!', 'rate_limited');

    // Artificial delay that widens the race window between check and update
    await new Promise(r => setTimeout(r, 60));

    const prize = rollPrize();
    await db.query('UPDATE users SET last_free_box_at=now(), coin_balance=coin_balance+$1 WHERE id=$2', [prize.value, user.id]);
    const loot = await db.one('INSERT INTO loot_history (user_id,prize_name,rarity,coins_won,box_type) VALUES ($1,$2,$3,$4,$5) RETURNING *', [user.id, prize.name, prize.rarity, prize.value, 'free']);
    const updated = await db.one('SELECT coin_balance FROM users WHERE id=$1', [user.id]);
    res.status(201).json({ prize: { name: prize.name, rarity: prize.rarity, coins: prize.value }, new_balance: updated.coin_balance, loot_id: loot.id });
  });

  // Paid box — no race condition, deducts coins atomically
  app.post('/api/v1/lootbox/buy', auth, async (req, res) => {
    const COST = 100;
    const updated = await db.one('UPDATE users SET coin_balance=coin_balance-$1 WHERE id=$2 AND coin_balance>=$1 RETURNING coin_balance', [COST, req.claims.sub]);
    if (!updated) return fail(res, 402, 'Not enough coins (need 100)', 'payment_required');
    const prize = rollPrize();
    await db.query('UPDATE users SET coin_balance=coin_balance+$1 WHERE id=$2', [prize.value, req.claims.sub]);
    const loot = await db.one('INSERT INTO loot_history (user_id,prize_name,rarity,coins_won,box_type) VALUES ($1,$2,$3,$4,$5) RETURNING *', [req.claims.sub, prize.name, prize.rarity, prize.value, 'paid']);
    const final = await db.one('SELECT coin_balance FROM users WHERE id=$1', [req.claims.sub]);
    res.status(201).json({ prize: { name: prize.name, rarity: prize.rarity, coins: prize.value }, new_balance: final.coin_balance, loot_id: loot.id });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/play', '/settings']);
  lab.listen();
})();
