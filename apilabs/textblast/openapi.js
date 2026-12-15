'use strict';
const j = (s) => ({ 'application/json': { schema: s } });
const ok = (d, s) => ({ description: d, content: j(s) });
const Err = { $ref: '#/components/schemas/Error' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Textblast API', version: '1.0.0', description: 'Package delivery notification service. `POST /packages/{id}/notify` sends an SMS alert with no rate limiting. Each call logs £0.08 to the carrier cost account.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Package: { type: 'object', properties: { id: { type: 'integer' }, tracking_number: { type: 'string' }, recipient_name: { type: 'string' }, delivery_address: { type: 'string' }, status: { type: 'string', enum: ['in_transit', 'out_for_delivery', 'delayed', 'delivered'] }, carrier: { type: 'string' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } }) } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 200: ok('OK', { type: 'object', properties: { token: { type: 'string' } } }), 401: ok('Unauthorized', Err) } } },
    '/api/v1/me': { get: { tags: ['Account'], responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/packages': { get: { tags: ['Packages'], security: [], summary: 'List all tracked packages', responses: { 200: ok('OK', { type: 'object', properties: { packages: { type: 'array', items: { $ref: '#/components/schemas/Package' } } } }) } } },
    '/api/v1/packages/{id}': { get: { tags: ['Packages'], security: [], parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { package: { $ref: '#/components/schemas/Package' } } }) } } },
    '/api/v1/packages/{id}/notify': {
      post: {
        tags: ['Notifications'], security: [], summary: 'Send SMS notification (NO rate limit — £0.08 per call)',
        description: 'Sends an SMS delivery alert via the carrier gateway. No authentication or rate limiting applied. Each invocation logs £0.08 to the billing account.',
        parameters: [id],
        requestBody: { content: j({ type: 'object', properties: { phone_number: { type: 'string', description: 'Override recipient phone. Defaults to registered recipient.' } } }) },
        responses: { 200: ok('OK', { type: 'object', properties: { ok: { type: 'boolean' }, message: { type: 'string' }, cost: { type: 'number', example: 0.08 } } }) },
      },
    },
    '/api/v1/billing': { get: { tags: ['Billing'], summary: 'Total SMS spend', responses: { 200: ok('OK', { type: 'object', properties: { total_cost: { type: 'number' }, sms_count: { type: 'integer' }, cost_per_sms: { type: 'number', example: 0.08 } } }) } } },
  },
};
