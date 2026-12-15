'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'Stockrun API', version: '1.0.0', description: 'Flash sale platform API — buy limited-stock items.' },
  tags: [
    { name: 'Auth', description: 'Sign up, log in, log out' },
    { name: 'Products', description: 'Browse and purchase products' },
    { name: 'Orders', description: 'View your order history' },
  ],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Register a new account',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string', format: 'email' }, password: { type: 'string', minLength: 8 } } } } } },
        responses: { 201: { description: 'Account created' }, 400: { description: 'Validation error' } },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string', format: 'email' }, password: { type: 'string' } } } } } },
        responses: { 200: { description: 'JWT token' }, 401: { description: 'Wrong credentials' } },
      },
    },
    '/api/v1/auth/logout': {
      post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'Logged out' } } },
    },
    '/api/v1/me': {
      get: {
        tags: ['Auth'], summary: 'Get current user profile',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'User profile with credits' }, 401: { description: 'Unauthorized' } },
      },
    },
    '/api/v1/products': {
      get: {
        tags: ['Products'], summary: 'List all in-stock products',
        responses: { 200: { description: 'Array of products' } },
      },
    },
    '/api/v1/products/{id}/buy': {
      post: {
        tags: ['Products'], summary: 'Purchase a product',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 201: { description: 'Order created' }, 402: { description: 'Insufficient credits' }, 409: { description: 'Out of stock or limit reached' } },
      },
    },
    '/api/v1/orders': {
      get: {
        tags: ['Orders'], summary: 'List your orders',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of orders' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
