'use strict';
const j = (s) => ({ 'application/json': { schema: s } });
const ok = (d, s) => ({ description: d, content: j(s) });
const Err = { $ref: '#/components/schemas/Error' };
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Dumpster HR API', version: '1.0.0', description: 'Internal HR employee directory. `GET /employees?limit=N` has no server-side cap on N — the value is passed directly to the database query. The documented page-size maximum (100) is not enforced.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Employee: { type: 'object', properties: { id: { type: 'integer' }, employee_number: { type: 'string' }, full_name: { type: 'string' }, email: { type: 'string' }, department: { type: 'string' }, job_title: { type: 'string' }, annual_salary: { type: 'integer' }, home_address: { type: 'string' }, national_insurance: { type: 'string' }, date_of_birth: { type: 'string', format: 'date' }, bank_sort_code: { type: 'string' }, bank_account: { type: 'string' }, start_date: { type: 'string', format: 'date' } } },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object' }) } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], security: [], requestBody: { required: true, content: j({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 200: ok('OK', { type: 'object' }), 401: ok('Unauthorized', Err) } } },
    '/api/v1/me': { get: { tags: ['Account'], responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/employees': {
      get: {
        tags: ['Employees'], summary: 'List employees — no server-side cap on limit',
        description: 'Paginated employee directory. The `limit` parameter is documented as max 100, but the server passes it directly to the database with no enforcement.',
        parameters: [
          { name: 'limit', in: 'query', schema: { type: 'integer', default: 20, maximum: 100 }, description: 'Records per page. **Documented max: 100 — not enforced server-side.**' },
          { name: 'offset', in: 'query', schema: { type: 'integer', default: 0 } },
          { name: 'search', in: 'query', schema: { type: 'string' } },
          { name: 'department', in: 'query', schema: { type: 'string' } },
        ],
        responses: { 200: ok('OK', { type: 'object', properties: { employees: { type: 'array', items: { $ref: '#/components/schemas/Employee' } }, total: { type: 'integer' }, limit: { type: 'integer' }, offset: { type: 'integer' } } }) },
      },
    },
    '/api/v1/employees/{id}': { get: { tags: ['Employees'], parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }], responses: { 200: ok('OK', { type: 'object', properties: { employee: { $ref: '#/components/schemas/Employee' } } }), 404: ok('Not found', Err) } } },
    '/api/v1/departments': { get: { tags: ['Employees'], responses: { 200: ok('OK', { type: 'object' }) } } },
  },
};
