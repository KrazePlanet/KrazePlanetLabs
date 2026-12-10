'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const User = { $ref: '#/components/schemas/User' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Cartly Storefront API',
    version: '4.0.7',
    description: 'Catalog, checkout and order history for the Cartly store. Checkout is paid with store credit.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      User: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, email: { type: 'string' }, store_credit: { type: 'number' } } },
      Product: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, price: { type: 'number' }, tag: { type: 'string' }, blurb: { type: 'string' } } },
      CartLine: { type: 'object', required: ['product_id'], properties: { product_id: { type: 'integer' }, quantity: { type: 'integer', minimum: 1, maximum: 10 } } },
      OrderItem: { type: 'object', properties: { name: { type: 'string' }, quantity: { type: 'integer' }, price: { type: 'number', description: 'Unit price charged' } } },
      Order: { type: 'object', properties: { reference: { type: 'string' }, total: { type: 'number' }, items: { type: 'array', items: { $ref: '#/components/schemas/OrderItem' } } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account ($50 store credit)', security: [],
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
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account and store credit', responses: { 200: ok('OK', { type: 'object', properties: { user: User } }) } } },
    '/api/v1/products': { get: { tags: ['Catalog'], summary: 'Product catalog', security: [], responses: { 200: ok('OK', { type: 'object', properties: { products: { type: 'array', items: { $ref: '#/components/schemas/Product' } } } }) } } },
    '/api/v1/checkout': {
      post: {
        tags: ['Orders'], summary: 'Place an order with store credit',
        requestBody: { required: true, content: json({ type: 'object', required: ['items'], properties: { items: { type: 'array', items: { $ref: '#/components/schemas/CartLine' } } } }) },
        responses: {
          201: ok('Order placed', { type: 'object', properties: { ok: { type: 'boolean' }, order: { $ref: '#/components/schemas/Order' }, store_credit: { type: 'number' } } }),
          402: ok('Not enough store credit', Err), 422: ok('Validation error', Err),
        },
      },
    },
    '/api/v1/orders': { get: { tags: ['Orders'], summary: 'Your orders', responses: { 200: ok('OK', { type: 'object', properties: { orders: { type: 'array', items: { $ref: '#/components/schemas/Order' } } } }) } } },
  },
};
