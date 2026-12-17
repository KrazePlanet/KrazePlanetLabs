'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Versionly API', version: '2.0.0', description: 'User profile and social network API' },
  tags: [{ name: 'auth' }, { name: 'users-v1', description: 'Deprecated v1 — no ownership check' }, { name: 'users-v2', description: 'Current v2 — ownership enforced' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/users/{id}': {
      get: {
        tags: ['users-v1'],
        summary: 'Get user profile (deprecated)',
        description: '**Deprecated.** Returns full user profile including phone, address. No ownership check — any authenticated user can read any profile.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Full user profile' } },
      },
    },
    '/api/v2/users/{id}': {
      get: {
        tags: ['users-v2'],
        summary: 'Get user profile (current)',
        description: 'Returns your own profile only. Returns 403 for any other user ID.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Own profile' }, 403: { description: 'Forbidden' } },
      },
      patch: {
        tags: ['users-v2'],
        summary: 'Update profile',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', properties: { name: { type: 'string' }, phone: { type: 'string' }, address: { type: 'string' }, bio: { type: 'string' }, company: { type: 'string' } } } } } },
        responses: { 200: { description: 'Updated' } },
      },
    },
    '/api/v2/users/{id}/posts': { get: { tags: ['users-v2'], summary: 'User posts', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Posts' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
