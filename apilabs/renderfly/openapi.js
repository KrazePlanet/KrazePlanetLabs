'use strict';
const j = (s) => ({ 'application/json': { schema: s } });
const ok = (d, s) => ({ description: d, content: j(s) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Renderfly API', version: '1.5.0', description: 'Invoice PDF renderer. `POST /invoices/{id}/render` deducts £0.08 from the shared credit pool on every call. No rate limit is applied — repeated calls drain the pool.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Invoice: { type: 'object', properties: { id: { type: 'integer' }, invoice_number: { type: 'string' }, client_name: { type: 'string' }, amount: { type: 'number' }, description: { type: 'string' }, status: { type: 'string' }, created_at: { type: 'string', format: 'date-time' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object' }) } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 200: ok('OK', { type: 'object' }), 401: ok('Unauthorized', Err) } } },
    '/api/v1/me': { get: { tags: ['Account'], responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/credits': { get: { tags: ['Credits'], summary: 'View current credit balance and render stats', responses: { 200: ok('OK', { type: 'object', properties: { credit_balance: { type: 'number' }, total_renders: { type: 'integer' }, total_spend: { type: 'number' }, cost_per_render: { type: 'number', example: 0.08 } } }) } } },
    '/api/v1/invoices': {
      get: { tags: ['Invoices'], summary: 'List your invoices', responses: { 200: ok('OK', { type: 'object', properties: { invoices: { type: 'array', items: { $ref: '#/components/schemas/Invoice' } } } }) } },
      post: { tags: ['Invoices'], requestBody: { required: true, content: j({ type: 'object', required: ['client_name','amount'], properties: { client_name: { type: 'string' }, amount: { type: 'number' }, description: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object' }) } },
    },
    '/api/v1/invoices/{id}': { get: { tags: ['Invoices'], parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { invoice: { $ref: '#/components/schemas/Invoice' } } }) } } },
    '/api/v1/invoices/{id}/render': {
      post: {
        tags: ['Invoices'], summary: 'Render invoice to PDF — NO rate limit (£0.08 per call)',
        description: 'Generates a PDF for the invoice and deducts £0.08 from the shared credit pool. No rate limit or per-user rendering cap is applied.',
        parameters: [id],
        responses: {
          200: ok('OK', { type: 'object', properties: { ok: { type: 'boolean' }, pdf_url: { type: 'string' }, cost: { type: 'number', example: 0.08 }, credits_remaining: { type: 'number' } } }),
          402: ok('Insufficient credits', Err),
        },
      },
    },
    '/api/v1/invoices/{id}/pdf': { get: { tags: ['Invoices'], summary: 'Download rendered PDF metadata', parameters: [id], responses: { 200: ok('OK', { type: 'object' }), 404: ok('Not rendered yet', Err) } } },
  },
};
