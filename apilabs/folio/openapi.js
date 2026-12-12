'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const File = { $ref: '#/components/schemas/File' };
const pathParam = { name: 'path', in: 'query', required: true, schema: { type: 'string', example: 'users/4817/invoices/INV-2026-001.csv' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Folio Files API', version: '2.1.3', description: 'Private document storage for Folio freelancers: list, upload, download and delete your files.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      File: {
        type: 'object',
        properties: {
          path: { type: 'string', example: 'users/4817/invoices/INV-2026-001.csv' }, name: { type: 'string' }, folder: { type: 'string' },
          content_type: { type: 'string' }, size: { type: 'integer' }, uploaded_at: { type: 'string', format: 'date-time' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account', security: [],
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
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/files': {
      get: { tags: ['Files'], summary: 'Your files', responses: { 200: ok('OK', { type: 'object', properties: { root: { type: 'string' }, files: { type: 'array', items: File } } }) } },
      post: {
        tags: ['Files'], summary: 'Upload a file (max 1 MB)',
        requestBody: { required: true, content: { 'multipart/form-data': { schema: { type: 'object', required: ['file'], properties: { file: { type: 'string', format: 'binary' }, folder: { type: 'string', enum: ['', 'invoices', 'contracts'] } } } } } },
        responses: { 201: ok('Uploaded', { type: 'object', properties: { file: File } }), 422: ok('Validation error', Err) },
      },
      delete: { tags: ['Files'], summary: 'Delete one of your files', parameters: [pathParam], responses: { 204: { description: 'Deleted' }, 404: ok('Not found', Err) } },
    },
    '/api/v1/files/download': {
      get: {
        tags: ['Files'], summary: 'Download one of your files', parameters: [pathParam],
        responses: { 200: { description: 'The file' }, 400: ok('Invalid path', Err), 404: ok('Not found', Err) },
      },
    },
  },
};
