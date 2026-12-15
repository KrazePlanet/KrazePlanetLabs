'use strict';
// ============================================================
// Quizly - online certification exams
// (Broken Object Property Level Authorization: excessive data exposure, Easy-Medium)
//
// A candidate starts their OWN exam attempt and the page loads it with
//     GET /api/v1/attempts/{id}
// The attempt is correctly owner-checked. But each question is serialized
// straight from the question bank: every option carries `is_correct`, and the
// question carries `explanation`. The page only draws the question text and
// the option labels, so the answer key is sitting in the response.
// The exam is about a fictional product, so the only way to reach the 90%
// pass mark is to read those hidden properties and submit them.
//
// Fix: send the candidate { id, text, options: [{ id, text }] } only, and keep
// is_correct / explanation on the server until the attempt is graded.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');
const BANK = require('./questions');

const EXAM = {
  slug: 'ncca', code: 'NCCA-200', title: 'Northwind Cloud Certified Administrator',
  description: 'Prove you can run production fleets on Northwind Cloud: networking, storage, security and operations.',
  question_count: 10, duration_minutes: 20, passing_score: 90,
};
const QUESTIONS = new Map(BANK.map(([id, text, options, correct, explanation]) => [id, {
  id, text, explanation,
  options: options.map((t, i) => ({ id: id * 10 + i + 1, text: t, is_correct: i === correct })),
}]));

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS attempts (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    exam VARCHAR(20) NOT NULL,
    question_ids INT[] NOT NULL,
    option_order JSONB NOT NULL,
    started_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at TIMESTAMPTZ NOT NULL,
    submitted_at TIMESTAMPTZ,
    correct INT,
    score INT,
    passed BOOLEAN
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS certificates (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    attempt_id INT NOT NULL REFERENCES attempts(id) ON DELETE CASCADE,
    number VARCHAR(30) NOT NULL UNIQUE,
    issued_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM attempts_id_seq') < 40000) await db.query(`SELECT setval('attempts_id_seq', 40000 + floor(random() * 900)::int)`);
}

function shuffle(a) {
  for (let i = a.length - 1; i > 0; i--) { const j = crypto.randomInt(i + 1); [a[i], a[j]] = [a[j], a[i]]; }
  return a;
}
const attemptSummary = (a) => ({
  id: a.id, exam: a.exam, started_at: a.started_at, expires_at: a.expires_at, submitted_at: a.submitted_at,
  status: a.submitted_at ? 'graded' : (new Date(a.expires_at) < new Date() ? 'expired' : 'in_progress'),
  score: a.score, passed: a.passed,
});

(async () => {
  const lab = await createLab({
    database: 'quizly',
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
  const meView = (u) => ({ id: u.id, full_name: u.full_name, email: u.email });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (full_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name.slice(0, 100), email, bcrypt.hashSync(password, 10)]);
    res.status(201).json(session(u));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));

  const toId = (v) => (/^\d{1,9}$/.test(String(v)) ? Number(v) : null);

  app.get('/api/v1/exams', auth, async (req, res) => {
    const passed = await db.one("SELECT 1 FROM attempts WHERE user_id = $1 AND exam = $2 AND passed", [req.user.id, EXAM.slug]);
    res.json({ exams: [{ ...EXAM, certified: !!passed }] });
  });

  // Start (or resume) an attempt.
  app.post('/api/v1/exams/:slug/attempts', auth, async (req, res) => {
    if (req.params.slug !== EXAM.slug) return fail(res, 404, 'Exam not found.', 'not_found');
    const open = await db.one('SELECT * FROM attempts WHERE user_id = $1 AND exam = $2 AND submitted_at IS NULL AND expires_at > now() ORDER BY id DESC LIMIT 1', [req.user.id, EXAM.slug]);
    if (open) return res.json({ attempt: attemptSummary(open) });
    if (await db.val("SELECT count(*) FROM attempts WHERE user_id = $1 AND started_at > now() - interval '1 day'", [req.user.id]) >= 50) {
      return fail(res, 429, 'Daily attempt limit reached. Try again tomorrow.', 'rate_limited');
    }
    const ids = shuffle([...QUESTIONS.keys()]).slice(0, EXAM.question_count);
    const order = Object.fromEntries(ids.map((q) => [q, shuffle(QUESTIONS.get(q).options.map((o) => o.id))]));
    const a = await db.one(`INSERT INTO attempts (user_id, exam, question_ids, option_order, expires_at)
      VALUES ($1,$2,$3,$4, now() + ($5 || ' minutes')::interval) RETURNING *`, [req.user.id, EXAM.slug, ids, JSON.stringify(order), String(EXAM.duration_minutes)]);
    res.status(201).json({ attempt: attemptSummary(a) });
  });

  app.get('/api/v1/attempts', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM attempts WHERE user_id = $1 ORDER BY id DESC LIMIT 50', [req.user.id]);
    res.json({ attempts: rows.map(attemptSummary) });
  });

  async function ownAttempt(req, res, next) {
    const id = toId(req.params.id);
    const a = id && await db.one('SELECT * FROM attempts WHERE id = $1 AND user_id = $2', [id, req.user.id]);
    if (!a) return fail(res, 404, 'Attempt not found.', 'not_found');
    req.attempt = a;
    next();
  }

  // Load an attempt with its questions.
  // ⚠ VULNERABLE (BOPLA / excessive data exposure): the question objects come
  //    straight from the bank, including options[].is_correct and explanation.
  app.get('/api/v1/attempts/:id', auth, ownAttempt, (req, res) => {
    const a = req.attempt;
    const questions = a.question_ids.map((qid, n) => {
      const q = QUESTIONS.get(qid);
      const byId = new Map(q.options.map((o) => [o.id, o]));
      return { number: n + 1, ...q, options: a.option_order[qid].map((oid) => byId.get(oid)) };
    });
    res.json({ attempt: { ...attemptSummary(a), exam: { code: EXAM.code, title: EXAM.title, passing_score: EXAM.passing_score }, questions } });
  });

  // Grade an attempt. answers = { "<question id>": <option id>, ... }
  app.post('/api/v1/attempts/:id/submit', auth, ownAttempt, async (req, res) => {
    const a = req.attempt;
    if (a.submitted_at) return fail(res, 409, 'This attempt has already been graded.', 'conflict');
    if (new Date(a.expires_at) < new Date()) return fail(res, 409, 'Time is up for this attempt. Start a new one.', 'conflict');
    const answers = (req.body || {}).answers;
    if (!answers || typeof answers !== 'object' || Array.isArray(answers)) return fail(res, 422, 'answers must be an object of { questionId: optionId }.');
    let correct = 0;
    for (const qid of a.question_ids) {
      const pick = Number(answers[qid]);
      const opt = QUESTIONS.get(qid).options.find((o) => o.id === pick);
      if (opt && opt.is_correct) correct++;
    }
    const score = Math.round((correct / a.question_ids.length) * 100);
    const passed = score >= EXAM.passing_score;
    const g = await db.tx(async (c) => {
      const out = (await c.query('UPDATE attempts SET submitted_at = now(), correct = $1, score = $2, passed = $3 WHERE id = $4 AND submitted_at IS NULL RETURNING *', [correct, score, passed, a.id])).rows[0];
      if (!out) return null;
      let cert = null;
      if (passed && !(await c.query('SELECT 1 FROM certificates WHERE user_id = $1', [req.user.id])).rowCount) {
        const number = `${EXAM.code}-${new Date().getFullYear()}-${crypto.randomBytes(3).toString('hex').toUpperCase()}`;
        cert = (await c.query('INSERT INTO certificates (user_id, attempt_id, number) VALUES ($1,$2,$3) RETURNING *', [req.user.id, a.id, number])).rows[0];
      }
      return { out, cert };
    });
    if (!g) return fail(res, 409, 'This attempt has already been graded.', 'conflict');
    res.json({ result: { attempt_id: a.id, correct, total: a.question_ids.length, score, passing_score: EXAM.passing_score, passed }, certificate: g.cert ? { number: g.cert.number, issued_at: g.cert.issued_at } : null });
  });

  app.get('/api/v1/certificates', auth, async (req, res) => {
    const rows = await db.all('SELECT c.*, a.score FROM certificates c JOIN attempts a ON a.id = c.attempt_id WHERE c.user_id = $1', [req.user.id]);
    res.json({ certificates: rows.map((c) => ({ number: c.number, exam: EXAM.title, code: EXAM.code, score: c.score, issued_at: c.issued_at, holder: req.user.full_name })) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/dashboard', '/exam', '/certificate']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
