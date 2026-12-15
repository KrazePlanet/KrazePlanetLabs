'use strict';
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Stashly API', version: '1.3.0',
    description: 'Cloud file vault. POST /auth/revoke claims to revoke all active sessions by setting `revoked_at`, but the auth middleware does not check this field. Old tokens remain valid after revocation.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      FileSummary: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, mime_type: { type: 'string' }, size: { type: 'integer' }, visibility: { type: 'string' }, created_at: { type: 'string', format: 'date-time' } } },
      FileFull: { allOf: [{ $ref: '#/components/schemas/FileSummary' }, { type: 'object', properties: { content: { type: 'string' } } }] },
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
    '/api/v1/auth/revoke': {
      post: {
        tags: ['Auth'], summary: 'Revoke all active sessions',
        description: 'Sets `revoked_at` on the user record. The auth middleware does NOT check `revoked_at`, so existing tokens are unaffected.',
        responses: { 200: ok('OK', { type: 'object', properties: { ok: { type: 'boolean' }, message: { type: 'string' } } }) },
      },
    },
    '/api/v1/me': {
      get: { tags: ['Account'], summary: 'Your profile (includes revoked_at)', responses: { 200: ok('OK', { type: 'object' }) } },
    },
    '/api/v1/me/password': {
      patch: {
        tags: ['Account'], summary: 'Change password (does not invalidate old tokens)',
        requestBody: { required: true, content: json({ type: 'object', required: ['current_password', 'new_password'], properties: { current_password: { type: 'string' }, new_password: { type: 'string', minLength: 8 } } }) },
        responses: { 200: ok('OK', { type: 'object', properties: { ok: { type: 'boolean' } } }), 401: ok('Wrong password', Err) },
      },
    },
    '/api/v1/files': {
      get: { tags: ['Files'], summary: 'List your files', responses: { 200: ok('OK', { type: 'object', properties: { files: { type: 'array', items: { $ref: '#/components/schemas/FileSummary' } } } }) } },
      post: {
        tags: ['Files'], summary: 'Upload a file (text content)',
        requestBody: { required: true, content: json({ type: 'object', required: ['name'], properties: { name: { type: 'string' }, content: { type: 'string' }, mime_type: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { file: { $ref: '#/components/schemas/FileFull' } } }) },
      },
    },
    '/api/v1/files/{id}': {
      get: { tags: ['Files'], summary: 'Get file with content', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { file: { $ref: '#/components/schemas/FileFull' } } }), 404: ok('Not found', Err) } },
      delete: { tags: ['Files'], summary: 'Delete a file', parameters: [id], responses: { 200: ok('Deleted', { type: 'object' }), 404: ok('Not found', Err) } },
    },
  },
};
