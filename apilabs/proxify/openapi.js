'use strict';
const j = (s) => ({ 'application/json': { schema: s } });
const ok = (d, s) => ({ description: d, content: j(s) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Proxify API', version: '2.1.0', description: 'URL shortener & analytics. Login is rate-limited to 5 attempts per IP per 60 s. The rate-limit key is taken from the `X-Forwarded-For` header without validation — a spoofed header value resets the counter.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Link: { type: 'object', properties: { id: { type: 'integer' }, slug: { type: 'string' }, original_url: { type: 'string' }, label: { type: 'string' }, click_count: { type: 'integer' }, owner_name: { type: 'string' }, owner_email: { type: 'string' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], security: [],
        summary: 'Sign in (rate-limited 5/min per IP from X-Forwarded-For)',
        description: 'Returns 429 after 5 attempts from the same IP. The IP is determined by the first value of `X-Forwarded-For`, which is accepted without validation.',
        requestBody: { required: true, content: j({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } }, required: ['email','password'] }) },
        responses: {
          200: ok('OK', { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } }),
          401: ok('Wrong credentials', Err),
          429: ok('Rate limited', { allOf: [Err, { type: 'object', properties: { 'X-RateLimit-Limit': { type: 'integer' }, 'X-RateLimit-Remaining': { type: 'integer' }, 'X-RateLimit-Reset': { type: 'integer' } } }] }),
        },
      },
    },
    '/api/v1/auth/signup': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object' }) } } },
    '/api/v1/me': { get: { tags: ['Account'], responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/links': {
      get: { tags: ['Links'], security: [], summary: 'All links (public — exposes owner emails)', responses: { 200: ok('OK', { type: 'object', properties: { links: { type: 'array', items: { $ref: '#/components/schemas/Link' } } } }) } },
      post: { tags: ['Links'], summary: 'Create a short link', requestBody: { required: true, content: j({ type: 'object', required: ['original_url'], properties: { original_url: { type: 'string' }, label: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object' }) } },
    },
    '/api/v1/links/{id}/analytics': {
      get: { tags: ['Links'], summary: 'Click analytics (rate-limited 10/min via X-Forwarded-For)', parameters: [id], responses: { 200: ok('OK', { type: 'object' }), 429: ok('Rate limited', Err) } },
    },
    '/api/v1/links/{id}': { delete: { tags: ['Links'], parameters: [id], responses: { 200: ok('Deleted', { type: 'object' }) } } },
    '/r/{slug}': { get: { tags: ['Redirect'], security: [], parameters: [{ name: 'slug', in: 'path', required: true, schema: { type: 'string' } }], responses: { 302: { description: 'Redirect to original URL' }, 429: ok('Rate limited', Err) } } },
  },
};
