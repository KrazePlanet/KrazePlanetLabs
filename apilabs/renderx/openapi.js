'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'RenderX API', version: '1.0.0', description: 'URL content fetch and render service. Validates the initial URL against a blocklist but follows redirects without re-validation.' },
  tags: [
    { name: 'Auth' },
    { name: 'Renders', description: 'Fetch and render web content' },
  ],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], summary: 'Log in', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User with plan and renders_this_month' } } } },
    '/api/v1/render': {
      post: {
        tags: ['Renders'],
        summary: 'Fetch and render a URL',
        description: 'Validates the initial URL: blocks private/loopback IPs by string pattern. However, the check only applies to the initial URL — if the server receives a redirect, it follows without re-validating the destination. Decimal IP notation (e.g. 2130706433 for 127.0.0.1) also bypasses the string-based blocklist.',
        security: [{ bearerAuth: [] }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['url'], properties: { url: { type: 'string', format: 'uri' } } } } } },
        responses: { 200: { description: 'Render result with body content' }, 422: { description: 'URL blocked by validator' }, 502: { description: 'Render failed' } },
      },
    },
    '/api/v1/renders': { get: { tags: ['Renders'], summary: 'List past renders', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of renders' } } } },
    '/api/v1/renders/{id}': { get: { tags: ['Renders'], summary: 'Get render result with full body', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Full render including body' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
