'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Debugly API', version: '1.0.0', description: 'Task management service' },
  tags: [{ name: 'auth' }, { name: 'tasks' }, { name: 'debug' }],
  paths: {
    '/debug/config': { get: { tags: ['debug'], summary: 'Application configuration', description: 'Returns full application config including JWT secret and database credentials. Active when DEBUG=true.', responses: { 200: { description: 'Config object' } } } },
    '/debug/routes': { get: { tags: ['debug'], summary: 'Registered routes', responses: { 200: { description: 'Route list' } } } },
    '/debug/env': { get: { tags: ['debug'], summary: 'Environment variables', responses: { 200: { description: 'All env vars' } } } },
    '/debug/db': { get: { tags: ['debug'], summary: 'Database dump', description: 'Returns all users including password hashes.', responses: { 200: { description: 'Users table' } } } },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/tasks': { get: { tags: ['tasks'], summary: 'List tasks', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Tasks' } } }, post: { tags: ['tasks'], summary: 'Create task', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['title'], properties: { title: { type: 'string' }, description: { type: 'string' }, priority: { type: 'string', enum: ['low','medium','high'] } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/tasks/{id}': { patch: { tags: ['tasks'], summary: 'Update task', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { required: false, content: { 'application/json': { schema: { type: 'object', properties: { title: { type: 'string' }, description: { type: 'string' }, status: { type: 'string', enum: ['open','in_progress','done'] }, priority: { type: 'string', enum: ['low','medium','high'] } } } } } }, responses: { 200: { description: 'Updated' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
