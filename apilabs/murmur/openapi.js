'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Message = { $ref: '#/components/schemas/Message' };
const idParam = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Murmur Messaging API', version: '1.9.4', description: 'Direct messages for the Murmur web and mobile apps.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Message: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, conversation_id: { type: 'integer' },
          sender: { type: 'object', properties: { id: { type: 'integer' }, display_name: { type: 'string' } } },
          body: { type: 'string' }, created_at: { type: 'string', format: 'date-time' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['display_name', 'email', 'password'], properties: { display_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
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
    '/api/v1/conversations': { get: { tags: ['Conversations'], summary: 'Your conversations', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/conversations/{id}/messages': {
      get: { tags: ['Conversations'], summary: 'Messages in one of your conversations', parameters: [idParam], responses: { 200: ok('OK', { type: 'object', properties: { messages: { type: 'array', items: Message } } }), 404: ok('Not found', Err) } },
      post: {
        tags: ['Conversations'], summary: 'Send a message', parameters: [idParam],
        requestBody: { required: true, content: json({ type: 'object', required: ['body'], properties: { body: { type: 'string', maxLength: 2000 } } }) },
        responses: { 201: ok('Sent', { type: 'object', properties: { message: Message } }), 404: ok('Not found', Err) },
      },
    },
    '/api/v1/messages/{id}': { get: { tags: ['Messages'], summary: 'One message', parameters: [idParam], responses: { 200: ok('OK', { type: 'object', properties: { message: Message } }), 403: ok('Not your conversation', Err), 404: ok('Not found', Err) } } },
    '/api/v1/messages/batch': {
      post: {
        tags: ['Messages'], summary: 'Several messages by id (notification previews)',
        requestBody: { required: true, content: json({ type: 'object', required: ['ids'], properties: { ids: { type: 'array', maxItems: 50, items: { type: 'integer' } } } }) },
        responses: { 200: ok('OK', { type: 'object', properties: { messages: { type: 'array', items: Message }, missing: { type: 'array', items: { type: 'integer' } } } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/notifications': { get: { tags: ['Messages'], summary: 'Latest messages you received (ids)', responses: { 200: ok('OK', { type: 'object', properties: { message_ids: { type: 'array', items: { type: 'integer' } }, unread_message_ids: { type: 'array', items: { type: 'integer' } } } }) } } },
  },
};
