'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Importleak API', version: '1.0.0', description: 'Order import from marketplace partner' },
  tags: [{ name: 'auth' }, { name: 'orders' }, { name: 'partner', description: 'Mock marketplace partner (student-controlled)' }],
  paths: {
    '/partner/orders': { get: { tags: ['partner'], summary: 'Get partner order list', responses: { 200: { description: 'Orders' } } } },
    '/partner/orders/configure': {
      post: {
        tags: ['partner'],
        summary: 'Configure partner orders',
        description: '`order_ref` is stored safely but later used as a filename in `GET /api/v1/receipts/:importId`. Set `order_ref` to a path like `../../etc/passwd` to traverse outside the receipts directory.',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['orders'], properties: { orders: { type: 'array', items: { type: 'object', properties: { order_ref: { type: 'string' }, product: { type: 'string' }, quantity: { type: 'integer' }, total: { type: 'number' } } } } } } } } },
        responses: { 200: { description: 'Updated' } },
      },
    },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/orders': { get: { tags: ['orders'], summary: 'List imported orders', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Orders' } } } },
    '/api/v1/orders/import': { post: { tags: ['orders'], summary: 'Import orders from partner', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Imported count' } } } },
    '/api/v1/receipts/{importId}': {
      get: {
        tags: ['orders'],
        summary: 'Read receipt file (VULNERABLE — path traversal)',
        description: 'Uses `order_ref` from the imported order as a filename with no sanitization: `path.join(RECEIPTS_DIR, order.order_ref)`. Set `order_ref = "../../etc/passwd"` via partner config to read arbitrary files.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'importId', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Receipt text — may be any file on disk' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
