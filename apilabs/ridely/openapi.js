'use strict';
// Public API reference: /api/docs (Swagger UI) and /api/openapi.json.

const json = (schema) => ({ 'application/json': { schema } });
const ok = (description, schema) => ({ description, content: json(schema) });
const Err = { $ref: '#/components/schemas/Error' };
const Ride = { $ref: '#/components/schemas/Ride' };
const Driver = { $ref: '#/components/schemas/DriverCard' };
const id = { name: 'id', in: 'path', required: true, schema: { type: 'integer' } };

module.exports = {
  openapi: '3.0.3',
  info: { title: 'Ridely Rider API', version: '5.4.0', description: 'Book rides, follow your driver and rate your trip.' },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: {
      Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } },
      Session: { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } },
      Place: { type: 'object', properties: { id: { type: 'string' }, name: { type: 'string' }, address: { type: 'string' } } },
      DriverCard: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, first_name: { type: 'string' }, rating: { type: 'number' }, trips_completed: { type: 'integer' },
          vehicle: { type: 'object', properties: { make: { type: 'string' }, model: { type: 'string' }, colour: { type: 'string' }, plate: { type: 'string' } } },
          contact_number: { type: 'string', description: 'Masked number that connects you to the driver' },
        },
      },
      Ride: {
        type: 'object',
        properties: {
          id: { type: 'integer' }, status: { type: 'string', enum: ['driver_assigned', 'arriving', 'in_progress', 'completed', 'cancelled'] },
          pickup: { $ref: '#/components/schemas/Place' }, dropoff: { $ref: '#/components/schemas/Place' }, fare: { type: 'number' }, currency: { type: 'string' },
          requested_at: { type: 'string', format: 'date-time' }, rating: { type: 'integer', nullable: true }, driver: Driver,
        },
      },
      Tracking: {
        type: 'object',
        properties: {
          ride_id: { type: 'integer' }, status: { type: 'string' }, eta_minutes: { type: 'integer' },
          driver_location: { type: 'object', properties: { lat: { type: 'number' }, lng: { type: 'number' }, heading: { type: 'integer' } } },
          driver: Driver, updated_at: { type: 'string', format: 'date-time' },
        },
      },
    },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': {
      post: {
        tags: ['Auth'], summary: 'Create a rider account', security: [],
        requestBody: { required: true, content: json({ type: 'object', required: ['full_name', 'email', 'password'], properties: { full_name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string', minLength: 8 } } }) },
        responses: { 201: ok('Created', { $ref: '#/components/schemas/Session' }), 409: ok('Email taken', Err) },
      },
    },
    '/api/v1/auth/login': {
      post: {
        tags: ['Auth'], summary: 'Sign in', security: [],
        requestBody: { required: true, content: json({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) },
        responses: { 200: ok('Signed in', { $ref: '#/components/schemas/Session' }), 401: ok('Wrong credentials', Err) },
      },
    },
    '/api/v1/me': { get: { tags: ['Account'], summary: 'Your account', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/places': { get: { tags: ['Booking'], summary: 'Saved and popular places', responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/quote': {
      get: {
        tags: ['Booking'], summary: 'Fare estimate',
        parameters: [{ name: 'pickup', in: 'query', required: true, schema: { type: 'string' } }, { name: 'dropoff', in: 'query', required: true, schema: { type: 'string' } }],
        responses: { 200: ok('OK', { type: 'object' }), 422: ok('Validation error', Err) },
      },
    },
    '/api/v1/rides': {
      get: { tags: ['Rides'], summary: 'Your trips', responses: { 200: ok('OK', { type: 'object', properties: { rides: { type: 'array', items: Ride } } }) } },
      post: {
        tags: ['Rides'], summary: 'Book a ride',
        requestBody: { required: true, content: json({ type: 'object', required: ['pickup', 'dropoff'], properties: { pickup: { type: 'string', example: 'home' }, dropoff: { type: 'string', example: 'office' } } }) },
        responses: { 201: ok('Booked', { type: 'object', properties: { ride: Ride } }), 409: ok('Ride already in progress', Err) },
      },
    },
    '/api/v1/rides/{id}': { get: { tags: ['Rides'], summary: 'One of your rides', parameters: [id], responses: { 200: ok('OK', { type: 'object', properties: { ride: Ride } }), 404: ok('Not found', Err) } } },
    '/api/v1/rides/{id}/track': { get: { tags: ['Rides'], summary: 'Live position of your driver', parameters: [id], responses: { 200: ok('OK', { $ref: '#/components/schemas/Tracking' }), 409: ok('Ride finished', Err) } } },
    '/api/v1/rides/{id}/cancel': { post: { tags: ['Rides'], summary: 'Cancel before pickup', parameters: [id], responses: { 200: ok('Cancelled', { type: 'object' }), 409: ok('Too late to cancel', Err) } } },
    '/api/v1/rides/{id}/rate': {
      post: {
        tags: ['Rides'], summary: 'Rate a completed ride', parameters: [id],
        requestBody: { required: true, content: json({ type: 'object', required: ['stars'], properties: { stars: { type: 'integer', minimum: 1, maximum: 5 } } }) },
        responses: { 200: ok('Rated', { type: 'object' }), 409: ok('Not completed yet', Err) },
      },
    },
  },
};
