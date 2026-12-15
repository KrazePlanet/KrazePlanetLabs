'use strict';
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Pingboard API', version: '1.2.0',
    description: 'On-call rotation tracker. Every user has a 4-digit backup PIN for mobile login via POST /api/v1/auth/pin.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      TeamMember: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' }, role: { type: 'string', enum: ['member', 'oncall'] }, team: { type: 'string' } } },
      Incident: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, title: { type: 'string' }, severity: { type: 'string' }, team: { type: 'string' },
          summary: { type: 'string' }, runbook: { type: 'string', nullable: true, description: 'Only populated for users with role "oncall".' },
          created_at: { type: 'string', format: 'date-time' }, resolved_at: { type: 'string', format: 'date-time', nullable: true },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 }, team: { type: 'string' } } }) },
        responses: { 201: ok('Created — response includes your 4-digit PIN', { $ref: '#/components/schemas/Session' }), 409: ok('Email taken', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in with password', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('OK', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/auth/pin': {
      post: {
        tags: ['Auth'], summary: 'Quick login with 4-digit PIN', security: [],
        description: 'Mobile quick-login. Accepts email + 4-digit PIN. No attempt limit.',
        requestBody: { required: true, content: json({ type: 'object', required: ['email', 'pin'], properties: { email: { type: 'string' }, pin: { type: 'string', pattern: '^[0-9]{4}$', example: '0000' } } }) },
        responses: { 200: ok('OK', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong PIN', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your profile (includes your PIN)', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/me/pin': {
      patch: {
        tags: ['Account'], summary: 'Change your PIN',
        requestBody: { required: true, content: json({ type: 'object', required: ['pin'], properties: { pin: { type: 'string', pattern: '^[0-9]{4}$' } } }) },
        responses: { 200: ok('Updated', { type: 'object' }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/team': {
      get: {
        tags: ['Team'], summary: 'On-call schedule and team list',
        responses: { 200: ok('OK', { type: 'object', properties: { team: { type: 'array', items: { $ref: '#/components/schemas/TeamMember' } } } }) },
      },
    },
    '/api/v1/incidents': {
      get: {
        tags: ['Incidents'], summary: 'List active incidents',
        description: '`runbook` is null for users with role "member". On-call engineers see the full runbook.',
        responses: { 200: ok('OK', { type: 'object', properties: { incidents: { type: 'array', items: { $ref: '#/components/schemas/Incident' } } } }) },
      },
    },
    '/api/v1/incidents/{id}': {
      get: {
        tags: ['Incidents'], summary: 'Incident detail', parameters: [id],
        responses: { 200: ok('OK', { type: 'object', properties: { incident: { $ref: '#/components/schemas/Incident' } } }), 404: ok('Not found', Err) },
      },
    },
  },
};
