'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'LinkPeek API', version: '1.0.0', description: 'URL preview and bookmark service. Fetches any URL and returns metadata and body content.' },
  tags: [
    { name: 'Auth' },
    { name: 'Previews', description: 'Fetch URL metadata and body' },
    { name: 'Bookmarks', description: 'Saved previews' },
  ],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], summary: 'Log in', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/preview': {
      post: {
        tags: ['Previews'],
        summary: 'Fetch a URL and return its metadata and body',
        description: 'Server-side fetch of the given URL. Returns title, description, og:image, HTTP status, and the first 3000 characters of the response body.',
        security: [{ bearerAuth: [] }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['url'], properties: { url: { type: 'string', format: 'uri', description: 'Any URL — no allowlist or blocklist applied' } } } } } },
        responses: { 201: { description: 'Bookmark created with body_preview' }, 502: { description: 'Fetch failed' } },
      },
    },
    '/api/v1/bookmarks': { get: { tags: ['Bookmarks'], summary: 'List your bookmarks', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of bookmarks' } } } },
    '/api/v1/bookmarks/{id}': { delete: { tags: ['Bookmarks'], summary: 'Delete a bookmark', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Deleted' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
