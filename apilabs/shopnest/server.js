'use strict';
// ============================================================
// Shopnest - online homeware shop on GraphQL (Broken Object Level Authorization, Medium)
//
// Objects have Relay-style global IDs: base64("Order:1042") = "T3JkZXI6MTA0Mg==".
// They look opaque, but they are just base64 of <Type>:<number>.
//
//   order(id: ...)   checks the order is yours  -> "Order not found"
//   node(id: ...)    the generic Relay refetch field, used by the order page,
//                    resolves an Order by id only - no owner check.
// Decode your own ID, change the number, re-encode it and ask node() for it:
// other customers' orders, delivery addresses and gift messages come back.
//
// Fix: every resolver that turns an ID into an object must authorize it -
// node() included. Opaque-looking IDs are not access control.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { graphql, buildSchema, GraphQLError } = require('graphql');
const { createLab } = require('../_shared/lab');

// Other customers in every student's copy (fictional people and addresses).
const CUSTOMERS = [
  { name: 'Olivia Brennan', email: 'olivia.brennan@mailbox.example', addr: ['Flat 3, 41 Larch Road', 'Bristol', 'BS7 9QT'], orders: [
    ['delivered', [['Linen duvet set - king', 1, 89], ['Ceramic table lamp', 1, 54]], 'Card', ''],
    ['shipped', [['Engraved silver photo frame', 1, 42], ['Gift wrap', 1, 4]], 'PayPal', 'Happy anniversary - 10 years! Please do not tell Ben the surprise is in Lisbon.'],
  ] },
  { name: 'Daniel Okoro', email: 'd.okoro@postbox.example', addr: ['12 Willow Mews', 'Leeds', 'LS6 2JP'], orders: [
    ['processing', [['Blackout curtains (pair)', 2, 38], ['Baby monitor', 1, 79]], 'Card', ''],
  ] },
  { name: 'Hannah Kowalski', email: 'hannah.k@inbox.example', addr: ['7 Orchard Lane, Little Barford', 'St Neots', 'PE19 6YL'], orders: [
    ['delivered', [['Cast iron casserole dish', 1, 65]], 'Card', ''],
    ['shipped', [['Door lock (smart, keyless)', 1, 149]], 'Card', 'Leave with neighbour at no. 9 - key safe code is in the app.'],
  ] },
  { name: 'Rhys Morgan', email: 'rhys.morgan@mailhub.example', addr: ['58 Harbour Street', 'Cardiff', 'CF10 4PA'], orders: [
    ['delivered', [['Velvet armchair - green', 1, 289]], 'Klarna', 'Birthday gift for Sam - hide the receipt!'],
  ] },
];
const MINE = [
  ['delivered', [['Scented candle - fig', 2, 18], ['Cotton throw', 1, 35]], 'Card', ''],
  ['shipped', [['Glass storage jars (set of 4)', 1, 24]], 'Card', ''],
  ['processing', [['Bamboo bath mat', 1, 22], ['Waffle towels (pair)', 1, 28]], 'PayPal', ''],
];

const typeDefs = `
  "Anything with a global ID."
  interface Node { id: ID! }

  type User implements Node {
    id: ID!
    name: String!
    email: String!
    orders: [Order!]!
  }

  type OrderItem { name: String! quantity: Int! unitPrice: Float! }
  type Address { name: String! line1: String! city: String! postcode: String! }
  type Customer { name: String! email: String! }

  type Order implements Node {
    id: ID!
    number: String!
    status: String!
    placedAt: String!
    items: [OrderItem!]!
    total: Float!
    paymentMethod: String!
    giftMessage: String
    shippingAddress: Address!
    customer: Customer!
  }

  type AuthPayload { token: String! user: User! }

  type Query {
    "The signed-in user."
    viewer: User
    "One of your orders."
    order(id: ID!): Order
    "Refetch any object by its global ID (Relay)."
    node(id: ID!): Node
  }

  type Mutation {
    signup(name: String!, email: String!, password: String!): AuthPayload!
    login(email: String!, password: String!): AuthPayload!
  }
`;

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    contact_email VARCHAR(190),
    password_hash VARCHAR(255),
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS orders (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    status VARCHAR(16) NOT NULL,
    items JSONB NOT NULL,
    total NUMERIC(10,2) NOT NULL,
    payment_method VARCHAR(20) NOT NULL,
    gift_message VARCHAR(300),
    ship_name VARCHAR(100) NOT NULL,
    ship_line1 VARCHAR(160) NOT NULL,
    ship_city VARCHAR(80) NOT NULL,
    ship_postcode VARCHAR(12) NOT NULL,
    placed_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM orders_id_seq') < 1000) await db.query(`SELECT setval('orders_id_seq', 1000 + floor(random() * 60)::int)`);
  if (await db.val('SELECT last_value FROM users_id_seq') < 700) await db.query(`SELECT setval('users_id_seq', 700 + floor(random() * 60)::int)`);
}

const toGlobalId = (type, id) => Buffer.from(`${type}:${id}`, 'utf8').toString('base64');
function fromGlobalId(gid) {
  const m = /^(Order|User):(\d{1,9})$/.exec(Buffer.from(String(gid), 'base64').toString('utf8'));
  if (!m) throw new GraphQLError('Invalid ID.', { extensions: { code: 'BAD_USER_INPUT' } });
  return { type: m[1], id: Number(m[2]) };
}
const gqlError = (message, code) => new GraphQLError(message, { extensions: { code } });

(async () => {
  const lab = await createLab({
    database: 'shopnest',
    error: (status, message) => ({ errors: [{ message }] }),
  });
  const { app, db, tokens } = lab;
  await installSchema(db);
  const schema = buildSchema(typeDefs);

  const orderView = (o) => ({
    __typename: 'Order',
    id: toGlobalId('Order', o.id),
    number: `SN-${o.id}`,
    status: o.status,
    placedAt: o.placed_at.toISOString(),
    items: o.items.map((x) => ({ name: x[0], quantity: x[1], unitPrice: x[2] })),
    total: Number(o.total),
    paymentMethod: o.payment_method,
    giftMessage: o.gift_message || null,
    shippingAddress: { name: o.ship_name, line1: o.ship_line1, city: o.ship_city, postcode: o.ship_postcode },
    customer: { name: o.owner_name, email: o.owner_email },
  });
  const ORDER_SQL = `SELECT o.*, u.name AS owner_name, COALESCE(u.email, u.contact_email) AS owner_email FROM orders o JOIN users u ON u.id = o.owner_id`;
  const userView = (u) => ({
    __typename: 'User',
    id: toGlobalId('User', u.id),
    name: u.name,
    email: u.email,
    orders: async () => (await db.all(`${ORDER_SQL} WHERE o.owner_id = $1 ORDER BY o.id DESC`, [u.id])).map(orderView),
  });
  const needUser = (ctx) => { if (!ctx.user) throw gqlError('You must be signed in.', 'UNAUTHENTICATED'); return ctx.user; };
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: userView(u) });

  // Signup: other customers' orders are numbered in between the student's.
  async function createAccount(c, { name, email, hash }) {
    const me = (await c.query('INSERT INTO users (name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await c.query('UPDATE users SET sandbox = id WHERE id = $1', [me.id]);
    const queue = [];
    for (const cu of CUSTOMERS) {
      const uid = (await c.query("INSERT INTO users (name, contact_email, sandbox, created_at) VALUES ($1,$2,$3, now() - interval '200 days') RETURNING id", [cu.name, cu.email, me.id])).rows[0].id;
      cu.orders.forEach((o) => queue.push({ owner: uid, addr: [cu.name, ...cu.addr], o }));
    }
    MINE.forEach((o) => queue.push({ owner: me.id, addr: [name, '22 Example Street', 'London', 'N1 7AA'], o }));
    for (let i = queue.length - 1; i > 0; i--) { const j = crypto.randomInt(i + 1); [queue[i], queue[j]] = [queue[j], queue[i]]; }
    for (const [k, q] of queue.entries()) {
      const [status, items, pay, gift] = q.o;
      const total = items.reduce((s, x) => s + x[1] * x[2], 0) + 3.95;
      await c.query(`INSERT INTO orders (owner_id, sandbox, status, items, total, payment_method, gift_message, ship_name, ship_line1, ship_city, ship_postcode, placed_at)
        VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11, now() - ($12 || ' days')::interval)`,
      [q.owner, me.id, status, JSON.stringify(items), total, pay, gift || null, ...q.addr, String((queue.length - k) * 3)]);
    }
    return me;
  }

  const root = {
    viewer: (args, ctx) => (ctx.user ? userView(ctx.user) : null),

    // Correct: only your own orders.
    order: async ({ id }, ctx) => {
      const user = needUser(ctx);
      const g = fromGlobalId(id);
      if (g.type !== 'Order') throw gqlError('Order not found.', 'NOT_FOUND');
      const o = await db.one(`${ORDER_SQL} WHERE o.id = $1 AND o.owner_id = $2`, [g.id, user.id]);
      if (!o) throw gqlError('Order not found.', 'NOT_FOUND');
      return orderView(o);
    },

    // ⚠ VULNERABLE (BOLA): Orders are resolved by id alone. (User nodes are
    //    checked; the sandbox filter only keeps students apart.)
    node: async ({ id }, ctx) => {
      const user = needUser(ctx);
      const g = fromGlobalId(id);
      if (g.type === 'User') return g.id === user.id ? userView(user) : null;
      const o = await db.one(`${ORDER_SQL} WHERE o.id = $1 AND o.sandbox = $2`, [g.id, user.sandbox]);
      return o ? orderView(o) : null;
    },

    signup: async ({ name, email, password }) => {
      name = name.trim().slice(0, 100);
      email = email.trim().toLowerCase();
      if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) throw gqlError('Name and a valid email are required.', 'BAD_USER_INPUT');
      if (password.length < 8) throw gqlError('Password must be at least 8 characters.', 'BAD_USER_INPUT');
      if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) throw gqlError('An account with this email already exists.', 'BAD_USER_INPUT');
      const me = await db.tx((c) => createAccount(c, { name, email, hash: bcrypt.hashSync(password, 10) }));
      return session(me);
    },
    login: async ({ email, password }) => {
      const u = await db.one('SELECT * FROM users WHERE email = $1 AND password_hash IS NOT NULL', [email.trim().toLowerCase()]);
      if (!u || !bcrypt.compareSync(password, u.password_hash)) throw gqlError('Incorrect email or password.', 'UNAUTHENTICATED');
      return session(u);
    },
  };

  app.use('/graphql', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  app.post('/graphql', async (req, res) => {
    const b = req.body || {};
    if (typeof b.query !== 'string' || !b.query.trim()) return res.status(400).json({ errors: [{ message: 'Must provide a query string.' }] });
    if (b.query.length > 10000) return res.status(400).json({ errors: [{ message: 'Query is too large.' }] });
    const claims = tokens.verify(lab.bearer(req) || '');
    const user = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1 AND password_hash IS NOT NULL', [claims.sub]) : null;
    const result = await graphql({
      schema, source: b.query, rootValue: root, contextValue: { user },
      variableValues: b.variables && typeof b.variables === 'object' ? b.variables : undefined,
      operationName: typeof b.operationName === 'string' ? b.operationName : undefined,
    });
    if (result.errors) {
      result.errors = result.errors.map((e) => {
        if (e.originalError && !(e.originalError instanceof GraphQLError)) console.error(e.originalError);
        const internal = e.originalError && !(e.originalError instanceof GraphQLError);
        return { message: internal ? 'Internal server error.' : e.message, locations: e.locations, path: e.path, extensions: internal ? { code: 'INTERNAL' } : e.extensions };
      });
    }
    res.json(result);
  });
  app.all('/graphql', (req, res) => res.status(405).set('Allow', 'POST').json({ errors: [{ message: 'Use POST /graphql with a JSON body.' }] }));

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/orders', '/order']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
