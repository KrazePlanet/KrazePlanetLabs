'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'VoucherX API', version: '1.0.0', description: 'Coupon redemption platform API.' },
  tags: [
    { name: 'Auth', description: 'Sign up, log in, log out' },
    { name: 'Coupons', description: 'Browse and redeem coupons' },
    { name: 'Redemptions', description: 'View redemption history' },
  ],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Register a new account',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string', format: 'email' }, password: { type: 'string', minLength: 8 } } } } } },
        responses: { 201: { description: 'Account created' }, 400: { description: 'Validation error' } },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Log in',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['email','password'], properties: { email: { type: 'string', format: 'email' }, password: { type: 'string' } } } } } },
        responses: { 200: { description: 'JWT token' }, 401: { description: 'Wrong credentials' } },
      },
    },
    '/api/v1/auth/logout': {
      post: { tags: ['Auth'], summary: 'Log out', responses: { 200: { description: 'Logged out' } } },
    },
    '/api/v1/me': {
      get: {
        tags: ['Auth'], summary: 'Get current user',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'User with balance' }, 401: { description: 'Unauthorized' } },
      },
    },
    '/api/v1/coupons': {
      get: {
        tags: ['Coupons'], summary: 'List all coupons',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of coupons' } },
      },
    },
    '/api/v1/coupons/{code}/redeem': {
      post: {
        tags: ['Coupons'], summary: 'Redeem a coupon by code',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'code', in: 'path', required: true, schema: { type: 'string' } }],
        responses: { 201: { description: 'Coupon redeemed, balance updated' }, 409: { description: 'Max uses reached' }, 410: { description: 'Coupon expired' } },
      },
    },
    '/api/v1/redemptions': {
      get: {
        tags: ['Redemptions'], summary: 'List your redemptions',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of redemptions' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
