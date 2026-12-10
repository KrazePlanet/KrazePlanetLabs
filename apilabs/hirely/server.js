'use strict';
// ============================================================
// Hirely - freelance job board (Mass Assignment, Medium)
//
// A client's contact details on a job (name, email, phone, address) are only
// shown to freelancers whose identity check (KYC) is "approved". Submitting an
// ID document puts the account in "pending_review", and nobody ever reviews it.
//
// PUT /api/v2/profile saves every field in the body except a short guarded list.
// The developer guarded "verified" - but "verified" is NOT a stored column, it
// is computed from "kyc_status", which is NOT guarded. So a freelancer can set
// their own kyc_status to "approved" and unlock every client's contact details.
//
//   PUT /api/v2/profile {"verified": true}          -> ignored, still unverified
//   PUT /api/v2/profile {"kyc_status": "approved"}  -> now "verified"
//   GET /api/v2/jobs/{id}                            -> client contact details
//
// All names / emails / phones / addresses below are obviously-fake placeholders.
//
// Fix: allow-list the editable profile fields (name, headline, bio, skills,
// hourly_rate, country). kyc_status is set only by the review process.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS freelancers (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    headline VARCHAR(140) DEFAULT '',
    bio TEXT DEFAULT '',
    skills VARCHAR(255) DEFAULT '',
    hourly_rate NUMERIC(8,2) DEFAULT 0,
    country VARCHAR(60) DEFAULT '',
    kyc_status VARCHAR(30) NOT NULL DEFAULT 'not_started',
    kyc_document VARCHAR(60) DEFAULT '',
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS jobs (
    id SERIAL PRIMARY KEY,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    budget VARCHAR(40) NOT NULL,
    job_type VARCHAR(20) NOT NULL,
    skills VARCHAR(200) NOT NULL,
    proposals INT NOT NULL DEFAULT 0,
    client_company VARCHAR(120) NOT NULL,
    client_location VARCHAR(80) NOT NULL,
    client_name VARCHAR(100) NOT NULL,
    client_email VARCHAR(190) NOT NULL,
    client_phone VARCHAR(40) NOT NULL,
    client_address VARCHAR(255) NOT NULL,
    posted_at TIMESTAMPTZ DEFAULT now()
  )`);
  if (await db.val('SELECT COUNT(*) FROM jobs') > 0) return;

  // Clients' contact details - all OBVIOUSLY-FAKE placeholder data.
  // title, description, budget, type, skills, proposals, company, location, contact name, email, phone, address
  const jobs = [
    ['Build a marketing site for a sample startup',
      'We need a 5-page marketing website built from a finished Figma design. Looking for a front-end developer who can start this week and work with our design lead.',
      '$2,000 - $3,500', 'Fixed', 'HTML, CSS, JavaScript', 12,
      'Example Startup Co', 'Testville', 'Client One', 'client.one@example.com', '+1 555-0101', '100 Example Ave, Suite 1, Testville 00001'],
    ['Mobile app UI design (sample project)',
      'Redesign the onboarding and dashboard screens of our demo app. Deliverables are Figma frames plus a small component library.',
      '$1,500 - $2,800', 'Fixed', 'Figma, UI Design', 9,
      'Demo Apps LLC', 'Sampleton', 'Client Two', 'client.two@example.com', '+1 555-0102', '200 Sample Blvd, Sampleton 00002'],
    ['WordPress maintenance (placeholder listing)',
      'Ongoing monthly maintenance for a placeholder WordPress site: updates, backups and small content edits. Retainer, roughly 10 hours a month.',
      '$40 / hr', 'Hourly', 'WordPress, PHP', 21,
      'Placeholder Media', 'Exampleburg', 'Client Three', 'client.three@example.com', '+1 555-0103', '300 Placeholder Rd, Exampleburg 00003'],
    ['Data-entry automation script (test job)',
      'Write a small Python script that reads a CSV and fills in a web form. This is a test listing used to demo the platform.',
      '$500 - $900', 'Fixed', 'Python, Automation', 7,
      'Test Corp', 'Mockton', 'Client Four', 'client.four@example.com', '+1 555-0104', '400 Mock St, Mockton 00004'],
  ];
  for (const j of jobs) {
    await db.query(`INSERT INTO jobs (title, description, budget, job_type, skills, proposals, client_company, client_location,
                                      client_name, client_email, client_phone, client_address)
                    VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12)`, j);
  }
}

// "verified" is COMPUTED from kyc_status - it is not a column you can set directly.
const isVerified = (u) => u.kyc_status === 'approved';

const profileView = (u) => ({
  id: u.id, name: u.name, email: u.email, headline: u.headline, bio: u.bio, skills: u.skills,
  hourly_rate: Number(u.hourly_rate), country: u.country, kyc_status: u.kyc_status, verified: isVerified(u),
});

function jobCard(j, verified) {
  const card = {
    id: j.id, title: j.title, description: j.description, budget: j.budget, job_type: j.job_type, skills: j.skills,
    proposals: j.proposals, client_company: j.client_company, client_location: j.client_location, posted_at: j.posted_at,
  };
  // Client contact details are released only to a verified freelancer.
  if (verified) {
    card.client_contact = { name: j.client_name, email: j.client_email, phone: j.client_phone, address: j.client_address };
  } else {
    card.client_contact = null;
    card.contact_locked = 'Complete identity verification to view client contact details.';
  }
  return card;
}

(async () => {
  const lab = await createLab({
    database: 'hirely',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM freelancers WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), freelancer: profileView(u) });

  app.post('/api/v2/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM freelancers WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    // Signup builds only from an allow-list - the bug is in profile update, not here.
    const u = await db.one('INSERT INTO freelancers (name, email, password_hash, country) VALUES ($1,$2,$3,$4) RETURNING *',
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10), String(b.country || '').trim().slice(0, 60)]);
    res.status(201).json(session(u));
  });

  app.post('/api/v2/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM freelancers WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v2/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v2/profile', auth, (req, res) => res.json({ freelancer: profileView(req.user) }));

  // Save every field in the body, except these guarded ones.
  // ⚠ VULNERABLE (mass assignment): the guard lists "verified" and "id", but the
  //    real gate is "kyc_status", which is NOT guarded - so the body can set it.
  async function updateProfile(req, res) {
    const input = req.body && typeof req.body === 'object' ? req.body : {};
    const guarded = ['id', 'email', 'password', 'password_hash', 'verified', 'created_at'];
    const cols = await db.columns('freelancers');
    const sets = [];
    const vals = [];
    for (const [k, v] of Object.entries(input)) {
      if (guarded.includes(k) || !cols.includes(k) || v === null || typeof v === 'object') continue;
      vals.push(v);
      sets.push(`"${k}" = $${vals.length}`);
    }
    if (sets.length) {
      vals.push(req.user.id);
      try {
        await db.query(`UPDATE freelancers SET ${sets.join(', ')} WHERE id = $${vals.length}`, vals);
      } catch (e) {
        return fail(res, 422, 'One of the fields has an invalid value.');
      }
    }
    res.json({ freelancer: profileView(await db.one('SELECT * FROM freelancers WHERE id = $1', [req.user.id])) });
  }
  app.put('/api/v2/profile', auth, updateProfile);
  app.patch('/api/v2/profile', auth, updateProfile);

  // Submit an ID document for review - sets pending_review (and is never reviewed).
  app.post('/api/v2/kyc/submit', auth, async (req, res) => {
    const ref = `doc_${crypto.randomBytes(4).toString('hex')}`;
    await db.query("UPDATE freelancers SET kyc_status = 'pending_review', kyc_document = $1 WHERE id = $2", [ref, req.user.id]);
    res.json({ kyc_status: 'pending_review', reference: ref, message: 'Your document was submitted and is pending review.' });
  });

  app.get('/api/v2/jobs', auth, async (req, res) => {
    const verified = isVerified(req.user);
    const rows = await db.all('SELECT * FROM jobs ORDER BY id');
    res.json({ jobs: rows.map((j) => jobCard(j, verified)), verified });
  });

  app.get('/api/v2/jobs/:id', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    const j = Number.isInteger(id) ? await db.one('SELECT * FROM jobs WHERE id = $1', [id]) : null;
    if (!j) return fail(res, 404, 'Job not found.', 'not_found');
    res.json({ job: jobCard(j, isVerified(req.user)) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/profile', '/jobs']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
