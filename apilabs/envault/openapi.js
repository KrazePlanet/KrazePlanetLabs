'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Envault API', version: '1.0.0', description: 'Secret management service' },
  tags: [{ name: 'auth' }, { name: 'secrets' }, { name: 'actuator' }],
  paths: {
    '/actuator/health': { get: { tags: ['actuator'], summary: 'Health check', responses: { 200: { description: 'UP' } } } },
    '/actuator/env': { get: { tags: ['actuator'], summary: 'Environment properties', description: 'Returns all application environment properties including datasource credentials and JWT signing key.', responses: { 200: { description: 'Property sources' } } } },
    '/actuator/info': { get: { tags: ['actuator'], summary: 'Application info', responses: { 200: { description: 'Build info' } } } },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/secrets': { get: { tags: ['secrets'], summary: 'List secrets', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Secrets (names only)' } } }, post: { tags: ['secrets'], summary: 'Create secret', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','value'], properties: { name: { type: 'string' }, value: { type: 'string' }, description: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/secrets/{id}': { get: { tags: ['secrets'], summary: 'Reveal secret value', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Secret with plaintext value' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
