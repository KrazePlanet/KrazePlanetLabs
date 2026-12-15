'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Vendora API', version: '1.0.0', description: 'Supplier invoice portal. Approving invoices is restricted to the `finance` role.' },
  servers: [{ url: '/api/v1' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
  },
  paths: {
    '/auth/signup': { post: { tags: ['Auth'], summary: 'Register as vendor', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name', 'email', 'password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' }, company: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/auth/login': { post: { tags: ['Auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email', 'password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/auth/logout': { post: { tags: ['Auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/invoices': { get: { tags: ['Invoices'], summary: 'List invoices (own for vendors, all for finance)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Invoices' } } }, post: { tags: ['Invoices'], summary: 'Submit invoice', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['amount'], properties: { amount: { type: 'number' }, description: { type: 'string' } } } } } }, responses: { 201: { description: 'Invoice submitted' } } } },
    '/invoices/{id}': { get: { tags: ['Invoices'], summary: 'Get invoice', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Invoice' }, 403: { description: 'Not your invoice' } } } },
    '/invoices/{id}/approve': { post: { tags: ['Invoices'], summary: 'Approve invoice (finance only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], requestBody: { content: { 'application/json': { schema: { type: 'object', properties: { note: { type: 'string' } } } } } }, responses: { 200: { description: 'Approved' }, 403: { description: 'Forbidden — finance only' } } } },
    '/invoices/{id}/reject': { post: { tags: ['Invoices'], summary: 'Reject invoice (finance only)', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Rejected' }, 403: { description: 'Forbidden — finance only' } } } },
    '/admin/approval-log': { get: { tags: ['Admin'], summary: 'Approval audit log (finance only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Log entries' }, 403: { description: 'Forbidden' } } } },
  },
};
