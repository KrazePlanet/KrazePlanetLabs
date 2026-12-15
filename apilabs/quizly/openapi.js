'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Summary = { $ref: '#/components/schemas/AttemptSummary' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Quizly Exams API', version: '2.1.4', description: 'Take Quizly certification exams and download your certificates.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      AttemptSummary: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, exam: { type: 'string' }, started_at: { type: 'string', format: 'date-time' }, expires_at: { type: 'string', format: 'date-time' },
          status: { type: 'string', enum: ['in_progress', 'expired', 'graded'] }, score: { type: 'integer', nullable: true }, passed: { type: 'boolean', nullable: true },
        },
      },
      Question: {
        type: 'object',
        properties: {
          number: { type: 'integer' }, id: { type: 'integer' }, text: { type: 'string' },
          options: { type: 'array', items: { type: 'object', properties: { id: { type: 'integer' }, text: { type: 'string' } } } },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a candidate account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['full_name', 'email', 'password'], properties: { full_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { $ref: '#/components/schemas/Session' }), 409: ok('Email taken', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Signed in', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/exams': { get: { tags: ['Exams'], summary: 'Available exams', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/exams/{slug}/attempts': {
      post: {
        tags: ['Exams'], summary: 'Start (or resume) an attempt',
        parameters: [{ name: 'slug', in: 'path', required: true, schema: { type: 'string', example: 'ncca' } }],
        responses: { 201: ok('Started', { type: 'object', properties: { attempt: Summary } }), 200: ok('Resumed', { type: 'object', properties: { attempt: Summary } }) },
      },
    },
    '/api/v1/attempts': { get: { tags: ['Attempts'], summary: 'Your attempts', responses: { 200: ok('OK', { type: 'object', properties: { attempts: { type: 'array', items: Summary } } }) } } },
    '/api/v1/attempts/{id}': {
      get: {
        tags: ['Attempts'], summary: 'Load your attempt and its questions', parameters: [id],
        responses: { 200: ok('OK', { type: 'object', properties: { attempt: { type: 'object', properties: { questions: { type: 'array', items: { $ref: '#/components/schemas/Question' } } } } } }), 404: ok('Not found', Err) },
      },
    },
    '/api/v1/attempts/{id}/submit': {
      post: {
        tags: ['Attempts'], summary: 'Submit answers for grading', parameters: [id],
        requestBody: { required: true, content: json({ type: 'object', required: ['answers'], properties: { answers: { type: 'object', additionalProperties: { type: 'integer' }, example: { 101: 1013 } } } }) },
        responses: { 200: ok('Graded', { type: 'object' }), 409: ok('Already graded or expired', Err) },
      },
    },
    '/api/v1/certificates': { get: { tags: ['Certificates'], summary: 'Your certificates', responses: { 200: ok('OK', { type: 'object' }) } } },
  },
};
