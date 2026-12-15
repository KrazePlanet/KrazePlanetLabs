'use strict';
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Vaultly API', version: '2.1.0',
    description: 'Secure personal notes vault. All tokens are signed HS256 and include the user\'s `role` in the payload.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Note: { type: 'object', properties: { id: { type: 'integer' }, title: { type: 'string' }, body: { type: 'string' }, created_at: { type: 'string', format: 'date-time' }, updated_at: { type: 'string', format: 'date-time' } } },
      TeamMember: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' }, role: { type: 'string' } } },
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
    '/api/v1/notes': {
      get: { tags: ['Notes'], summary: 'List your notes', responses: { 200: ok('OK', { type: 'object', properties: { notes: { type: 'array', items: { $ref: '#/components/schemas/Note' } } } }) } },
      post: {
        tags: ['Notes'], summary: 'Create a note',
        requestBody: { required: true, content: json({ type: 'object', required: ['title'], properties: { title: { type: 'string', maxLength: 100 }, body: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { note: { $ref: '#/components/schemas/Note' } } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/notes/{id}': {
      get: { tags: ['Notes'], summary: 'Get a note', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { note: { $ref: '#/components/schemas/Note' } } }), 404: ok('Not found', Err) } },
      patch: {
        tags: ['Notes'], summary: 'Update a note', parameters: [id],
        requestBody: { required: true, content: json({ type: 'object', properties: { title: { type: 'string' }, body: { type: 'string' } } }) },
        responses: { 200: ok('Updated', { type: 'object' }), 404: ok('Not found', Err) },
      },
      delete: { tags: ['Notes'], summary: 'Delete a note', parameters: [id], responses: { 200: ok('Deleted', { type: 'object' }), 404: ok('Not found', Err) } },
    },
    '/api/v1/team': {
      get: {
        tags: ['Team'], summary: 'List all users',
        description: 'Returns every user including their ID and role. Useful for discovering admin user IDs.',
        responses: { 200: ok('OK', { type: 'object', properties: { team: { type: 'array', items: { $ref: '#/components/schemas/TeamMember' } } } }) },
      },
    },
    '/api/v1/admin/notes': {
      get: {
        tags: ['Admin'], summary: 'Export all notes (admin only)',
        description: 'Requires role:"admin" in the JWT payload. Returns notes from every user in the vault.',
        responses: { 200: ok('OK', { type: 'object', properties: { notes: { type: 'array', items: { $ref: '#/components/schemas/Note' } } } }), 403: ok('Forbidden', Err) },
      },
    },
  },
};
