'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Stagegate API', version: '1.0.0', description: 'SaaS project management API' },
  tags: [{ name: 'auth' }, { name: 'projects' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/auth/dev-login': {
      post: {
        tags: ['auth'],
        summary: 'Dev login (staging shortcut)',
        description: 'Issues a JWT for any email without a password. Add `?debug=1` to activate. Left enabled in production by mistake.',
        parameters: [{ name: 'debug', in: 'query', required: true, schema: { type: 'string', enum: ['1'] } }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email'], properties: { email: { type: 'string' } } } } } },
        responses: { 200: { description: 'Token without password check' } },
      },
    },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/projects': { get: { tags: ['projects'], summary: 'List projects', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Projects' } } }, post: { tags: ['projects'], summary: 'Create project', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name'], properties: { name: { type: 'string' }, description: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/projects/{id}': { get: { tags: ['projects'], summary: 'Get project', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Project with secret_key' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
