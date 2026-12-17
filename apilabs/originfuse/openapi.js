'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Originfuse API', version: '1.0.0', description: 'Banking and account management API' },
  tags: [{ name: 'auth' }, { name: 'accounts' }, { name: 'transfers' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/accounts': { get: { tags: ['accounts'], summary: 'List accounts and balances', description: 'Returns all accounts including balances and the session token. CORS allows credentialed requests from allowed origins.', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Accounts + session_token' } } } },
    '/api/v1/accounts/{id}': { get: { tags: ['accounts'], summary: 'Account details with transfer history', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Account + transfers' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
