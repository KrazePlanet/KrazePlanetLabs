'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Corsify API', version: '1.0.0', description: 'Analytics SaaS API' },
  tags: [{ name: 'auth' }, { name: 'analytics' }, { name: 'events' }, { name: 'keys' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User + API keys' } } } },
    '/api/v1/analytics': { get: { tags: ['analytics'], summary: 'Get analytics data', description: 'Returns the authenticated user\'s events, API keys, and account details.', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Analytics payload' } } } },
    '/api/v1/events': { post: { tags: ['events'], summary: 'Track event', security: [{ bearerAuth: [] }, { apiKey: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name'], properties: { name: { type: 'string' }, properties: { type: 'object' }, session_id: { type: 'string' } } } } } }, responses: { 201: { description: 'Event tracked' } } } },
    '/api/v1/keys': { get: { tags: ['keys'], summary: 'List API keys', security: [{ bearerAuth: [] }], responses: { 200: { description: 'API keys' } } } },
  },
  components: {
    securitySchemes: {
      bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' },
      apiKey: { type: 'apiKey', in: 'header', name: 'X-Api-Key' },
    },
  },
};
