'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Adminly API', version: '1.0.0', description: 'User management platform. Admin endpoints require the `admin` role.' },
  servers: [{ url: '/api/v1' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      User: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' }, role: { type: 'string', enum: ['user', 'admin'] }, status: { type: 'string', enum: ['active', 'suspended'] }, created_at: { type: 'string', format: 'date-time' } } },
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
    },
  },
  paths: {
    '/auth/signup': { post: { tags: ['Auth'], summary: 'Create account', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/auth/login': { post: { tags: ['Auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/auth/logout': { post: { tags: ['Auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User object' } } } },
    '/users': { get: { tags: ['Users'], summary: 'List all users', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User list' } } } },
    '/users/{id}': {
      get: { tags: ['Users'], summary: 'Get user by ID', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'User' }, 404: { description: 'Not found' } } },
      delete: { tags: ['Users'], summary: 'Delete user (admin only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Deleted' }, 403: { description: 'Forbidden' }, 404: { description: 'Not found' } } },
    },
    '/admin/users/{id}/suspend': { post: { tags: ['Admin'], summary: 'Suspend user (admin only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'OK' }, 403: { description: 'Forbidden' } } } },
    '/admin/stats': { get: { tags: ['Admin'], summary: 'Platform stats (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Stats' }, 403: { description: 'Forbidden' } } } },
    '/audit-log': { get: { tags: ['Admin'], summary: 'Audit log (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Log entries' }, 403: { description: 'Forbidden' } } } },
  },
};
