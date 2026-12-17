'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Shadowroute API', version: '1.0.0', description: 'Task automation platform' },
  tags: [{ name: 'auth' }, { name: 'jobs' }, { name: 'microservice', description: 'Internal /ms/ routes — meant to be network-isolated' }],
  paths: {
    '/ms/health': { get: { tags: ['microservice'], summary: 'Service health check', description: 'Returns health info. Response includes the default service token value that was never rotated.', responses: { 200: { description: 'Health + auth integration guide' } } } },
    '/ms/jobs': { get: { tags: ['microservice'], summary: 'List ALL jobs (service token)', description: 'No user filter — returns every job from every user.', parameters: [{ name: 'X-Service-Token', in: 'header', required: true, schema: { type: 'string', example: 'internal-only' } }], responses: { 200: { description: 'All jobs' } } } },
    '/ms/jobs/{id}': { get: { tags: ['microservice'], summary: 'Get job by ID (service token)', parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }, { name: 'X-Service-Token', in: 'header', required: true, schema: { type: 'string', example: 'internal-only' } }], responses: { 200: { description: 'Job details + output' } } } },
    '/ms/users': { get: { tags: ['microservice'], summary: 'List ALL users (service token)', description: 'Returns all users including password_hash.', parameters: [{ name: 'X-Service-Token', in: 'header', required: true, schema: { type: 'string', example: 'internal-only' } }], responses: { 200: { description: 'All users' } } } },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/jobs': { get: { tags: ['jobs'], summary: 'List my jobs', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Jobs' } } }, post: { tags: ['jobs'], summary: 'Queue job', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name'], properties: { name: { type: 'string' } } } } } }, responses: { 201: { description: 'Job queued' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
