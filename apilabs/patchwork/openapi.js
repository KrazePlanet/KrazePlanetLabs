'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Patchwork API', version: '1.0.0', description: 'Bug tracker. Deleting issues requires the `admin` role. Supports X-HTTP-Method-Override header.' },
  servers: [{ url: '/api/v1' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
  },
  paths: {
    '/auth/signup': { post: { tags: ['Auth'], summary: 'Create account', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/auth/login': { post: { tags: ['Auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/auth/logout': { post: { tags: ['Auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/projects': { get: { tags: ['Projects'], summary: 'List projects', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Projects' } } } },
    '/issues': { get: { tags: ['Issues'], summary: 'List issues', security: [{ bearerAuth: [] }], parameters: [{ name: 'project_id', in: 'query', schema: { type: 'integer' } }], responses: { 200: { description: 'Issues' } } }, post: { tags: ['Issues'], summary: 'Create issue', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['project_id', 'title'], properties: { project_id: { type: 'integer' }, title: { type: 'string' }, body: { type: 'string' }, priority: { type: 'string', enum: ['low', 'medium', 'high', 'critical'] } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/issues/{id}': {
      get: { tags: ['Issues'], summary: 'Get issue (also supports X-HTTP-Method-Override: DELETE)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }, { name: 'X-HTTP-Method-Override', in: 'header', schema: { type: 'string' }, description: 'Override HTTP method (e.g. DELETE)' }], responses: { 200: { description: 'Issue with comments' } } },
      patch: { tags: ['Issues'], summary: 'Update issue', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { content: { 'application/json': { schema: { type: 'object', properties: { status: { type: 'string' }, priority: { type: 'string' }, assignee_id: { type: 'integer' } } } } } }, responses: { 200: { description: 'Updated' } } },
      delete: { tags: ['Issues'], summary: 'Delete issue (admin only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Deleted' }, 403: { description: 'Forbidden — admin only' } } },
    },
    '/issues/{id}/comments': { post: { tags: ['Issues'], summary: 'Add comment', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['body'], properties: { body: { type: 'string' } } } } } }, responses: { 201: { description: 'Comment created' } } } },
  },
};
