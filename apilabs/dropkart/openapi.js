'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Address = { $ref: '#/components/schemas/Address' };
const IdBody = json({ type: 'object', required: ['address_id'], properties: { address_id: { type: 'integer' } } });

const fieldProps = {
  label: { type: 'string', example: 'Home' }, recipient: { type: 'string' }, phone: { type: 'string' },
  line1: { type: 'string' }, line2: { type: 'string' }, landmark: { type: 'string' },
  city: { type: 'string', example: 'Mumbai' }, state: { type: 'string', example: 'Maharashtra' }, pincode: { type: 'string', example: '400059' },
};

module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Dropkart Customer API',
    version: '1.14.0',
    description: 'Customer-facing API used by the Dropkart web and mobile apps: account, saved delivery addresses and orders.',
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object', properties: { id: { type: 'integer' }, full_name: { type: 'string' }, email: { type: 'string' }, phone: { type: 'string' } } } } },
      Address: { type: 'object', properties: { address_id: { type: 'integer' }, ...fieldProps, is_default: { type: 'boolean' }, updated_at: { type: 'string', format: 'date-time' } } },
      AddressInput: { type: 'object', required: ['recipient', 'line1', 'city', 'state', 'pincode'], properties: fieldProps },
      AddressUpdate: { type: 'object', required: ['address_id'], properties: { address_id: { type: 'integer', description: 'One of your saved addresses' }, ...fieldProps } },
      Order: {
        type: 'object',
        properties: {
          reference: { type: 'string' }, items: { type: 'string' }, total: { type: 'integer', description: 'INR' },
          status: { type: 'string', enum: ['packed', 'out_for_delivery', 'delivered'] }, placed_at: { type: 'string', format: 'date-time' },
          deliver_to: { type: 'object' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['full_name', 'email', 'phone', 'password'], properties: { full_name: { type: 'string' }, email: { type: 'string' }, phone: { type: 'string', example: '+91 98XXX XXXXX' }, password: { type: 'string', minLength: 8 } } }) },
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
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object', properties: { user: { type: 'object' } } }) } } },
    '/api/v1/addresses': {
      get: { tags: ['Addresses'], summary: 'Your saved addresses', responses: { 200: ok('OK', { type: 'object', properties: { addresses: { type: 'array', items: Address } } }) } },
      post: {
        tags: ['Addresses'], summary: 'Save a new address',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/AddressInput' }) },
        responses: { 201: ok('Saved', { type: 'object', properties: { address: Address } }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/addresses/update': {
      put: {
        tags: ['Addresses'], summary: 'Edit one of your saved addresses',
        description: 'Send the address_id plus only the fields you want to change. Orders that are still on the way follow the updated address.',
        requestBody: { required: true, content: json({ $ref: '#/components/schemas/AddressUpdate' }) },
        responses: {
          200: ok('Updated', { type: 'object', properties: { address: Address, orders_rerouted: { type: 'integer' } } }),
          404: ok('Address not found', Err), 422: ok('Validation error', Err),
        },
      },
    },
    '/api/v1/addresses/default': { post: { tags: ['Addresses'], summary: 'Make an address your default', requestBody: { required: true, content: IdBody }, responses: { 200: ok('OK', { type: 'object' }), 404: ok('Not found', Err) } } },
    '/api/v1/addresses/delete': { post: { tags: ['Addresses'], summary: 'Delete a saved address', requestBody: { required: true, content: IdBody }, responses: { 200: ok('OK', { type: 'object' }), 404: ok('Not found', Err), 409: ok('Order on the way', Err) } } },
    '/api/v1/orders': { get: { tags: ['Orders'], summary: 'Your orders', responses: { 200: ok('OK', { type: 'object', properties: { orders: { type: 'array', items: { $ref: '#/components/schemas/Order' } } } }) } } },
  },
};
