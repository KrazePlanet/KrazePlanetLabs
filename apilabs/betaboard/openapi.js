'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Betaboard API', version: '1.0.0', description: 'Invoice and billing API' },
  tags: [{ name: 'auth' }, { name: 'invoices-v1', description: 'Stable — BOLA enforced, PCI fields omitted' }, { name: 'invoices-beta', description: 'Beta — no BOLA, all fields returned' }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/invoices': { get: { tags: ['invoices-v1'], summary: 'List own invoices', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Invoices (public fields only)' } } }, post: { tags: ['invoices-v1'], summary: 'Create invoice', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['client_name','amount'], properties: { client_name: { type: 'string' }, amount: { type: 'number' }, due_date: { type: 'string', format: 'date' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/invoices/{id}': { get: { tags: ['invoices-v1'], summary: 'Get own invoice', security: [{ bearerAuth: [] }], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: { description: 'Invoice (no PCI fields)' } } } },
    '/api/beta/invoices': {
      get: {
        tags: ['invoices-beta'],
        summary: 'List ALL invoices (beta)',
        description: '**Beta endpoint.** No ownership filter — returns every invoice. Includes card_last4, payment_processor_ref, cost_note.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'All invoices with PCI fields' } },
      },
    },
    '/api/beta/invoices/{id}': {
      get: {
        tags: ['invoices-beta'],
        summary: 'Get any invoice (beta)',
        description: '**Beta endpoint.** No BOLA check — any authenticated user can fetch any invoice ID. Returns all fields.',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Invoice with PCI fields' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
