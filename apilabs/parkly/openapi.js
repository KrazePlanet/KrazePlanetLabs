'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Account = { $ref: '#/components/schemas/Account' };

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Parkly API',
    version: '3.2.0',
    description: 'API used by the Parkly iOS, Android and web apps. Log in to get a bearer token.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Account: {
        type: 'object',
        properties: {
          id: { type: 'integer' },
          display_name: { type: 'string', example: 'Alex Moore' },
          email: { type: 'string' },
          vehicle_plate: { type: 'string', example: 'KZ-4410' },
          phone: { type: 'string' },
          wallet_balance: { type: 'number', format: 'float', example: 5.0, readOnly: true },
        },
      },
      AccountUpdate: {
        type: 'object',
        properties: { display_name: { type: 'string' }, vehicle_plate: { type: 'string' }, phone: { type: 'string' } },
      },
      Zone: { type: 'object', properties: { id: { type: 'integer' }, name: { type: 'string' }, code: { type: 'string' }, rate: { type: 'number' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account ($5 promo credit)', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['display_name', 'email', 'password'], properties: { display_name: { type: 'string' }, vehicle_plate: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, account: Account } }), 409: ok('Email taken', Err), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Logged in', { type: 'object', properties: { token: { type: 'string' }, account: Account } }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/account': {
      get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object', properties: { account: Account } }), 401: ok('Not signed in', Err) } },
      put: {
        tags: ['Account'], summary: 'Update your account details',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/AccountUpdate' }) },
        responses: { 200: ok('Updated', { type: 'object', properties: { account: Account } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/wallet': {
      get: { tags: ['Wallet'], summary: 'Balance and recent wallet activity', responses: { 200: ok('OK', { type: 'object', properties: { wallet_balance: { type: 'number' }, ledger: { type: 'array', items: { type: 'object' } } } }) } },
    },
    '/api/v1/zones': {
      get: { tags: ['Parking'], summary: 'Parking zones and hourly rates', responses: { 200: ok('OK', { type: 'object', properties: { zones: { type: 'array', items: { $ref: '#/components/schemas/Zone' } } } }) } },
    },
    '/api/v1/sessions': {
      get: { tags: ['Parking'], summary: 'Your recent parking sessions', responses: { 200: ok('OK', { type: 'object' }) } },
      post: {
        tags: ['Parking'], summary: 'Start a parking session (charged to your wallet)',
        requestBody: { required: true, content: json({ type: 'object', required: ['zone_id', 'hours'], properties: { zone_id: { type: 'integer' }, hours: { type: 'integer', minimum: 1, maximum: 72 } } }) },
        responses: { 201: ok('Parked', { type: 'object', properties: { ticket: { type: 'string' }, charged: { type: 'number' }, wallet_balance: { type: 'number' } } }), 402: ok('Insufficient balance', Err) },
      },
    },
  },
};
