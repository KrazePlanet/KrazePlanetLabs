'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'Webhookr API', version: '1.0.0', description: 'E-commerce webhook delivery platform. Register a webhook URL to receive order events.' },
  tags: [
    { name: 'Auth', description: 'Sign up, log in, log out' },
    { name: 'Store', description: 'Manage your store and webhook URL' },
    { name: 'Orders', description: 'Place orders and trigger webhook deliveries' },
    { name: 'Deliveries', description: 'Webhook delivery history' },
  ],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], summary: 'Log in', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/store': { get: { tags: ['Store'], summary: 'Get your store', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Store with webhook_url and secret_key' } } } },
    '/api/v1/store/webhook': { put: { tags: ['Store'], summary: 'Set or update webhook URL', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['webhook_url'], properties: { webhook_url: { type: 'string', format: 'uri', description: 'URL to call on order events (no validation applied)' } } } } } }, responses: { 200: { description: 'Updated store' } } } },
    '/api/v1/orders': {
      get: { tags: ['Orders'], summary: 'List your orders', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of orders' } } },
      post: { tags: ['Orders'], summary: 'Place a test order — triggers webhook delivery', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['product','amount'], properties: { product: { type: 'string' }, amount: { type: 'number' }, customer_email: { type: 'string' } } } } } }, responses: { 201: { description: 'Order created and webhook fired' } } },
    },
    '/api/v1/deliveries': { get: { tags: ['Deliveries'], summary: 'Webhook delivery log', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of deliveries with status and error_code' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
