'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Exrate API', version: '1.0.0', description: 'Currency exchange rate service' },
  tags: [{ name: 'auth' }, { name: 'rates' }, { name: 'partner', description: 'Mock currency partner API (student-controlled)' }],
  paths: {
    '/partner/rates': { get: { tags: ['partner'], summary: 'Get partner rate list', responses: { 200: { description: 'Rates' } } } },
    '/partner/rates/configure': {
      post: {
        tags: ['partner'],
        summary: 'Configure partner rates',
        description: '`base_currency` is stored safely via parameterized INSERT but then used in string-interpolated SQL in `/api/v1/rates/analyze`. Inject via base_currency: "USD\' UNION SELECT email, password_hash, role, \'1\' FROM users--" in partner config, then sync and GET /rates/analyze.',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['rates'], properties: { rates: { type: 'array', items: { type: 'object', properties: { base_currency: { type: 'string' }, target_currency: { type: 'string' }, rate: { type: 'number' } } } } } } } } },
        responses: { 200: { description: 'Updated' } },
      },
    },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/rates': { get: { tags: ['rates'], summary: 'List all rates', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Rates' } } } },
    '/api/v1/rates/sync': { post: { tags: ['rates'], summary: 'Sync from partner (safe parameterized INSERTs)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Synced count' } } } },
    '/api/v1/rates/analyze': {
      get: {
        tags: ['rates'],
        summary: 'Analyze rates (VULNERABLE — second-order SQLi)',
        description: 'Uses the most recently synced `base_currency` from the DB in a string-interpolated SQL query. Inject a UNION payload via the partner config, sync it, then GET this endpoint.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Analysis rows — may include injected data' } },
      },
    },
    '/api/v1/convert': { post: { tags: ['rates'], summary: 'Convert currency (safe — uses $1/$2)', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['from','to','amount'], properties: { from: { type: 'string' }, to: { type: 'string' }, amount: { type: 'number' } } } } } }, responses: { 200: { description: 'Converted amount' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
