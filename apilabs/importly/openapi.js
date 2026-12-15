'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'Importly API', version: '1.0.0', description: 'CRM contact management with remote CSV import.' },
  tags: [
    { name: 'Auth' },
    { name: 'Contacts', description: 'Manage your contact list' },
    { name: 'Import', description: 'Import contacts from a remote CSV URL' },
  ],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['Auth'], summary: 'Log in', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'OK' } } } },
    '/api/v1/me': { get: { tags: ['Auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/contacts': { get: { tags: ['Contacts'], summary: 'List contacts', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of contacts' } } } },
    '/api/v1/contacts/import': {
      post: {
        tags: ['Import'],
        summary: 'Import contacts from a remote CSV URL',
        description: 'Server fetches the source_url, parses it as CSV, and imports rows. On CSV parse failure, raw_preview of the fetched content is returned.',
        security: [{ bearerAuth: [] }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['source_url'], properties: { source_url: { type: 'string', format: 'uri', description: 'Remote URL to fetch (must be CSV with an email column)' } } } } } },
        responses: {
          201: { description: 'Import completed with rows_imported and raw_preview' },
          422: { description: 'CSV parse error — raw_preview of fetched content included in error response' },
          502: { description: 'Fetch failed' },
        },
      },
    },
    '/api/v1/imports': { get: { tags: ['Import'], summary: 'Import job history', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Array of import jobs with raw_preview' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
