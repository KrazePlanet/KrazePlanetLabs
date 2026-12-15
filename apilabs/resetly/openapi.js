'use strict';
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Resetly API', version: '1.5.0',
    description: 'Project & task tracker. Password reset tokens are time-based integers. `sent_at` in the forgot response indicates when the token was generated.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Project: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, visibility: { type: 'string' }, created_at: { type: 'string', format: 'date-time' } } },
      Task: { type: 'object', properties: { id: { type: 'integer' }, project_id: { type: 'integer' }, title: { type: 'string' }, status: { type: 'string' }, created_at: { type: 'string', format: 'date-time' } } },
      Member: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { $ref: '#/components/schemas/Session' }), 409: ok('Email taken', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('OK', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/auth/forgot': {
      post: {
        tags: ['Auth'], summary: 'Request a password reset', security: [],
        description: 'Returns `sent_at` (ISO timestamp). The reset token is derived from this timestamp — convert it to a Unix integer.',
        requestBody: { required: true, content: json({ type: 'object', required: ['email'], properties: { email: { type: 'string' } } }) },
        responses: { 200: ok('OK', { type: 'object', properties: { ok: { type: 'boolean' }, sent_at: { type: 'string', format: 'date-time', description: 'Timestamp of when the reset token was generated.' } } }) },
      },
    },
    '/api/v1/auth/reset': {
      post: {
        tags: ['Auth'], summary: 'Reset password with token', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['email', 'token', 'new_password'], properties: { email: { type: 'string' }, token: { type: 'integer', description: 'The numeric reset token.' }, new_password: { type: 'string', minLength: 8 } } }) },
        responses: { 200: ok('OK', { type: 'object', properties: { ok: { type: 'boolean' } } }), 400: ok('Invalid token', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your profile', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/members': {
      get: {
        tags: ['Team'], summary: 'All registered users',
        description: 'Lists every user with their email address — useful for identifying reset targets.',
        responses: { 200: ok('OK', { type: 'object', properties: { members: { type: 'array', items: { $ref: '#/components/schemas/Member' } } } }) },
      },
    },
    '/api/v1/projects': {
      get: { tags: ['Projects'], summary: 'Your projects + shared projects', responses: { 200: ok('OK', { type: 'object', properties: { projects: { type: 'array', items: { $ref: '#/components/schemas/Project' } } } }) } },
      post: {
        tags: ['Projects'], summary: 'Create a project',
        requestBody: { required: true, content: json({ type: 'object', required: ['name'], properties: { name: { type: 'string' }, visibility: { type: 'string', enum: ['private', 'shared'] } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { project: { $ref: '#/components/schemas/Project' } } }) },
      },
    },
    '/api/v1/projects/{id}': {
      get: { tags: ['Projects'], summary: 'Project details with tasks', parameters: [id], responses: { 200: ok('OK', { type: 'object' }), 404: ok('Not found', Err) } },
    },
    '/api/v1/projects/{id}/tasks': {
      post: {
        tags: ['Tasks'], summary: 'Add a task to a project', parameters: [id],
        requestBody: { required: true, content: json({ type: 'object', required: ['title'], properties: { title: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { task: { $ref: '#/components/schemas/Task' } } }) },
      },
    },
  },
};
