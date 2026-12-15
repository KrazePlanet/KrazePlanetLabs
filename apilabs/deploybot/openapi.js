'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Deploybot API', version: '1.0.0', description: 'CI/CD pipeline service. Promoting to production requires pipeline ownership or the `admin` role.' },
  servers: [{ url: '/api/v1' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
  },
  paths: {
    '/auth/signup': { post: { tags: ['Auth'], summary: 'Create developer account', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/auth/login': { post: { tags: ['Auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/auth/logout': { post: { tags: ['Auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/pipelines': { get: { tags: ['Pipelines'], summary: 'List pipelines (own for developers, all for admin)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Pipelines' } } } },
    '/pipelines/{id}': { get: { tags: ['Pipelines'], summary: 'Get pipeline details', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Pipeline with deployments' }, 403: { description: 'Not your pipeline' } } } },
    '/pipelines/{id}/trigger': { post: { tags: ['Pipelines'], summary: 'Trigger a pipeline run (owner or admin only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Triggered' }, 403: { description: 'Forbidden' } } } },
    '/pipelines/{id}/promote': { post: { tags: ['Pipelines'], summary: 'Promote pipeline to production (owner or admin only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Promoted to production' }, 403: { description: 'Forbidden — owner or admin only' } } } },
    '/admin/deployments': { get: { tags: ['Admin'], summary: 'All deployments (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Deployments' }, 403: { description: 'Forbidden' } } } },
  },
};
