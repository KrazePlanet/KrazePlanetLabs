'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Togglex API', version: '1.0.0', description: 'Feature flag management. Modifying flags requires the `admin` role.' },
  servers: [{ url: '/api/v1' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Flag: { type: 'object', properties: { id: { type: 'integer' }, key: { type: 'string' }, description: { type: 'string' }, enabled: { type: 'boolean' }, environment: { type: 'string' }, owner: { type: 'string' }, updated_at: { type: 'string', format: 'date-time' } } },
    },
  },
  paths: {
    '/auth/signup': { post: { tags: ['Auth'], summary: 'Create account', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/auth/login': { post: { tags: ['Auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/auth/logout': { post: { tags: ['Auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/flags': { get: { tags: ['Flags'], summary: 'List all flags', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Flag list' } } } },
    '/flags/{id}': {
      get: { tags: ['Flags'], summary: 'Get flag and history', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Flag with history' } } },
      put: { tags: ['Flags'], summary: 'Toggle flag (admin only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['enabled'], properties: { enabled: { type: 'boolean' } } } } } }, responses: { 200: { description: 'Updated flag' }, 403: { description: 'Forbidden — admin only' } } },
    },
    '/admin/flag-history': { get: { tags: ['Admin'], summary: 'Full flag change history (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'History' }, 403: { description: 'Forbidden' } } } },
  },
};
