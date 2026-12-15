'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'TradeLoop API', version: '1.0.0', description: 'P2P in-game item marketplace API.' },
  tags: [
    { name: 'Auth', description: 'Sign up, log in, log out' },
    { name: 'Marketplace', description: 'Browse and accept trade listings' },
    { name: 'Items', description: 'Your item inventory' },
    { name: 'Wallet', description: 'Wallet balance and transaction history' },
  ],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Register a new account (starts with $50 wallet)',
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
        tags: ['Auth'], summary: 'Get current user with wallet balance',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'User profile' }, 401: { description: 'Unauthorized' } },
      },
    },
    '/api/v1/marketplace': {
      get: {
        tags: ['Marketplace'], summary: 'Browse open trade listings',
        responses: { 200: { description: 'Array of open trades with item and seller details' } },
      },
    },
    '/api/v1/trades': {
      post: {
        tags: ['Marketplace'], summary: 'List one of your items for sale',
        security: [{ bearerAuth: [] }],
        requestBody: { required: true, content: { 'application/json': { schema: { type: 'object', required: ['item_id','price'], properties: { item_id: { type: 'integer' }, price: { type: 'number', minimum: 0.01 } } } } } },
        responses: { 201: { description: 'Trade listing created' }, 404: { description: 'Item not found or not yours' }, 409: { description: 'Already listed' } },
      },
    },
    '/api/v1/trades/{id}/accept': {
      post: {
        tags: ['Marketplace'], summary: 'Accept a trade — buy the listed item',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Trade completed, item transferred' }, 402: { description: 'Insufficient wallet balance' }, 404: { description: 'Trade not found or already completed' } },
      },
    },
    '/api/v1/items': {
      get: {
        tags: ['Items'], summary: 'List your item inventory',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of items you own' } },
      },
    },
    '/api/v1/wallet/transactions': {
      get: {
        tags: ['Wallet'], summary: 'View wallet transaction history',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of wallet transactions' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
