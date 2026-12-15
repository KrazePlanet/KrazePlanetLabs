'use strict';
const j = (s) => ({ 'application/json': { schema: s } });
const ok = (d, s) => ({ description: d, content: j(s) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Storehaus API', version: '2.0.0', description: 'Cloud file vault. `POST /files` claims a 5 MB per-file limit and a 5 MB total storage quota (see `GET /storage`), but neither is enforced server-side — files of any size are accepted and stored.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      FileSummary: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, mime_type: { type: 'string' }, size_bytes: { type: 'integer' }, created_at: { type: 'string', format: 'date-time' } } },
      FileFull: { allOf: [{ $ref: '#/components/schemas/FileSummary' }, { type: 'object', properties: { content: { type: 'string' } } }] },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object' }) } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 200: ok('OK', { type: 'object' }), 401: ok('Unauthorized', Err) } } },
    '/api/v1/me': { get: { tags: ['Account'], responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/storage': { get: { tags: ['Storage'], summary: 'View storage usage vs. quota', responses: { 200: ok('OK', { type: 'object', properties: { storage_used_bytes: { type: 'integer' }, storage_quota_bytes: { type: 'integer', description: 'Documented quota (never enforced).' }, note: { type: 'string' } } }) } } },
    '/api/v1/files': {
      get: { tags: ['Files'], responses: { 200: ok('OK', { type: 'object', properties: { files: { type: 'array', items: { $ref: '#/components/schemas/FileSummary' } }, storage_used_bytes: { type: 'integer' }, storage_quota_bytes: { type: 'integer' } } }) } },
      post: {
        tags: ['Files'], summary: 'Upload a file — no size or quota check',
        description: 'Stores a file (text content). **Documented limit: 5 MB per file, 5 MB total.** No server-side enforcement — arbitrarily large content is accepted.',
        requestBody: { required: true, content: j({ type: 'object', required: ['name'], properties: { name: { type: 'string', example: 'report.pdf' }, content: { type: 'string', description: 'File content. No size limit enforced.' }, mime_type: { type: 'string', default: 'application/octet-stream' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { file: { $ref: '#/components/schemas/FileSummary' } } }) },
      },
    },
    '/api/v1/files/{id}': {
      get: { tags: ['Files'], parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { file: { $ref: '#/components/schemas/FileFull' } } }), 404: ok('Not found', Err) } },
      delete: { tags: ['Files'], parameters: [id], responses: { 200: ok('Deleted', { type: 'object' }) } },
    },
  },
};
