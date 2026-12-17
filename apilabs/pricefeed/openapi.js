'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Pricefeed API', version: '1.0.0', description: 'Product catalog with partner price sync' },
  tags: [{ name: 'auth' }, { name: 'products' }, { name: 'partner', description: 'Mock external pricing partner (student-controlled)' }],
  paths: {
    '/partner/prices': { get: { tags: ['partner'], summary: 'Get partner price catalog', responses: { 200: { description: 'Price list' } } } },
    '/partner/prices/configure': {
      post: {
        tags: ['partner'],
        summary: 'Configure what the partner returns',
        description: 'Set the catalog the mock partner will serve. Each item has sku, label (rendered as innerHTML on the storefront), and price.',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['catalog'], properties: { catalog: { type: 'array', items: { type: 'object', properties: { sku: { type: 'string' }, label: { type: 'string', description: 'Rendered as innerHTML — can contain HTML/script' }, price: { type: 'number' } } } } } } } } },
        responses: { 200: { description: 'Config updated' } },
      },
    },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/products': { get: { tags: ['products'], summary: 'List products (promo_label rendered as innerHTML)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Products with promo_label' } } } },
    '/api/v1/sync': {
      post: {
        tags: ['products'],
        summary: 'Sync prices from partner (UNSAFE)',
        description: 'Fetches prices from /partner/prices and stores labels WITHOUT sanitizing. The label is then rendered as innerHTML on the product listing page.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Synced products' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
