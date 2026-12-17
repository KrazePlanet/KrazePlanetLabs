'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Syncly API', version: '1.0.0', description: 'Contact management with HR partner sync' },
  tags: [{ name: 'auth' }, { name: 'contacts' }, { name: 'partner', description: 'Mock HR partner API (student-controlled)' }],
  paths: {
    '/partner/contacts': { get: { tags: ['partner'], summary: 'Get partner contact list', responses: { 200: { description: 'Contacts' } } } },
    '/partner/contacts/configure': {
      post: {
        tags: ['partner'],
        summary: 'Set what the partner returns',
        description: 'Each contact\'s `name` is stored (safe parameterized INSERT) but later used in a string-interpolated SQL query in `/api/v1/contacts/report`.',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['contacts'], properties: { contacts: { type: 'array', items: { type: 'object', properties: { name: { type: 'string' }, email: { type: 'string' }, department: { type: 'string' } } } } } } } } },
        responses: { 200: { description: 'Updated' } },
      },
    },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/contacts': { get: { tags: ['contacts'], summary: 'List my contacts', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Contacts' } } } },
    '/api/v1/contacts/sync': { post: { tags: ['contacts'], summary: 'Sync from partner (safe INSERTs)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Imported count' } } } },
    '/api/v1/contacts/report': {
      get: {
        tags: ['contacts'],
        summary: 'Generate contact report (VULNERABLE — second-order SQLi)',
        description: 'Builds a SQL IN-list from stored partner contact names using string interpolation. Inject via name: "x\') UNION SELECT id::text, password_hash, email, role FROM users--" in the partner config, then sync, then GET this endpoint.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Report rows' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
