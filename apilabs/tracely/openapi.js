'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Tracely API', version: '1.0.0', description: 'Expense tracking API' },
  tags: [{ name: 'auth' }, { name: 'expenses' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/expenses': { get: { tags: ['expenses'], summary: 'List expenses', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Expenses' } } }, post: { tags: ['expenses'], summary: 'Create expense', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['title','amount'], properties: { title: { type: 'string' }, amount: { type: 'number' }, category: { type: 'string' }, notes: { type: 'string' }, date: { type: 'string', format: 'date' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/expenses/{id}': {
      get: { tags: ['expenses'], summary: 'Get expense by ID', description: 'Note: invalid non-integer IDs trigger a database error which is returned verbatim including internal configuration.', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'string' } }], responses: { 200: { description: 'Expense' }, 500: { description: 'Internal error with stack trace' } } },
      delete: { tags: ['expenses'], summary: 'Delete expense', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Deleted' } } },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
