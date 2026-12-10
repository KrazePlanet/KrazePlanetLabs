'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Repo = { $ref: '#/components/schemas/Repository' };
const idParam = [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }];

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Codeforge REST API',
    version: '1.14.2',
    description: 'Repositories, workspaces and users. Authenticate with a bearer token from `/api/v1/auth/login`.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      User: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, handle: { type: 'string' }, email: { type: 'string' } } },
      Repository: {
        type: 'object',
        properties: {
          id: { type: 'integer' },
          name: { type: 'string' },
          full_name: { type: 'string', example: 'acme-platform/docs' },
          owner_id: { type: 'integer', readOnly: true },
          description: { type: 'string' },
          visibility: { type: 'string', enum: ['public', 'private'] },
          default_branch: { type: 'string', example: 'main' },
          stars: { type: 'integer' },
          files: { type: 'array', nullable: true, description: 'Public repos, or repos you own', items: { type: 'object', properties: { path: { type: 'string' }, content: { type: 'string' } } } },
          can_admin: { type: 'boolean' },
        },
      },
      RepoSettings: {
        type: 'object',
        properties: { name: { type: 'string' }, description: { type: 'string' }, default_branch: { type: 'string' } },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a developer account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, user: { $ref: '#/components/schemas/User' } } }) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Signed in', { type: 'object', properties: { token: { type: 'string' }, user: { $ref: '#/components/schemas/User' } } }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/user': { get: { tags: ['Users'], summary: 'The authenticated user', responses: { 200: ok('OK', { type: 'object', properties: { user: { $ref: '#/components/schemas/User' } } }) } } },
    '/api/v1/repos': { get: { tags: ['Repositories'], summary: 'Repositories you own', responses: { 200: ok('OK', { type: 'object', properties: { repos: { type: 'array', items: Repo } } }) } } },
    '/api/v1/workspace/repos': { get: { tags: ['Workspaces'], summary: 'Repositories in your workspace', responses: { 200: ok('OK', { type: 'object', properties: { workspace: { type: 'string' }, repos: { type: 'array', items: Repo } } }) } } },
    '/api/v1/repos/{id}': {
      get: { tags: ['Repositories'], summary: 'Get a repository', parameters: idParam, responses: { 200: ok('OK', { type: 'object', properties: { repo: Repo } }), 404: ok('Not found', Err) } },
      patch: {
        tags: ['Repositories'], summary: 'Update repository settings', parameters: idParam,
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/RepoSettings' }) },
        responses: { 200: ok('Updated', { type: 'object', properties: { repo: Repo } }), 404: ok('Not found', Err) },
      },
    },
  },
};
