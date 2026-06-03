import { GraphQLClient } from 'graphql-request';

const endpoint = process.env.WORDPRESS_GRAPHQL_URL;

if (!endpoint) {
  throw new Error('WORDPRESS_GRAPHQL_URL environment variable is not set');
}

export const graphqlClient = new GraphQLClient(endpoint, {
  headers: {
    'Content-Type': 'application/json',
  },
});
