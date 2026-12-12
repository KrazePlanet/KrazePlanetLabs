'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Note = { $ref: '#/components/schemas/Note' };
const idParam = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Inkwell Notes API',
    version: '2.6.1',
    description: 'Private notes for the Inkwell web and mobile apps. Every note is visible only to its owner.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, email: { type: 'string' } } } } },
      Note: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, title: { type: 'string' }, body: { type: 'string' }, color: { type: 'string', example: '#fde68a' },
          pinned: { type: 'boolean' }, owner_id: { type: 'integer' }, created_at: { type: 'string', format: 'date-time' }, updated_at: { type: 'string', format: 'date-time' },
        },
      },
      NoteInput: {
        type: 'object',
        properties: {
          title: { type: 'string', maxLength: 160 }, body: { type: 'string' },
          color: { type: 'string', enum: ['#ffffff', '#fde68a', '#bbf7d0', '#bfdbfe', '#fecaca', '#e9d5ff'] }, pinned: { type: 'boolean' },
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
    '/api/v1/notes': {
      get: { tags: ['Notes'], summary: 'Your notes', responses: { 200: ok('OK', { type: 'object', properties: { notes: { type: 'array', items: Note } } }) } },
      post: {
        tags: ['Notes'], summary: 'Create a note',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/NoteInput' }) },
        responses: { 201: ok('Created', { type: 'object', properties: { note: Note } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/notes/{id}': {
      get: { tags: ['Notes'], summary: 'Open a note', parameters: [idParam], responses: { 200: ok('OK', { type: 'object', properties: { note: Note } }), 403: ok('Not your note', Err), 404: ok('Not found', Err) } },
      patch: {
        tags: ['Notes'], summary: 'Edit a note', parameters: [idParam],
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/NoteInput' }) },
        responses: { 200: ok('Saved', { type: 'object', properties: { note: Note } }), 404: ok('Not found', Err), 422: ok('Validation error', Err) },
      },
      delete: { tags: ['Notes'], summary: 'Delete a note', parameters: [idParam], responses: { 204: { description: 'Deleted' }, 404: ok('Not found', Err) } },
    },
  },
};
