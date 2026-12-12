'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Invoice = { $ref: '#/components/schemas/Invoice' };
const idParam = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Tallybook Invoicing API', version: '3.4.0', description: 'Create, track and export invoices for your business.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Invoice: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, number: { type: 'string', example: 'INV-00314' },
          client: { type: 'object', properties: { name: { type: 'string' }, email: { type: 'string' } } },
          items: { type: 'array', items: { type: 'object', properties: { description: { type: 'string' }, quantity: { type: 'number' }, unit_price: { type: 'number' }, amount: { type: 'number' } } } },
          total: { type: 'number' }, status: { type: 'string', enum: ['draft', 'sent', 'paid', 'overdue'] },
          private_note: { type: 'string' }, issued_at: { type: 'string', format: 'date-time' }, due_at: { type: 'string', format: 'date-time' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create an account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['business_name', 'email', 'password'], properties: { business_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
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
    '/api/v1/invoices': { get: { tags: ['Invoices'], summary: 'Your invoices', responses: { 200: ok('OK', { type: 'object', properties: { invoices: { type: 'array', items: Invoice } } }) } } },
    '/api/v1/invoices/{id}': { get: { tags: ['Invoices'], summary: 'One of your invoices', parameters: [idParam], responses: { 200: ok('OK', { type: 'object', properties: { invoice: Invoice } }), 404: ok('Not found', Err) } } },
    '/api/v1/invoices/{id}/status': {
      patch: {
        tags: ['Invoices'], summary: 'Change an invoice status', parameters: [idParam],
        requestBody: { required: true, content: json({ type: 'object', required: ['status'], properties: { status: { type: 'string', enum: ['draft', 'sent', 'paid', 'overdue'] } } }) },
        responses: { 200: ok('Updated', { type: 'object', properties: { invoice: Invoice } }), 404: ok('Not found', Err) },
      },
    },
    '/api/v1/invoices/export': {
      post: {
        tags: ['Invoices'], summary: 'Export selected invoices (JSON or CSV)',
        requestBody: { required: true, content: json({ type: 'object', required: ['invoice_ids'], properties: { invoice_ids: { type: 'array', maxItems: 100, items: { type: 'integer' } }, format: { type: 'string', enum: ['json', 'csv'], default: 'json' } } }) },
        responses: {
          200: { description: 'The export', content: { 'application/json': { schema: { type: 'object', properties: { count: { type: 'integer' }, invoices: { type: 'array', items: Invoice } } } }, 'text/csv': { schema: { type: 'string' } } } },
          403: ok('Not your invoices', Err), 422: ok('Validation error', Err),
        },
      },
    },
  },
};
