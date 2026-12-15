'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Member = { $ref: '#/components/schemas/Member' };
const Message = { $ref: '#/components/schemas/Message' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Huddle API', version: '3.2.0', description: 'Channels, messages and people for your Huddle workspace.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Member: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, username: { type: 'string' }, full_name: { type: 'string' }, job_title: { type: 'string' }, email: { type: 'string' },
          phone: { type: 'string', nullable: true, description: 'null when the member keeps their number private' }, status_text: { type: 'string' }, is_admin: { type: 'boolean' },
        },
      },
      MentionCandidate: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, username: { type: 'string' }, job_title: { type: 'string' } } },
      Message: { type: 'object', properties: { id: { type: 'integer' }, channel_id: { type: 'integer' }, body: { type: 'string' }, created_at: { type: 'string', format: 'date-time' }, author: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, username: { type: 'string' } } } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a workspace', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['full_name', 'email', 'password', 'workspace'], properties: { full_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 }, workspace: { type: 'string' } } }) },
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
    '/api/v1/me': {
      get: { tags: ['Profile'], summary: 'Your profile', responses: { 200: ok('OK', { type: 'object' }) } },
      patch: {
        tags: ['Profile'], summary: 'Update your profile and privacy',
        requestBody: { required: true, content: json({ type: 'object', properties: { full_name: { type: 'string' }, job_title: { type: 'string' }, phone: { type: 'string' }, phone_visibility: { type: 'string', enum: ['everyone', 'private'] }, status_text: { type: 'string' } } }) },
        responses: { 200: ok('Updated', { type: 'object' }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/members': { get: { tags: ['People'], summary: 'Workspace directory', responses: { 200: ok('OK', { type: 'object', properties: { members: { type: 'array', items: Member } } }) } } },
    '/api/v1/members/{id}': { get: { tags: ['People'], summary: 'One member', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { member: Member } }), 404: ok('Not found', Err) } } },
    '/api/v1/users/search': {
      get: {
        tags: ['People'], summary: 'Find people to @mention',
        parameters: [{ name: 'q', in: 'query', required: true, schema: { type: 'string', maxLength: 50 } }],
        responses: { 200: ok('Up to 8 matches', { type: 'object', properties: { users: { type: 'array', items: { $ref: '#/components/schemas/MentionCandidate' } } } }) },
      },
    },
    '/api/v1/channels': { get: { tags: ['Channels'], summary: 'Channels in your workspace', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/channels/{id}/messages': {
      get: { tags: ['Channels'], summary: 'Latest messages', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { messages: { type: 'array', items: Message } } }), 404: ok('Not found', Err) } },
      post: {
        tags: ['Channels'], summary: 'Send a message', parameters: [id],
        requestBody: { required: true, content: json({ type: 'object', required: ['body'], properties: { body: { type: 'string', maxLength: 2000 } } }) },
        responses: { 201: ok('Sent', { type: 'object', properties: { message: Message } }), 404: ok('Not found', Err) },
      },
    },
  },
};
