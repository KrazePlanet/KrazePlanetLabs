'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Swaggerly API', version: '1.0.0', description: 'Invoice and billing API' },
  tags: [{ name: 'auth' }, { name: 'invoices' }, { name: 'admin' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/invoices': { get: { tags: ['invoices'], summary: 'List invoices', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Invoices' } } }, post: { tags: ['invoices'], summary: 'Create invoice', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['client_name','amount'], properties: { client_name: { type: 'string' }, amount: { type: 'number' }, due_date: { type: 'string', format: 'date' }, line_items: { type: 'array', items: { type: 'object' } } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/admin/invoices': {
      get: {
        tags: ['admin'],
        summary: 'List all invoices (admin)',
        description: 'Returns all invoices across all users. Requires X-Admin-Token header.',
        security: [{ adminToken: [] }],
        parameters: [{ name: 'X-Admin-Token', in: 'header', required: true, schema: { type: 'string', example: 'sk-admin-7f3a9b2c4e1d6f8a' } }],
        responses: { 200: { description: 'All invoices' } },
      },
    },
    '/api/v1/admin/invoices/{id}': {
      delete: {
        tags: ['admin'],
        summary: 'Delete any invoice (admin)',
        description: 'Hard-deletes an invoice by ID. Requires X-Admin-Token header.',
        security: [{ adminToken: [] }],
        parameters: [
          { name: 'id', in: 'path', required: true, schema: { type: 'integer' } },
          { name: 'X-Admin-Token', in: 'header', required: true, schema: { type: 'string', example: 'sk-admin-7f3a9b2c4e1d6f8a' } },
        ],
        responses: { 200: { description: 'Deleted' } },
      },
    },
    '/api/v1/admin/users': {
      get: {
        tags: ['admin'],
        summary: 'List all users (admin)',
        description: 'Returns all user records including password hashes. Requires X-Admin-Token header.',
        security: [{ adminToken: [] }],
        parameters: [{ name: 'X-Admin-Token', in: 'header', required: true, schema: { type: 'string', example: 'sk-admin-7f3a9b2c4e1d6f8a' } }],
        responses: { 200: { description: 'All users' } },
      },
    },
  },
  components: {
    securitySchemes: {
      bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' },
      adminToken: { type: 'apiKey', in: 'header', name: 'X-Admin-Token' },
    },
  },
};
