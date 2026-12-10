'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Freelancer = { $ref: '#/components/schemas/Freelancer' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Hirely Freelancer API',
    version: '2.6.3',
    description: 'API for the Hirely freelancer apps. Client contact details on jobs are released only to identity-verified freelancers.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Freelancer: {
        type: 'object',
        properties: {
          id: { type: 'integer' },
          name: { type: 'string' },
          email: { type: 'string' },
          headline: { type: 'string' },
          bio: { type: 'string' },
          skills: { type: 'string' },
          hourly_rate: { type: 'number' },
          country: { type: 'string' },
          kyc_status: { type: 'string', enum: ['not_started', 'pending_review', 'approved', 'rejected'], readOnly: true },
          verified: { type: 'boolean', readOnly: true, description: 'true once identity verification is approved' },
        },
      },
      ProfileUpdate: {
        type: 'object',
        properties: { name: { type: 'string' }, headline: { type: 'string' }, bio: { type: 'string' }, skills: { type: 'string' }, hourly_rate: { type: 'number' }, country: { type: 'string' } },
      },
      Job: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, title: { type: 'string' }, description: { type: 'string' }, budget: { type: 'string' },
          job_type: { type: 'string' }, skills: { type: 'string' }, proposals: { type: 'integer' },
          client_company: { type: 'string' }, client_location: { type: 'string' },
          client_contact: { type: 'object', nullable: true, description: 'Only for verified freelancers', properties: { name: { type: 'string' }, email: { type: 'string' }, phone: { type: 'string' }, address: { type: 'string' } } },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v2/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a freelancer account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, country: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, freelancer: Freelancer } }), 409: ok('Email taken', Err) },
      },
    },
    '/api/v2/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Logged in', { type: 'object', properties: { token: { type: 'string' }, freelancer: Freelancer } }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v2/profile': {
      get: { tags: ['Profile'], summary: 'Your profile', responses: { 200: ok('OK', { type: 'object', properties: { freelancer: Freelancer } }) } },
      put: {
        tags: ['Profile'], summary: 'Update your profile',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/ProfileUpdate' }) },
        responses: { 200: ok('Updated', { type: 'object', properties: { freelancer: Freelancer } }) },
      },
    },
    '/api/v2/kyc/submit': {
      post: { tags: ['Verification'], summary: 'Submit an ID document for review', responses: { 200: ok('Submitted', { type: 'object', properties: { kyc_status: { type: 'string' }, reference: { type: 'string' } } }) } },
    },
    '/api/v2/jobs': {
      get: { tags: ['Jobs'], summary: 'Open jobs', responses: { 200: ok('OK', { type: 'object', properties: { jobs: { type: 'array', items: { $ref: '#/components/schemas/Job' } }, verified: { type: 'boolean' } } }) } },
    },
    '/api/v2/jobs/{id}': {
      get: {
        tags: ['Jobs'], summary: 'One job',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: ok('OK', { type: 'object', properties: { job: { $ref: '#/components/schemas/Job' } } }), 404: ok('Not found', Err) },
      },
    },
  },
};
