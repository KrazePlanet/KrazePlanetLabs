'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Profile = { $ref: '#/components/schemas/Profile' };
const idParam = { name: 'id', in: 'path', required: true, schema: { type: 'integer' }, description: 'Your user id, from /api/v1/me' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Peoplify HR API',
    version: '3.8.2',
    description: 'Employee self-service API for Peoplify: sign-in, company directory and your HR profile.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, email: { type: 'string' } } } } },
      Card: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, job_title: { type: 'string' }, department: { type: 'string' }, location: { type: 'string' }, avatar_color: { type: 'string' } } },
      Profile: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, full_name: { type: 'string' }, email: { type: 'string' }, job_title: { type: 'string' }, department: { type: 'string' },
          location: { type: 'string' }, date_of_birth: { type: 'string' }, phone: { type: 'string' }, home_address: { type: 'string' },
          national_id: { type: 'string' }, bank_name: { type: 'string' }, bank_account: { type: 'string' }, salary: { type: 'string' },
          emergency_contact: { type: 'string' }, avatar_color: { type: 'string' }, start_date: { type: 'string' },
        },
      },
      ProfileUpdate: {
        type: 'object',
        properties: {
          phone: { type: 'string' }, home_address: { type: 'string' }, emergency_contact: { type: 'string' }, location: { type: 'string' },
          date_of_birth: { type: 'string', example: '1990-01-31' }, bank_name: { type: 'string' }, bank_account: { type: 'string' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create your employee account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['full_name', 'email', 'password'], properties: { full_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { $ref: '#/components/schemas/Session' }) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Signed in', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Who am I', responses: { 200: ok('OK', { type: 'object', properties: { user: { type: 'object' } } }) } } },
    '/api/v1/directory': {
      get: { tags: ['Directory'], summary: 'Company directory', responses: { 200: ok('OK', { type: 'object', properties: { company: { type: 'string' }, employees: { type: 'array', items: { $ref: '#/components/schemas/Card' } } } }) } },
    },
    '/api/v1/users/{id}/profile': {
      get: {
        tags: ['Profile'], summary: 'Get your HR profile', parameters: [idParam],
        responses: { 200: ok('OK', { type: 'object', properties: { profile: Profile } }), 404: ok('Not found', Err) },
      },
      put: {
        tags: ['Profile'], summary: 'Update your HR profile', parameters: [idParam],
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/ProfileUpdate' }) },
        responses: { 200: ok('Updated', { type: 'object', properties: { profile: Profile } }), 403: ok('Not your profile', Err) },
      },
    },
  },
};
