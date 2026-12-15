'use strict';
// Pingboard - on-call rotation tracker
// (Broken Authentication: missing lockout on PIN login endpoint, Easy)
//
// Every user has a 4-digit backup PIN stored as plaintext for mobile quick-login.
// POST /api/v1/auth/pin has no lockout, no delay and no attempt counter.
// An attacker who knows a target's email can try all 10 000 PINs (0000–9999)
// in roughly 100 seconds (gateway limit: 100 r/s) and gain full account access.
//
// Once inside an on-call engineer's account the attacker can read incident
// runbooks that contain internal host addresses, SSH keys and escalation contacts.
//
// Fix: add an attempt counter per (email + IP), lock after 10 wrong PINs,
// enforce a 1-second minimum delay per request on this endpoint.

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const TEAM = [
  { name: 'Jordan Lee',      email: 'jordan.lee@pingboard.internal',   role: 'oncall', team: 'Platform'       },
  { name: 'Priya Sharma',    email: 'priya.sharma@pingboard.internal',  role: 'oncall', team: 'Backend'        },
  { name: 'Noah Williams',   email: 'noah.w@pingboard.internal',        role: 'member', team: 'Frontend'       },
  { name: 'Fatima Al-Hassan',email: 'fatima.h@pingboard.internal',      role: 'oncall', team: 'Infrastructure' },
  { name: 'Luca Rossi',      email: 'luca.rossi@pingboard.internal',    role: 'member', team: 'DevOps'         },
];

const INCIDENTS = [
  {
    title: 'API p99 latency spike on /v3/checkout', severity: 'P2', team: 'Platform',
    summary: 'Checkout endpoint showing 4.2 s p99, baseline 240 ms. Customer impact: elevated abandoned cart rate.',
    runbook: 'Hosts: api-01.prod.internal (10.0.1.11), api-02.prod.internal (10.0.1.12)\nCheck: curl -s http://10.0.1.11:8000/metrics | grep checkout_duration_seconds\nSSH: ssh deploy@api-01.prod.internal (key: ~/.ssh/prod_deploy_ed25519)\nRollback: kubectl rollout undo deploy/checkout-svc -n prod\nEscalation: alice@keysmith.internal / +1-555-0147',
  },
  {
    title: 'Postgres replication lag > 500 ms', severity: 'P2', team: 'Platform',
    summary: 'Primary replica is 600 ms behind. Reads from replica may return stale data.',
    runbook: 'Primary: prod-db-01.internal (10.0.1.44)  Replica: prod-db-02.internal (10.0.1.45)\nCheck: psql -h 10.0.1.44 -U monitor -c "SELECT pg_wal_lsn_diff(pg_current_wal_lsn(), replay_lsn) FROM pg_stat_replication;"\nMonitor user password: M0n!t0r2024\nIf lag > 2 s promote replica: pg_ctl promote -D /data/pg14',
  },
  {
    title: 'CDN cert expiring in 48 h', severity: 'P3', team: 'Infrastructure',
    summary: 'TLS certificate for cdn.pingboard.internal expires 2026-12-16 04:00 UTC.',
    runbook: 'Cert authority: DigiCert account ops@pingboard.internal / DigiCert@2024!\nCDN origin: 203.0.113.42 (Hetzner CX21, root access via ssh root@203.0.113.42)\nRenew: certbot renew --cert-name cdn.pingboard.internal\nReload nginx: systemctl reload nginx',
  },
  {
    title: 'Webhook delivery failures — Stripe', severity: 'P3', team: 'Backend',
    summary: 'Stripe webhook processor returning 500 for charge.succeeded events since 14:22 UTC.',
    runbook: 'Webhook secret: whsec_pM4nQ7rT9vW1yZ3bD5fH8jL0cN6uAeRs2xK\nLogs: kubectl logs -n prod deploy/webhook-processor -f --tail=200\nRetry failed: stripe webhooks trigger charge.succeeded (use Stripe CLI with key sk_live_4xT9vP2mQr8nB)',
  },
  {
    title: 'Mobile push notification queue depth > 50 K', severity: 'P4', team: 'Backend',
    summary: 'FCM/APNS consumer has fallen behind. Notifications delayed by approximately 8 minutes.',
    runbook: 'Redis (Elasticache): elasticache-01.internal:6379\nAuth: requirepass PushQueue@2024!!\nMonitor: redis-cli -h elasticache-01.internal -a PushQueue@2024!! monitor\nScale consumers: kubectl scale deploy/push-consumer -n prod --replicas=6',
  },
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    pin CHAR(4) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    team VARCHAR(60) NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS incidents (
    id SERIAL PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    severity CHAR(2) NOT NULL,
    team VARCHAR(60) NOT NULL,
    summary TEXT NOT NULL,
    runbook TEXT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    resolved_at TIMESTAMPTZ
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') > 10) return;
  for (const u of TEAM) {
    const pin = String(Math.floor(Math.random() * 10000)).padStart(4, '0');
    const hash = bcrypt.hashSync(crypto.randomBytes(16).toString('hex'), 10);
    await db.one('INSERT INTO users (name, email, password_hash, pin, role, team) VALUES ($1,$2,$3,$4,$5,$6) RETURNING id',
      [u.name, u.email, hash, pin, u.role, u.team]);
  }
  for (const [i, inc] of INCIDENTS.entries()) {
    await db.query('INSERT INTO incidents (title, severity, team, summary, runbook, created_at) VALUES ($1,$2,$3,$4,$5, now() - ($6 || \' hours\')::interval)',
      [inc.title, inc.severity, inc.team, inc.summary, inc.runbook, String((i + 1) * 3)]);
  }
  await db.query("SELECT setval('users_id_seq', 1000 + floor(random() * 100)::int)");
}

(async () => {
  const lab = await createLab({
    database: 'pingboard',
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

  const meView = (u) => ({ id: u.id, name: u.name, email: u.email, role: u.role, team: u.team, pin: u.pin });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });
  const incidentView = (inc, withRunbook) => ({
    id: inc.id, title: inc.title, severity: inc.severity, team: inc.team, summary: inc.summary,
    runbook: withRunbook ? inc.runbook : null,
    created_at: inc.created_at, resolved_at: inc.resolved_at,
  });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const pin = String(Math.floor(Math.random() * 10000)).padStart(4, '0');
    const u = await db.one('INSERT INTO users (name, email, password_hash, pin, team) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10), pin, String(b.team || 'General').slice(0, 60)]);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  // ⚠ VULNERABLE: no lockout, no rate limit, no attempt counter.
  app.post('/api/v1/auth/pin', async (req, res) => {
    const b = req.body || {};
    const email = String(b.email || '').trim().toLowerCase();
    const pin = String(b.pin || '');
    const u = await db.one('SELECT * FROM users WHERE email = $1', [email]);
    if (!u || u.pin !== pin) return fail(res, 401, 'Incorrect email or PIN.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));
  app.patch('/api/v1/me/pin', auth, async (req, res) => {
    const pin = String((req.body || {}).pin || '');
    if (!/^\d{4}$/.test(pin)) return fail(res, 422, 'PIN must be exactly 4 digits.');
    const u = await db.one('UPDATE users SET pin = $1 WHERE id = $2 RETURNING *', [pin, req.user.id]);
    res.json({ user: meView(u) });
  });

  // On-call schedule: who is on-call per team (public member info only).
  app.get('/api/v1/team', auth, async (req, res) => {
    const rows = await db.all('SELECT id, name, email, role, team, created_at FROM users ORDER BY id');
    res.json({ team: rows });
  });

  // All incidents visible to any authenticated user; runbook only for oncall.
  app.get('/api/v1/incidents', auth, async (req, res) => {
    const withRunbook = req.user.role === 'oncall';
    const rows = await db.all('SELECT * FROM incidents ORDER BY severity, created_at DESC');
    res.json({ incidents: rows.map((r) => incidentView(r, withRunbook)) });
  });
  app.get('/api/v1/incidents/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const inc = id && await db.one('SELECT * FROM incidents WHERE id = $1', [id]);
    if (!inc) return fail(res, 404, 'Incident not found.', 'not_found');
    res.json({ incident: incidentView(inc, req.user.role === 'oncall') });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/login', '/signup', '/schedule', '/incidents', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
