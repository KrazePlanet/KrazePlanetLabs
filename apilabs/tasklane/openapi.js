'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.
// Staff routes (/api/v1/admin/*) are internal and not listed.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const User = { $ref: '#/components/schemas/User' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Tasklane API',
    version: '1.8.0',
    description: 'Public REST API for Tasklane workspaces. Sign up or log in to get a bearer token, then call the task endpoints with `Authorization: Bearer <token>`.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      User: {
        type: 'object',
        properties: {
          id: { type: 'integer', example: 12 },
          name: { type: 'string', example: 'Sam Carter' },
          email: { type: 'string', example: 'sam@acme.io' },
          company: { type: 'string', example: 'Acme Inc' },
          role: { type: 'string', example: 'member' },
          plan: { type: 'string', example: 'free' },
          created_at: { type: 'string', format: 'date-time' },
        },
      },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: User } },
      Task: {
        type: 'object',
        properties: { id: { type: 'integer' }, title: { type: 'string' }, list: { type: 'string', enum: ['To do', 'In progress', 'Done'] }, done: { type: 'boolean' }, created_at: { type: 'string', format: 'date-time' } },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a workspace account', security: [],
        requestBody: {
          required: true,
          content: json({
            type: 'object', required: ['name', 'email', 'password'],
            properties: { name: { type: 'string' }, company: { type: 'string' }, email: { type: 'string', format: 'email' }, password: { type: 'string', minLength: 8 } },
          }),
        },
        responses: { 201: ok('Account created', { $ref: '#/components/schemas/Session' }), 409: ok('Email taken', Err), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Logged in', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/users/me': {
      get: { tags: ['Account'], summary: 'The signed-in user', responses: { 200: ok('OK', { type: 'object', properties: { user: User } }), 401: ok('Not signed in', Err) } },
    },
    '/api/v1/tasks': {
      get: { tags: ['Tasks'], summary: 'Your tasks', responses: { 200: ok('OK', { type: 'object', properties: { tasks: { type: 'array', items: { $ref: '#/components/schemas/Task' } } } }) } },
      post: {
        tags: ['Tasks'], summary: 'Add a task',
        requestBody: { required: true, content: json({ type: 'object', required: ['title'], properties: { title: { type: 'string', maxLength: 200 } } }) },
        responses: { 201: ok('Created; returns the updated list', { type: 'object' }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/tasks/{id}': {
      patch: {
        tags: ['Tasks'], summary: 'Mark a task done / not done',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        requestBody: { required: true, content: json({ type: 'object', properties: { done: { type: 'boolean' } } }) },
        responses: { 200: ok('OK', { type: 'object' }) },
      },
    },
  },
};
