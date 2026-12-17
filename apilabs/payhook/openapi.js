'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Payhook API', version: '1.0.0', description: 'Payment processing with webhook receiver' },
  tags: [{ name: 'auth' }, { name: 'payments' }, { name: 'webhooks', description: 'Unauthenticated webhook receiver — no signature verification' }],
  paths: {
    '/webhooks/payment': {
      post: {
        tags: ['webhooks'],
        summary: 'Receive payment event (no HMAC verification)',
        description: '**UNSAFE.** No signature or secret verification. `customer_name` is stored as-is and rendered as `innerHTML` in the payments dashboard. Send XSS in `customer_name` to get it executed for every admin who loads the page.',
        requestBody: {
          required: true,
          content: {
            'application/json': {
              schema: {
                type: 'object',
                required: ['payment_id', 'amount'],
                properties: {
                  payment_id: { type: 'string', example: 'pay_xss001' },
                  amount: { type: 'number', example: 9.99 },
                  currency: { type: 'string', example: 'USD' },
                  customer_name: { type: 'string', example: '<img src=x onerror=alert(1)>' },
                  customer_email: { type: 'string' },
                  status: { type: 'string', enum: ['completed', 'pending', 'failed'] },
                },
              },
            },
          },
        },
        responses: { 201: { description: 'Stored' } },
      },
    },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/payments': { get: { tags: ['payments'], summary: 'List payments (customer_name rendered as innerHTML)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Payments' } } } },
    '/api/v1/payments/stats': { get: { tags: ['payments'], summary: 'Revenue stats', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Stats' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
