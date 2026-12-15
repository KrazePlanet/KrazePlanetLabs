'use strict';
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Keysmith API', version: '1.4.0',
    description: 'API key vault for developer teams. Tokens are signed HS256. The `secret_value` field on a key is only returned by GET /api/v1/keys/{id}.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      KeySummary: { type: 'object', properties: { id: { type: 'integer' }, title: { type: 'string' }, service: { type: 'string' }, key_prefix: { type: 'string' }, created_at: { type: 'string', format: 'date-time' } } },
      KeyFull: { allOf: [{ $ref: '#/components/schemas/KeySummary' }, { type: 'object', properties: { secret_value: { type: 'string' } } }] },
      Member: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' }, role: { type: 'string' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { $ref: '#/components/schemas/Session' }), 409: ok('Email taken', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('OK', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your profile', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/members': {
      get: {
        tags: ['Team'], summary: 'All team members',
        description: 'Lists every user including their numeric ID, which is the JWT `sub` value used for ownership checks.',
        responses: { 200: ok('OK', { type: 'object', properties: { members: { type: 'array', items: { $ref: '#/components/schemas/Member' } } } }) },
      },
    },
    '/api/v1/keys': {
      get: { tags: ['Keys'], summary: 'List your keys (prefix only)', responses: { 200: ok('OK', { type: 'object', properties: { keys: { type: 'array', items: { $ref: '#/components/schemas/KeySummary' } } } }) } },
      post: {
        tags: ['Keys'], summary: 'Store a new key',
        requestBody: { required: true, content: json({ type: 'object', required: ['title', 'service', 'secret_value'], properties: { title: { type: 'string' }, service: { type: 'string' }, secret_value: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { key: { $ref: '#/components/schemas/KeyFull' } } }) },
      },
    },
    '/api/v1/keys/{id}': {
      get: {
        tags: ['Keys'], summary: 'Retrieve full secret value', parameters: [id],
        description: 'Returns the plaintext `secret_value`. Access is controlled by the JWT `sub` matching the key owner\'s user ID.',
        responses: { 200: ok('OK', { type: 'object', properties: { key: { $ref: '#/components/schemas/KeyFull' } } }), 404: ok('Not found', Err) },
      },
      delete: { tags: ['Keys'], summary: 'Delete a key', parameters: [id], responses: { 200: ok('Deleted', { type: 'object' }), 404: ok('Not found', Err) } },
    },
  },
};
