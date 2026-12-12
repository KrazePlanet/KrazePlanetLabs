'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.
// Documents v3 only - like most real docs, it says nothing about older versions.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Order = { $ref: '#/components/schemas/Order' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Pillora Patient API',
    version: '3.2.0',
    description: 'API v3 for the Pillora web and mobile apps: account, orders and delivery tracking.',
  },
  servers: [{ url: '/api/v3' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, email: { type: 'string' } } } } },
      Order: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, reference: { type: 'string', example: 'PL-3F9A21' },
          status: { type: 'string', enum: ['processing', 'dispatched', 'delivered'] }, placed_at: { type: 'string', format: 'date-time' },
          items: { type: 'array', items: { type: 'object', properties: { name: { type: 'string' }, quantity: { type: 'integer' }, price: { type: 'number' } } } },
          total: { type: 'number', description: 'GBP' },
          delivery: { type: 'object', properties: { name: { type: 'string' }, line1: { type: 'string' }, city: { type: 'string' }, postcode: { type: 'string' } } },
          payment: { type: 'object', properties: { brand: { type: 'string' }, last4: { type: 'string' } } },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['full_name', 'email', 'password'], properties: { full_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { $ref: '#/components/schemas/Session' }) },
      },
    },
    '/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Signed in', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/me': { get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/orders': { get: { tags: ['Orders'], summary: 'Your orders', responses: { 200: ok('OK', { type: 'object', properties: { orders: { type: 'array', items: Order } } }) } } },
    '/orders/{id}': {
      get: {
        tags: ['Orders'], summary: 'One of your orders',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: ok('OK', { type: 'object', properties: { order: Order } }), 404: ok('Not found', Err) },
      },
    },
  },
};
