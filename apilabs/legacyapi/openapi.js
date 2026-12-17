'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'LegacyAPI', version: '1.0.0', description: 'E-commerce order management API' },
  tags: [{ name: 'auth' }, { name: 'orders' }, { name: 'admin-v1', description: 'Current admin routes — role required' }, { name: 'admin-v0', description: 'Legacy admin routes — any valid token' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/orders': { get: { tags: ['orders'], summary: 'List my orders', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Orders' } } } },
    '/api/v1/admin/users': { get: { tags: ['admin-v1'], summary: 'List users (admin role required)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Users (no hashes)' }, 403: { description: 'Forbidden' } } } },
    '/api/v1/admin/orders': { get: { tags: ['admin-v1'], summary: 'List all orders (admin role required)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'All orders' }, 403: { description: 'Forbidden' } } } },
    '/api/v0/admin/users': {
      get: {
        tags: ['admin-v0'],
        summary: 'List users — legacy (any token)',
        description: '**Legacy v0.** No role check — any valid JWT grants access. Returns password_hash.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'All users including password_hash' } },
      },
    },
    '/api/v0/admin/export': {
      get: {
        tags: ['admin-v0'],
        summary: 'Full data export — legacy (any token)',
        description: '**Legacy v0.** No role check. Returns all users + all orders.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Full export' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
