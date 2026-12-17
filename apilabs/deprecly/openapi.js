'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Deprecly API', version: '2.0.0', description: 'Financial reporting API' },
  tags: [{ name: 'auth' }, { name: 'reports-v2', description: 'Current — analyst role required, internal fields stripped' }, { name: 'reports-v1', description: 'Deprecated — any valid token, internal fields included' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v2/reports': { get: { tags: ['reports-v2'], summary: 'List own reports (analyst role)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Reports — public fields only' }, 403: { description: 'Analyst role required' } } } },
    '/api/v2/reports/{id}': { get: { tags: ['reports-v2'], summary: 'Get report (analyst role)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Report — public fields only' }, 403: { description: 'Analyst role required' } } } },
    '/api/v1/reports': {
      get: {
        tags: ['reports-v1'],
        summary: 'List ALL reports (deprecated)',
        description: '**Deprecated.** No role check and no owner filter. Returns every report from every user including internal_margin, vendor_rate, forecast_adjustment.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'All reports with internal fields' } },
      },
    },
    '/api/v1/reports/{id}': {
      get: {
        tags: ['reports-v1'],
        summary: 'Get report by ID (deprecated)',
        description: '**Deprecated.** No role or ownership check. Returns internal_margin, vendor_rate, forecast_adjustment.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Report with internal fields' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
