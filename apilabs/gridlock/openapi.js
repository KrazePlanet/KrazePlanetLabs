'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Gridlock API', version: '1.0.0', description: 'API key management dashboard. Admin endpoints require the `admin` role.' },
  servers: [{ url: '/api/v1' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
  },
  paths: {
    '/auth/signup': { post: { tags: ['Auth'], summary: 'Create account', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/auth/login': { post: { tags: ['Auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/auth/logout': { post: { tags: ['Auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/keys': { get: { tags: ['API Keys'], summary: 'List your API keys', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Keys' } } }, post: { tags: ['API Keys'], summary: 'Create API key', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name'], properties: { name: { type: 'string' }, scopes: { type: 'array', items: { type: 'string', enum: ['read', 'write'] } } } } } } }, responses: { 201: { description: 'Key created (raw key shown once)' } } } },
    '/keys/{id}': { delete: { tags: ['API Keys'], summary: 'Revoke API key', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Revoked' } } } },
    '/admin/users': { get: { tags: ['Admin'], summary: 'List all users with key counts (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Users' }, 403: { description: 'Forbidden' } } } },
  },
};
