'use strict';
const bcrypt = require('bcryptjs');
const { graphql, buildSchema } = require('graphql');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const GQL_SCHEMA = buildSchema(`
  type User {
    id: ID!
    name: String!
    email: String!
    bio: String
    follower_count: Int!
    posts: [Post!]!
    followers: [User!]!
  }
  type Post {
    id: ID!
    content: String!
    created_at: String!
    author: User!
    comments: [Comment!]!
  }
  type Comment {
    id: ID!
    body: String!
    author: User!
  }
  type AuthPayload {
    token: String
    user: User
    error: String
  }
  type Query {
    me: User
    users(limit: Int): [User!]!
    posts(limit: Int): [Post!]!
    post(id: ID!): Post
  }
  type Mutation {
    login(email: String!, password: String!): AuthPayload!
    signup(name: String!, email: String!, password: String!): AuthPayload!
  }
`);

(async () => {
  const lab = await createLab({
    database: 'graphload',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      bio TEXT,
      follower_count INTEGER DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS follows (
      follower_id BIGINT REFERENCES users(id),
      following_id BIGINT REFERENCES users(id),
      PRIMARY KEY (follower_id, following_id)
    );
    CREATE TABLE IF NOT EXISTS posts (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      content TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS comments (
      id BIGSERIAL PRIMARY KEY,
      post_id BIGINT REFERENCES posts(id),
      user_id BIGINT REFERENCES users(id),
      body TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEED_USERS = [
      { name: 'Alex Morgan', email: 'alex.morgan@graphload.example', password: 'monday123', bio: 'Platform admin. Infrastructure & DevOps.' },
      { name: 'Bella Russo', email: 'bella.russo@graphload.example', password: 'Bella#2024', bio: 'UI/UX designer with 8 years experience.' },
      { name: 'Carlos Vega', email: 'carlos.vega@graphload.example', password: 'rugby2024', bio: 'Backend engineer, coffee addict.' },
    ];
    const SEED_POSTS = [
      { user: 0, content: 'Just pushed the Q4 deploy. All services green.' },
      { user: 0, content: 'Reminder: internal credentials rotation is due Friday. Please update your vault entries.' },
      { user: 1, content: 'New design system docs are live. Feedback welcome!' },
      { user: 2, content: 'Postgres query optimization tip: always EXPLAIN ANALYZE before adding indexes.' },
    ];
    const ids = [];
    for (const u of SEED_USERS) {
      const hash = await bcrypt.hash(u.password, 10);
      const row = await db.one('INSERT INTO users (name,email,password_hash,bio) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.bio]);
      ids.push(row.id);
    }
    for (const p of SEED_POSTS) {
      await db.query('INSERT INTO posts (user_id,content) VALUES ($1,$2)', [ids[p.user], p.content]);
    }
    await db.query('INSERT INTO follows VALUES ($1,$2) ON CONFLICT DO NOTHING', [ids[1], ids[0]]);
    await db.query('INSERT INTO follows VALUES ($1,$2) ON CONFLICT DO NOTHING', [ids[2], ids[0]]);
    for (const id of ids) {
      const fc = await db.val('SELECT COUNT(*) FROM follows WHERE following_id=$1', [id]);
      await db.query('UPDATE users SET follower_count=$1 WHERE id=$2', [Number(fc), id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('posts_id_seq', 1000, false)");
  }

  const rlStore = new Map();
  function clientIP(req) {
    return (req.headers['x-forwarded-for'] || '').split(',')[0].trim() || req.socket.remoteAddress || '127.0.0.1';
  }
  function httpRateLimit(req, res, next) {
    const ip = clientIP(req);
    const now = Date.now();
    let e = rlStore.get(ip) || { count: 0, reset: now + 60000 };
    if (now > e.reset) e = { count: 0, reset: now + 60000 };
    e.count++;
    rlStore.set(ip, e);
    if (e.count > 10) return fail(res, 429, 'Too many requests. Limit: 10 HTTP requests per minute per IP.', 'rate_limited');
    next();
  }

  function getToken(req) {
    const t = bearer(req);
    if (!t) return null;
    return tokens.verify(t);
  }

  function makeResolvers(claims) {
    const userById = async (id) => {
      const u = await db.one('SELECT * FROM users WHERE id=$1', [id]);
      if (!u) return null;
      return { ...u, posts: async () => { const rows = await db.all('SELECT * FROM posts WHERE user_id=$1 ORDER BY created_at DESC LIMIT 20', [u.id]); return rows.map(makePost); }, followers: async () => { const rows = await db.all('SELECT u.* FROM users u JOIN follows f ON f.follower_id=u.id WHERE f.following_id=$1', [u.id]); return rows.map(fu => ({ ...fu, posts: async () => [], followers: async () => [] })); } };
    };
    const makePost = (p) => ({ ...p, created_at: p.created_at ? p.created_at.toISOString() : null, author: async () => userById(p.user_id), comments: async () => { const rows = await db.all('SELECT * FROM comments WHERE post_id=$1', [p.id]); return rows.map(c => ({ ...c, author: async () => userById(c.user_id) })); } });
    return {
      me: async () => claims ? userById(claims.sub) : null,
      users: async ({ limit }) => { const rows = await db.all('SELECT * FROM users ORDER BY id LIMIT $1', [Math.min(limit || 20, 50)]); return rows.map(u => ({ ...u, posts: async () => [], followers: async () => [] })); },
      posts: async ({ limit }) => { const rows = await db.all('SELECT * FROM posts ORDER BY created_at DESC LIMIT $1', [Math.min(limit || 20, 50)]); return rows.map(makePost); },
      post: async ({ id }) => { const p = await db.one('SELECT * FROM posts WHERE id=$1', [id]); return p ? makePost(p) : null; },
      login: async ({ email, password }) => {
        const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
        if (!u || !await bcrypt.compare(password, u.password_hash)) return { error: 'Wrong email or password', token: null, user: null };
        return { token: tokens.sign({ sub: u.id }), user: { ...u, posts: async () => [], followers: async () => [] }, error: null };
      },
      signup: async ({ name, email, password }) => {
        if (!name || !email || !password || password.length < 8) return { error: 'name, email and password (8+ chars) required', token: null, user: null };
        const hash = await bcrypt.hash(password, 10);
        try {
          const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash]);
          return { token: tokens.sign({ sub: u.id }), user: { ...u, posts: async () => [], followers: async () => [] }, error: null };
        } catch { return { error: 'Email already registered', token: null, user: null }; }
      },
    };
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    const result = await makeResolvers(null).signup({ name, email, password });
    if (result.error) return fail(res, 409, result.error, 'conflict');
    res.status(201).json({ token: result.token, user: result.user });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const result = await makeResolvers(null).login({ email, password });
    if (result.error) return fail(res, 401, result.error, 'unauthorized');
    res.json({ token: result.token, user: result.user });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v1/me', (req, res) => {
    const claims = getToken(req);
    if (!claims) return fail(res, 401, 'Authentication required', 'unauthorized');
    makeResolvers(claims).me().then(u => u ? res.json({ user: u }) : fail(res, 401, 'User not found', 'unauthorized'));
  });

  app.get('/api/v1/feed', async (req, res) => {
    const claims = getToken(req);
    const posts = await makeResolvers(claims).posts({ limit: 20 });
    res.json({ posts });
  });

  // VULNERABLE: accepts batched array — rate limit counts HTTP requests, not operations
  app.post('/graphql', httpRateLimit, async (req, res) => {
    const claims = getToken(req);
    const body = req.body;
    const isBatch = Array.isArray(body);
    const operations = isBatch ? body : [body];
    const results = await Promise.all(operations.map(async (op) => {
      const { query, variables, operationName } = op || {};
      if (!query) return { errors: [{ message: 'query is required' }] };
      try { return await graphql({ schema: GQL_SCHEMA, source: query, variableValues: variables || {}, operationName, rootValue: makeResolvers(claims) }); }
      catch (e) { return { errors: [{ message: e.message }] }; }
    }));
    res.json(isBatch ? results : results[0]);
  });
  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/feed', '/settings']);
  lab.listen();
})();



