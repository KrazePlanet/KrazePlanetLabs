'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'PdfCraft API', version: '1.0.0', description: 'Document creation and PDF export with cover image support.' },
  tags: [
    { name: 'Auth' },
    { name: 'Documents', description: 'Create and manage documents' },
  ],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], summary: 'Log in', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/documents': {
      get: { tags: ['Documents'], summary: 'List documents', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of documents' } } },
      post: {
        tags: ['Documents'], summary: 'Create a document',
        security: [{ bearerAuth: [] }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['title'], properties: { title: { type: 'string' }, body: { type: 'string' }, cover_image_url: { type: 'string', format: 'uri', description: 'URL to fetch and embed as cover image' }, template: { type: 'string', enum: ['default','minimal','bold'] } } } } } },
        responses: { 201: { description: 'Document created' } },
      },
    },
    '/api/v1/documents/{id}': {
      put: { tags: ['Documents'], summary: 'Update a document', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', properties: { title: { type: 'string' }, body: { type: 'string' }, cover_image_url: { type: 'string' }, template: { type: 'string' } } } } } }, responses: { 200: { description: 'Updated' } } },
    },
    '/api/v1/documents/{id}/export': {
      get: {
        tags: ['Documents'],
        summary: 'Export document as PDF — fetches cover_image_url and returns it base64-encoded in cover.data',
        description: 'Server fetches the cover_image_url at export time. The raw response (any content type) is base64-encoded and returned in cover.data.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Export payload with cover.data as base64 of fetched URL content' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
