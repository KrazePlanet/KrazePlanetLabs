'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const User = { $ref: '#/components/schemas/User' };
const Order = { $ref: '#/components/schemas/Order' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Feastly Ordering API',
    version: '2.3.1',
    description: 'Menu, ordering and order history for the Feastly apps. Orders are paid from the customer wallet; promo codes are validated server-side.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      User: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' }, wallet: { type: 'number' } } },
      MenuItem: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, price: { type: 'number' }, kitchen: { type: 'string' }, emoji: { type: 'string' } } },
      Order: {
        type: 'object',
        properties: {
          reference: { type: 'string', example: 'FS-1A2B3C' },
          subtotal: { type: 'number' },
          discount_percent: { type: 'integer', readOnly: true, description: 'Set by the promo engine' },
          total: { type: 'number' },
          promo_code: { type: 'string' },
          items: { type: 'array', items: { type: 'object', properties: { name: { type: 'string' }, quantity: { type: 'integer' }, price: { type: 'number' } } } },
        },
      },
      NewOrder: {
        type: 'object', required: ['items'],
        properties: {
          items: { type: 'array', items: { type: 'object', required: ['item_id'], properties: { item_id: { type: 'integer' }, quantity: { type: 'integer', minimum: 1, maximum: 20 } } } },
          promo_code: { type: 'string', example: 'WELCOME5' },
          address: { type: 'string' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account ($25 wallet credit)', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, user: User } }) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Logged in', { type: 'object', properties: { token: { type: 'string' }, user: User } }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account and wallet', responses: { 200: ok('OK', { type: 'object', properties: { user: User } }) } } },
    '/api/v1/menu': { get: { tags: ['Menu'], summary: 'Today\'s menu', security: [], responses: { 200: ok('OK', { type: 'object', properties: { menu: { type: 'array', items: { $ref: '#/components/schemas/MenuItem' } } } }) } } },
    '/api/v1/orders': {
      get: { tags: ['Orders'], summary: 'Your orders', responses: { 200: ok('OK', { type: 'object', properties: { orders: { type: 'array', items: Order } } }) } },
      post: {
        tags: ['Orders'], summary: 'Place an order',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/NewOrder' }) },
        responses: { 201: ok('Placed', { type: 'object', properties: { ok: { type: 'boolean' }, order: Order, wallet: { type: 'number' } } }), 402: ok('Not enough wallet balance', Err), 422: ok('Validation error', Err) },
      },
    },
  },
};
