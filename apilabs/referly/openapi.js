'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'Referly API', version: '1.0.0', description: 'Referral rewards platform API.' },
  tags: [
    { name: 'Auth', description: 'Sign up with optional referral code, log in, log out' },
    { name: 'Referrals', description: 'Claim and view referral rewards' },
    { name: 'Transactions', description: 'Credit transaction history' },
  ],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Register — optionally with a referral code',
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string', format: 'email' }, password: { type: 'string', minLength: 8 }, referral_code: { type: 'string', description: 'Optional referral code from an existing user' } } } } } },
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
        responses: { 200: { description: 'User with credit balance and referral code' }, 401: { description: 'Unauthorized' } },
      },
    },
    '/api/v1/referrals/claim': {
      post: {
        tags: ['Referrals'], summary: 'Claim your referral reward',
        description: 'Awards credit to both the referee (you) and the referrer whose code you used at signup.',
        security: [{ bearerAuth: [] }],
        responses: { 201: { description: 'Reward claimed, credits added' }, 400: { description: 'No referral code on account' }, 409: { description: 'Already claimed' } },
      },
    },
    '/api/v1/referrals': {
      get: {
        tags: ['Referrals'], summary: 'List users who signed up with your referral code',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of referrals' } },
      },
    },
    '/api/v1/transactions': {
      get: {
        tags: ['Transactions'], summary: 'View credit transaction history',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of transactions' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
