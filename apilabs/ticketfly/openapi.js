'use strict';
module.exports = {
  openapi: '3.0.0',
  info: { title: 'TicketFly API', version: '1.0.0', description: 'Event ticket reservation platform API.' },
  tags: [
    { name: 'Auth', description: 'Sign up, log in, log out' },
    { name: 'Events', description: 'Browse events and available tickets' },
    { name: 'Reservations', description: 'Reserve and manage tickets' },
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
        responses: { 200: { description: 'User profile' }, 401: { description: 'Unauthorized' } },
      },
    },
    '/api/v1/events': {
      get: {
        tags: ['Events'], summary: 'List all upcoming events',
        responses: { 200: { description: 'Array of events with availability' } },
      },
    },
    '/api/v1/events/{id}/tickets': {
      get: {
        tags: ['Events'], summary: 'List available tickets for an event',
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Event details and up to 20 available tickets' }, 404: { description: 'Event not found' } },
      },
    },
    '/api/v1/tickets/{id}/reserve': {
      post: {
        tags: ['Reservations'], summary: 'Reserve a ticket (held for 15 minutes)',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 201: { description: 'Reservation created' }, 409: { description: 'Ticket not available' } },
      },
    },
    '/api/v1/reservations': {
      get: {
        tags: ['Reservations'], summary: 'List your reservations',
        security: [{ bearerAuth: [] }],
        responses: { 200: { description: 'Array of reservations' } },
      },
    },
    '/api/v1/reservations/{id}': {
      delete: {
        tags: ['Reservations'], summary: 'Cancel a reservation',
        security: [{ bearerAuth: [] }],
        parameters: [{ name: 'id', in: 'path', required: true, schema: { type: 'integer' } }],
        responses: { 200: { description: 'Reservation cancelled' }, 404: { description: 'Not found' } },
      },
    },
  },
  components: { securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } } },
};
