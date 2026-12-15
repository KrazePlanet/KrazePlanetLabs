'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Author = { $ref: '#/components/schemas/Author' };
const Post = { $ref: '#/components/schemas/Post' };
const Comment = { $ref: '#/components/schemas/Comment' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Chirpy Community API', version: '1.9.0', description: 'Posts and comments for your Chirpy neighbourhood board.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Author: { type: 'object', properties: { id: { type: 'integer' }, username: { type: 'string' }, display_name: { type: 'string' }, avatar_color: { type: 'string' } } },
      Post: { type: 'object', properties: { id: { type: 'integer' }, body: { type: 'string' }, created_at: { type: 'string', format: 'date-time' }, comment_count: { type: 'integer' }, author: Author } },
      Comment: { type: 'object', properties: { id: { type: 'integer' }, post_id: { type: 'integer' }, body: { type: 'string' }, created_at: { type: 'string', format: 'date-time' }, author: Author } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Join your neighbourhood', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['display_name', 'username', 'email', 'password'], properties: { display_name: { type: 'string' }, username: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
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
      get: { tags: ['Account'], summary: 'Your profile', responses: { 200: ok('OK', { type: 'object' }) } },
      patch: {
        tags: ['Account'], summary: 'Update your profile',
        requestBody: { required: true, content: json({ type: 'object', properties: { display_name: { type: 'string' }, bio: { type: 'string' } } }) },
        responses: { 200: ok('Updated', { type: 'object' }) },
      },
    },
    '/api/v1/posts': {
      get: { tags: ['Posts'], summary: 'Neighbourhood feed', responses: { 200: ok('OK', { type: 'object', properties: { posts: { type: 'array', items: Post } } }) } },
      post: {
        tags: ['Posts'], summary: 'Write a post',
        requestBody: { required: true, content: json({ type: 'object', required: ['body'], properties: { body: { type: 'string', maxLength: 1000 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { post: Post } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/posts/{id}': { get: { tags: ['Posts'], summary: 'One post', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { post: Post } }), 404: ok('Not found', Err) } } },
    '/api/v1/posts/{id}/comments': {
      get: { tags: ['Comments'], summary: 'Comments on a post', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { comments: { type: 'array', items: Comment } } }), 404: ok('Not found', Err) } },
      post: {
        tags: ['Comments'], summary: 'Reply to a post', parameters: [id],
        requestBody: { required: true, content: json({ type: 'object', required: ['body'], properties: { body: { type: 'string', maxLength: 500 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { comment: Comment } }), 404: ok('Not found', Err) },
      },
    },
  },
};
