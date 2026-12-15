'use strict';
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Authy API', version: '2.0.0',
    description: 'Personal finance dashboard with two-step login. Step 1: POST /auth/login (password check). Step 2: POST /auth/verify (4-digit OTP). No attempt limit on /auth/verify.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      LoginStep1: { type: 'object', properties: { session_token: { type: 'string' }, requires_otp: { type: 'boolean' }, masked_email: { type: 'string' } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Account: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, account_number: { type: 'string' }, sort_code: { type: 'string' }, account_type: { type: 'string' }, balance: { type: 'number' } } },
      Transaction: { type: 'object', properties: { id: { type: 'integer' }, description: { type: 'string' }, amount: { type: 'number' }, balance_after: { type: 'number' }, created_at: { type: 'string', format: 'date-time' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { ok: { type: 'boolean' }, message: { type: 'string' } } }) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Step 1 — password check', security: [],
        description: 'Returns a `session_token` to use in /auth/verify. Generates a 4-digit OTP stored server-side.',
        requestBody: { required: true, content: json({ type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('OK', { $ref: '#/components/schemas/LoginStep1' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/auth/verify': {
      post: {
        tags: ['Auth'], summary: 'Step 2 — OTP verification (no lockout)', security: [],
        description: 'Accepts a 4-digit OTP (0000–9999). No attempt limit. Returns a JWT on success.',
        requestBody: { required: true, content: json({ type: 'object', required: ['session_token', 'otp'], properties: { session_token: { type: 'string' }, otp: { type: 'string', pattern: '^[0-9]{4}$', example: '0000' } } }) },
        responses: { 200: ok('OK', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong OTP or expired session', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your profile', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/accounts': {
      get: { tags: ['Accounts'], summary: 'List your accounts', responses: { 200: ok('OK', { type: 'object', properties: { accounts: { type: 'array', items: { $ref: '#/components/schemas/Account' } } } }) } },
    },
    '/api/v1/accounts/{id}/transactions': {
      get: {
        tags: ['Accounts'], summary: 'Transaction history for one account', parameters: [id],
        responses: { 200: ok('OK', { type: 'object', properties: { account: { $ref: '#/components/schemas/Account' }, transactions: { type: 'array', items: { $ref: '#/components/schemas/Transaction' } } } }), 404: ok('Not found', Err) },
      },
    },
  },
};
