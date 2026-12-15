'use strict';
const j = (s) => ({ 'application/json': { schema: s } });
const ok = (d, s) => ({ description: d, content: j(s) });
const Err = { $ref: '#/components/schemas/Error' };
module.exports = {
  openapi: '3.0.3',
  info: {
    title: 'Graphload API', version: '1.0.0',
    description: `Social feed with a GraphQL endpoint at \`POST /graphql\`.

**Batch vulnerability:** The endpoint accepts both a single operation \`{query, variables}\` or an **array** of operations \`[{query}, {query}, ...]\`. The HTTP-level rate limit (10 req/min per IP) counts each HTTP request once, regardless of how many operations are in the batch. A batch of 1000 login mutations is therefore 1 request against the limit.

**Deep nesting:** The \`User.followers\` and \`Post.author\` resolvers recurse into the graph — deeply nested queries cause O(n^k) database hits.

Example batch attack:
\`\`\`json
[
  {"query": "mutation { login(email: \\"target@example.com\\", password: \\"pass0001\\") { token error } }"},
  {"query": "mutation { login(email: \\"target@example.com\\", password: \\"pass0002\\") { token error } }"}
]
\`\`\``,
  },
  servers: [{ url: '/' }],
  components: {
    securitySchemes: { bearerAuth: { type: 'http', scheme: 'bearer', bearerFormat: 'JWT' } },
    schemas: { Error: { type: 'object', properties: { error: { type: 'object', properties: { type: { type: 'string' }, message: { type: 'string' } } } } } },
  },
  security: [{ bearerAuth: [] }],
  paths: {
    '/api/v1/auth/signup': { post: { tags: ['Auth (REST)'], security: [], requestBody: { required: true, content: j({ type: 'object', required: ['name','email','password'], properties: { name: { type: 'string' }, email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 201: ok('Created', { type: 'object', properties: { token: { type: 'string' }, user: { type: 'object' } } }) } } },
    '/api/v1/auth/login': { post: { tags: ['Auth (REST)'], security: [], requestBody: { required: true, content: j({ type: 'object', properties: { email: { type: 'string' }, password: { type: 'string' } } }) }, responses: { 200: ok('OK', { type: 'object' }), 401: ok('Unauthorized', Err) } } },
    '/api/v1/me': { get: { tags: ['Account'], responses: { 200: ok('OK', { type: 'object' }) } } },
    '/api/v1/feed': { get: { tags: ['Feed'], security: [], responses: { 200: ok('OK', { type: 'object', properties: { posts: { type: 'array', items: { type: 'object' } } } }) } } },
    '/graphql': {
      post: {
        tags: ['GraphQL'],
        summary: 'GraphQL endpoint — supports single op or batched array (rate limit: 10 HTTP req/min)',
        description: 'Send `{query, variables}` for a single operation, or `[{query}, ...]` for a batch. The rate limit applies to HTTP requests only — not individual operations in a batch.',
        security: [{ bearerAuth: [] }, {}],
        requestBody: {
          required: true,
          content: {
            'application/json': {
              schema: {
                oneOf: [
                  { type: 'object', required: ['query'], properties: { query: { type: 'string' }, variables: { type: 'object' }, operationName: { type: 'string' } } },
                  { type: 'array', items: { type: 'object', required: ['query'], properties: { query: { type: 'string' }, variables: { type: 'object' } } } },
                ],
              },
              examples: {
                single: { summary: 'Single query', value: { query: '{ users(limit: 5) { id name email } }' } },
                batch: { summary: 'Batch login (the attack)', value: [{ query: 'mutation { login(email: "alex.morgan@graphload.example", password: "pass0001") { token error } }' }, { query: 'mutation { login(email: "alex.morgan@graphload.example", password: "pass0002") { token error } }' }] },
                nested: { summary: 'Deep nested query (DoS)', value: { query: '{ users { posts { author { followers { posts { author { name } } } } } } }' } },
              },
            },
          },
        },
        responses: {
          200: { description: 'GraphQL result (single or array)', content: { 'application/json': { schema: { oneOf: [{ type: 'object', properties: { data: { type: 'object' }, errors: { type: 'array' } } }, { type: 'array' }] } } } },
          429: ok('Rate limited (HTTP requests, not operations)', Err),
        },
      },
    },
  },
};
