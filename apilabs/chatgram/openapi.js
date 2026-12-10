'use strict';
// Public API reference served at /api/docs (Swagger UI) and /api/openapi.json.
// It documents what the mobile and web clients use. Admin routes are internal
// and deliberately not listed.

const err = { $ref: '#/components/schemas/Error' };
const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const unauthorized = { description: 'Missing or invalid token', content: json(err) };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'ChatGram API',
    version: '2.4.1',
    description: 'REST API behind the ChatGram web and mobile apps. Authenticate with `POST /api/login` and send the returned token as `Authorization: Bearer <token>`.',
  },
  servers: [{ url: '/' }],
  tags: [{ name: 'Auth' }, { name: 'Profile' }, { name: 'Posts' }, { name: 'People' }, { name: 'Media' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { message: { type: 'string' } } },
      User: {
        type: 'object',
        properties: {
          id: { type: 'integer', example: 7 },
          username: { type: 'string', example: 'jordan.reed' },
          full_name: { type: 'string', example: 'Jordan Reed' },
          bio: { type: 'string' },
          website: { type: 'string' },
          location: { type: 'string' },
          profile_picture: { type: 'string', example: 'assets/faces/f06.jpg' },
          followers: { type: 'integer' },
          following: { type: 'integer' },
          is_verified: { type: 'boolean' },
          role: { type: 'string', example: 'user' },
          email: { type: 'string', description: 'Only present on your own record' },
        },
      },
      ProfileUpdate: {
        type: 'object',
        properties: {
          full_name: { type: 'string', maxLength: 100 },
          bio: { type: 'string', maxLength: 255 },
          website: { type: 'string', maxLength: 120 },
          location: { type: 'string', maxLength: 100 },
          profile_picture: { type: 'string', description: 'A preset face or a URL returned by /api/upload' },
        },
      },
      Post: {
        type: 'object',
        properties: {
          id: { type: 'integer' },
          user_id: { type: 'integer' },
          image_url: { type: 'string' },
          caption: { type: 'string' },
          username: { type: 'string' },
          location: { type: 'string' },
          likes: { type: 'integer' },
          liked: { type: 'boolean' },
          created_at: { type: 'string', format: 'date-time' },
        },
      },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { $ref: '#/components/schemas/User' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/register': {
      post: {
        tags: ['Auth'], summary: 'Create an account', security: [],
        requestBody: {
          required: true,
          content: json({
            type: 'object', required: ['username', 'email', 'password'],
            properties: { full_name: { type: 'string' }, username: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 6 } },
          }),
        },
        responses: { 201: ok('Account created', { $ref: '#/components/schemas/Session' }), 400: ok('Validation error', err), 409: ok('Taken', err) },
      },
    },
    '/api/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in with email (or username) and password', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Signed in', { $ref: '#/components/schemas/Session' }), 401: ok('Invalid credentials', err) },
      },
    },
    '/api/me': {
      get: { tags: ['Profile'], summary: 'Your own account', responses: { 200: ok('OK', { type: 'object', properties: { user: { $ref: '#/components/schemas/User' } } }), 401: unauthorized } },
    },
    '/api/profile': {
      put: {
        tags: ['Profile'], summary: 'Update your public profile',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/ProfileUpdate' }) },
        responses: { 200: ok('Saved', { type: 'object', properties: { message: { type: 'string' } } }), 401: unauthorized },
      },
    },
    '/api/profile/{username}': {
      get: {
        tags: ['Profile'], summary: 'A member profile and their posts',
        parameters: [{ name: 'username', in: 'path', required: true, schema: { type: 'string' } }],
        responses: { 200: ok('OK', { type: 'object', properties: { user: { $ref: '#/components/schemas/User' }, posts: { type: 'array', items: { $ref: '#/components/schemas/Post' } } } }), 404: ok('Not found', err) },
      },
    },
    '/api/posts': {
      get: {
        tags: ['Posts'], summary: 'Home timeline (you + people you follow), or `scope=explore` for everything',
        parameters: [{ name: 'scope', in: 'query', schema: { type: 'string', enum: ['explore'] } }],
        responses: { 200: ok('OK', { type: 'object', properties: { posts: { type: 'array', items: { $ref: '#/components/schemas/Post' } } } }), 401: unauthorized },
      },
      post: {
        tags: ['Posts'], summary: 'Publish a post',
        requestBody: { required: true, content: json({ type: 'object', properties: { caption: { type: 'string' }, image_url: { type: 'string' }, location: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object' }), 400: ok('Validation error', err) },
      },
    },
    '/api/posts/{id}/like': {
      post: {
        tags: ['Posts'], summary: 'Like / unlike a post',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: ok('OK', { type: 'object', properties: { liked: { type: 'boolean' }, likes: { type: 'integer' } } }) },
      },
    },
    '/api/posts/{id}': {
      delete: {
        tags: ['Posts'], summary: 'Delete one of your posts',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: ok('Deleted', { type: 'object' }), 403: ok('Not yours', err), 404: ok('Not found', err) },
      },
    },
    '/api/users': {
      get: {
        tags: ['People'], summary: 'Discover / search creators',
        parameters: [{ name: 'q', in: 'query', schema: { type: 'string' } }],
        responses: { 200: ok('OK', { type: 'object', properties: { users: { type: 'array', items: { $ref: '#/components/schemas/User' } } } }) },
      },
    },
    '/api/users/{id}/follow': {
      post: { tags: ['People'], summary: 'Follow a member', parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: ok('OK', { type: 'object' }) } },
      delete: { tags: ['People'], summary: 'Unfollow a member', parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: ok('OK', { type: 'object' }) } },
    },
    '/api/upload': {
      post: {
        tags: ['Media'], summary: 'Upload an image (PNG, JPG, GIF, WEBP, max 6 MB)',
        requestBody: { required: true, content: { 'multipart/form-data': { schema: { type: 'object', properties: { image: { type: 'string', format: 'binary' } } } } } },
        responses: { 201: ok('Stored', { type: 'object', properties: { url: { type: 'string' } } }), 400: ok('Rejected', err) },
      },
    },
  },
};
