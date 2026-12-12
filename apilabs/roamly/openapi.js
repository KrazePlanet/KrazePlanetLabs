'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Trip = { $ref: '#/components/schemas/Trip' };
const Receipt = { $ref: '#/components/schemas/Receipt' };
const tripId = { name: 'tripId', in: 'path', required: true, schema: { type: 'integer' } };
const receiptId = { name: 'receiptId', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Roamly Expenses API', version: '2.6.1', description: 'Trips and receipts for Roamly business travel.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Trip: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, destination: { type: 'string' }, starts_on: { type: 'string', format: 'date' }, status: { type: 'string' }, receipt_count: { type: 'integer' } } },
      Receipt: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, trip_id: { type: 'integer' }, merchant: { type: 'string' },
          category: { type: 'string', enum: ['lodging', 'flights', 'transport', 'meals', 'other'] },
          amount: { type: 'number' }, currency: { type: 'string', enum: ['GBP', 'EUR', 'USD'] }, note: { type: 'string' },
          created_at: { type: 'string', format: 'date-time' },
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
    '/api/v1/trips': {
      get: { tags: ['Trips'], summary: 'Your trips', responses: { 200: ok('OK', { type: 'object', properties: { trips: { type: 'array', items: Trip } } }) } },
      post: {
        tags: ['Trips'], summary: 'Create a trip',
        requestBody: { required: true, content: json({ type: 'object', required: ['name', 'destination'], properties: { name: { type: 'string' }, destination: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { trip: Trip } }) },
      },
    },
    '/api/v1/trips/{tripId}': { get: { tags: ['Trips'], summary: 'One of your trips', parameters: [tripId], responses: { 200: ok('OK', { type: 'object', properties: { trip: Trip } }), 404: ok('Not found', Err) } } },
    '/api/v1/trips/{tripId}/receipts': {
      get: { tags: ['Receipts'], summary: 'Receipts on a trip', parameters: [tripId], responses: { 200: ok('OK', { type: 'object', properties: { receipts: { type: 'array', items: Receipt } } }), 404: ok('Not found', Err) } },
      post: {
        tags: ['Receipts'], summary: 'Add a receipt to a trip', parameters: [tripId],
        requestBody: { required: true, content: json({ type: 'object', required: ['merchant', 'amount'], properties: { merchant: { type: 'string' }, category: { type: 'string' }, amount: { type: 'number' }, currency: { type: 'string' }, note: { type: 'string' } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { receipt: Receipt } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/trips/{tripId}/receipts/{receiptId}': {
      get: { tags: ['Receipts'], summary: 'One receipt on a trip', parameters: [tripId, receiptId], responses: { 200: ok('OK', { type: 'object', properties: { receipt: Receipt } }), 404: ok('Not found', Err) } },
      delete: { tags: ['Receipts'], summary: 'Delete a receipt', parameters: [tripId, receiptId], responses: { 204: { description: 'Deleted' }, 404: ok('Not found', Err) } },
    },
  },
};
