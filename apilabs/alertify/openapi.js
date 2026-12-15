'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'Alertify API', version: '1.0.0', description: 'Uptime monitoring and alerting. Add monitors with any check_url — the server fetches them and returns distinct error codes usable as a port-scan oracle.' },
  tags: [
    { name: 'Auth' },
    { name: 'Monitors', description: 'Uptime monitors' },
  ],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], summary: 'Log in', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/monitors': {
      get: { tags: ['Monitors'], summary: 'List monitors', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of monitors' } } },
      post: {
        tags: ['Monitors'], summary: 'Create a monitor',
        security: [{ bearerAuth: [] }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','check_url'], properties: { name: { type: 'string' }, check_url: { type: 'string', format: 'uri', description: 'URL to check — no SSRF protection' }, alert_webhook_url: { type: 'string' }, interval_minutes: { type: 'integer', default: 5 } } } } } },
        responses: { 201: { description: 'Monitor created' } },
      },
    },
    '/api/v1/monitors/{id}': {
      put: { tags: ['Monitors'], summary: 'Update a monitor', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', properties: { name: { type: 'string' }, check_url: { type: 'string' }, alert_webhook_url: { type: 'string' }, interval_minutes: { type: 'integer' } } } } } }, responses: { 200: { description: 'Updated' } } },
      delete: { tags: ['Monitors'], summary: 'Delete a monitor', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Deleted' } } },
    },
    '/api/v1/monitors/{id}/check': {
      post: {
        tags: ['Monitors'],
        summary: 'Run an immediate check on this monitor',
        description: 'Server fetches check_url and returns status, response_code, error_code (ECONNREFUSED / ETIMEDOUT / ENOTFOUND / ERROR), and response_time_ms.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Check result with error_code oracle' } },
      },
    },
    '/api/v1/monitors/{id}/results': { get: { tags: ['Monitors'], summary: 'Check result history', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Array of check results' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
