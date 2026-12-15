'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'LootBox API', version: '1.0.0', description: 'Daily free loot box and paid box opening platform.' },
  tags: [
    { name: 'Auth', description: 'Sign up, log in, log out' },
    { name: 'LootBox', description: 'Open free and paid loot boxes' },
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
        responses: { 200: { description: 'User with coin balance and last free box timestamp' }, 401: { description: 'Unauthorized' } },
      },
    },
    '/api/v1/lootbox/open': {
      post: {
        tags: ['LootBox'], summary: 'Open your daily free loot box',
        description: 'One free box per day per user. Returns a random prize.',
        security: [{ bearerAuth: [] }],
        responses: { 201: { description: 'Prize awarded' }, 429: { description: 'Daily box already opened' } },
      },
    },
    '/api/v1/lootbox/buy': {
      post: {
        tags: ['LootBox'], summary: 'Open a paid loot box (costs 100 coins)',
        security: [{ bearerAuth: [] }],
        responses: { 201: { description: 'Prize awarded' }, 402: { description: 'Insufficient coins' } },
      },
    },
    '/api/v1/loot/history': {
      get: {
        tags: ['LootBox'], summary: 'View loot opening history',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of loot history' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
