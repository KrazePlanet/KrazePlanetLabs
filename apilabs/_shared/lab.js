'use strict';
// Shared plumbing for every KrazePlanet API lab: Express app, PostgreSQL
// database (created + seeded by the lab on first start), JWT helpers and
// Swagger UI. Each lab runs in its own container; the vulnerable logic lives in
// the lab's own server.js, never here.

const crypto = require('crypto');
const path = require('path');
const express = require('express');
const jwt = require('jsonwebtoken');
const swaggerUi = require('swagger-ui-express');
const { Client, Pool, types } = require('pg');

// Return BIGINT/COUNT(*) and NUMERIC as JS numbers instead of strings.
types.setTypeParser(20, (v) => parseInt(v, 10));
types.setTypeParser(1700, (v) => parseFloat(v));

const PG = {
  host: process.env.PGHOST || '127.0.0.1',
  port: Number(process.env.PGPORT || 5432),
  user: process.env.PGUSER || 'postgres',
  password: process.env.PGPASSWORD || '',
};
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

async function openDatabase(name) {
  for (let attempt = 1; ; attempt++) {
    const c = new Client({ ...PG, database: 'postgres' });
    try {
      await c.connect();
      const r = await c.query('SELECT 1 FROM pg_database WHERE datname = $1', [name]);
      if (!r.rowCount) {
        try { await c.query(`CREATE DATABASE "${name}"`); } catch (e) { if (e.code !== '42P04') throw e; }
      }
      await c.end();
      break;
    } catch (e) {
      await c.end().catch(() => {});
      if (attempt >= 40) throw e;
      console.log(`[db] waiting for postgres: ${e.code || e.message}`);
      await sleep(1500);
    }
  }
  const pool = new Pool({ ...PG, database: name, max: 10 });
  // A lost connection (e.g. the database container was reset) is fatal: exit
  // and let Docker restart the lab, which re-creates and re-seeds the database.
  pool.on('error', (e) => { console.error('[db] connection lost:', e.message); process.exit(1); });
  return pool;
}

function makeDb(pool) {
  const colCache = new Map();
  return {
    pool,
    query: (sql, params) => pool.query(sql, params),
    all: async (sql, params) => (await pool.query(sql, params)).rows,
    one: async (sql, params) => (await pool.query(sql, params)).rows[0] || null,
    val: async (sql, params) => {
      const row = (await pool.query(sql, params)).rows[0];
      return row ? Object.values(row)[0] : null;
    },
    // Column names of a table, the Node equivalent of SHOW COLUMNS.
    async columns(table) {
      if (!colCache.has(table)) {
        const rows = (await pool.query(
          'SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = $1 ORDER BY ordinal_position',
          [table])).rows;
        colCache.set(table, rows.map((r) => r.column_name));
      }
      return colCache.get(table);
    },
    async tx(fn) {
      const c = await pool.connect();
      try {
        await c.query('BEGIN');
        const out = await fn(c);
        await c.query('COMMIT');
        return out;
      } catch (e) {
        await c.query('ROLLBACK').catch(() => {});
        throw e;
      } finally {
        c.release();
      }
    },
  };
}

// Per-lab signing secret: random, stored in the lab's own database so tokens
// survive container restarts. Not guessable; these labs are not JWT labs.
async function loadSecret(db) {
  await db.query('CREATE TABLE IF NOT EXISTS lab_meta (k TEXT PRIMARY KEY, v TEXT NOT NULL)');
  await db.query('INSERT INTO lab_meta (k, v) VALUES ($1, $2) ON CONFLICT (k) DO NOTHING',
    ['jwt_secret', crypto.randomBytes(32).toString('hex')]);
  return db.val("SELECT v FROM lab_meta WHERE k = 'jwt_secret'");
}

/**
 * createLab({ database, error })
 *   database  name of the lab's own PostgreSQL database
 *   error     (status, message, type) => JSON body, so each lab keeps its own
 *             error shape ({message} vs {error:{type,message}} ...)
 */
async function createLab({ database, error = (s, m) => ({ message: m }) }) {
  const app = express();
  const pool = await openDatabase(database);
  const db = makeDb(pool);
  const secret = process.env.JWT_SECRET || await loadSecret(db);

  // Real visitor IP from the gateway (X-KP-Client-IP), like the PHP labs.
  app.use((req, res, next) => {
    req.clientIp = req.get('x-kp-client-ip') || req.socket.remoteAddress || '';
    next();
  });
  app.use(express.json({ limit: '1mb' }));
  app.use(express.urlencoded({ extended: false, limit: '1mb' }));

  const fail = (res, status, message, type) => res.status(status).json(error(status, message, type));

  const tokens = {
    sign: (payload, opts = {}) => jwt.sign(payload, secret, { algorithm: 'HS256', expiresIn: '7d', ...opts }),
    verify: (token) => {
      try { return jwt.verify(token, secret, { algorithms: ['HS256'] }); } catch { return null; }
    },
  };

  function bearer(req) {
    const m = /^Bearer\s+(\S+)/i.exec(req.get('authorization') || '');
    return m ? m[1] : null;
  }

  // Swagger UI at /api/docs, raw spec at /api/openapi.json.
  function docs(spec, path = '/api/docs') {
    app.get('/api/openapi.json', (req, res) => res.json(spec));
    app.use(path, swaggerUi.serveFiles(spec), swaggerUi.setup(spec, {
      customSiteTitle: `${spec.info && spec.info.title ? spec.info.title : 'API'} — Docs`,
      customCss: '.swagger-ui .topbar { display: none }',
    }));
  }

  // Static front end: /assets/* files plus one HTML shell for every page route
  // (the page's own JS renders it from the API). Known routes answer 200,
  // anything else 404 with the same shell, which shows its "not found" view.
  function spa(publicDir, pages) {
    app.use('/assets', express.static(path.join(publicDir, 'assets'), { maxAge: '1h', index: false }));
    app.use('/api', (req, res) => fail(res, 404, 'Not found.', 'not_found'));
    const shell = path.join(publicDir, 'index.html');
    app.get('/{*any}', (req, res) => {
      const p = '/' + req.path.replace(/^\/+|\/+$/g, '');
      const known = pages.some((x) => (x instanceof RegExp ? x.test(p) : x === p));
      res.status(known ? 200 : 404).sendFile(shell);
    });
  }

  // Call last: JSON 404 for unknown /api routes, JSON errors, then listen.
  function listen({ notFound } = {}) {
    app.use('/api', notFound || ((req, res) => fail(res, 404, 'Not found.', 'not_found')));
    // eslint-disable-next-line no-unused-vars
    app.use((err, req, res, next) => {
      if (err && (err.type === 'entity.parse.failed' || err.status === 400)) return fail(res, 400, 'Malformed JSON body.', 'invalid_request');
      if (err && err.status === 413) return fail(res, 413, 'Request body too large.', 'invalid_request');
      console.error(err);
      return fail(res, 500, 'Internal server error.', 'server_error');
    });
    const port = Number(process.env.PORT || 3000);
    const server = app.listen(port, () => console.log(`[lab] ${database} listening on :${port}`));
    const stop = () => server.close(() => pool.end().finally(() => process.exit(0)));
    process.on('SIGTERM', stop);
    process.on('SIGINT', stop);
    return server;
  }

  return { app, db, tokens, bearer, fail, docs, spa, listen };
}

module.exports = { createLab };
