'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const User = { $ref: '#/components/schemas/User' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Streamly Viewer API',
    version: '5.2.0',
    description: 'Accounts, profile settings, catalog and playback for Streamly clients. Plan changes are handled by the billing service.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      User: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, display_name: { type: 'string' }, email: { type: 'string' }, avatar: { type: 'string' },
          account_status: { type: 'string', enum: ['free', 'premium'], readOnly: true, description: 'Managed by billing' },
          premium: { type: 'boolean', readOnly: true },
        },
      },
      ProfileUpdate: { type: 'object', properties: { display_name: { type: 'string', maxLength: 100 }, avatar: { type: 'string', maxLength: 8, example: '🍿' } } },
      Title: { type: 'object', properties: { id: { type: 'integer' }, title: { type: 'string' }, year: { type: 'integer' }, genre: { type: 'string' }, premium: { type: 'boolean' }, playable: { type: 'boolean' } } },
      Stream: { type: 'object', properties: { manifest_url: { type: 'string' }, drm: { type: 'string' }, quality: { type: 'string' }, duration_min: { type: 'integer' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a free account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['display_name', 'email', 'password'], properties: { display_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, user: User } }) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Logged in', { type: 'object', properties: { token: { type: 'string' }, user: User } }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object', properties: { user: User } }) } } },
    '/api/v1/profile': {
      put: {
        tags: ['Account'], summary: 'Update profile settings',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/ProfileUpdate' }) },
        responses: { 200: ok('Updated', { type: 'object', properties: { user: User } }), 422: ok('Invalid value', Err) },
      },
    },
    '/api/v1/titles': { get: { tags: ['Catalog'], summary: 'Catalog', responses: { 200: ok('OK', { type: 'object', properties: { titles: { type: 'array', items: { $ref: '#/components/schemas/Title' } } } }) } } },
    '/api/v1/titles/{id}/stream': {
      get: {
        tags: ['Playback'], summary: 'Playback manifest for a title',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: ok('Playback', { type: 'object', properties: { title: { type: 'string' }, stream: { $ref: '#/components/schemas/Stream' } } }), 403: ok('Premium required', Err), 404: ok('No such title', Err) },
      },
    },
  },
};
