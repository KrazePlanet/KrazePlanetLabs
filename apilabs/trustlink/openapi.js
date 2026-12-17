'use strict';
module.exports = {
  openapi: '3.0.3',
  info: { title: 'Trustlink API', version: '1.0.0', description: 'Document platform with partner identity verification' },
  tags: [{ name: 'auth' }, { name: 'documents' }, { name: 'admin' }, { name: 'mock-partner', description: 'Attacker-controlled partner endpoint' }],
  paths: {
    '/mock-partner/configure': {
      post: {
        tags: ['mock-partner'],
        summary: 'Configure what the mock partner returns',
        description: 'Set the identity claims the mock partner will serve (including `role`). Use `{"role":"admin"}` to get admin privileges after calling `/api/v1/auth/partner-verify`.',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', properties: { role: { type: 'string', enum: ['user','admin'] }, name: { type: 'string' }, email: { type: 'string' } } } } } },
        responses: { 200: { description: 'Configured' } },
      },
    },
    '/mock-partner/me': { get: { tags: ['mock-partner'], summary: 'Returns configured identity claims', responses: { 200: { description: 'Identity' } } } },
    '/api/v1/auth/signup': { post: { tags: ['auth'], summary: 'Register', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } } } } }, responses: { 201: { description: 'Created' } } } },
    '/api/v1/auth/login': { post: { tags: ['auth'], summary: 'Login', requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string' }, password: { type: 'string' } } } } } }, responses: { 200: { description: 'Token' } } } },
    '/api/v1/auth/logout': { post: { tags: ['auth'], summary: 'Logout', security: [{ bearerAuth: [] }], responses: { 200: { description: 'OK' } } } },
    '/api/v1/auth/partner-verify': {
      post: {
        tags: ['auth'],
        summary: 'Verify identity via partner URL (VULNERABLE)',
        description: '**UNSAFE.** App fetches `{partner_url}/me` and trusts the returned `role` with no domain whitelist or signature. Steps: (1) set `partner_url=http://localhost:3000/mock-partner` via PATCH /api/v1/me, (2) configure mock to return `role:admin`, (3) call this endpoint.',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'New token with elevated role' } },
      },
    },
    '/api/v1/me': { get: { tags: ['auth'], summary: 'Current user', security: [{ bearerAuth: [] }], responses: { 200: { description: 'User' } } } },
    '/api/v1/me patch': { patch: { tags: ['auth'], summary: 'Update profile (set partner_url here)', security: [{ bearerAuth: [] }], requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', properties: { name: { type: 'string' }, partner_url: { type: 'string' } } } } } }, responses: { 200: { description: 'Updated user' } } } },
    '/api/v1/documents': { get: { tags: ['documents'], summary: 'List own documents', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Documents' } } } },
    '/api/v1/admin/documents': { get: { tags: ['admin'], summary: 'All documents (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'All docs' }, 403: { description: 'Forbidden' } } } },
    '/api/v1/admin/users': { get: { tags: ['admin'], summary: 'All users (admin only)', security: [{ bearerAuth: [] }], responses: { 200: { description: 'Users' }, 403: { description: 'Forbidden' } } } },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
