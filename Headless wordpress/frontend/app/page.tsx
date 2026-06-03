import { graphqlClient } from '@/lib/graphql/client';
import { HOMEPAGE_QUERY } from '@/lib/graphql/queries';
import { HomepageQueryResponse } from '@/lib/graphql/types';

export default async function Home() {
  let data: HomepageQueryResponse | null = null;
  let error: string | null = null;

  try {
    data = await graphqlClient.request<HomepageQueryResponse>(HOMEPAGE_QUERY);
    const sections = data?.page?.homepagesections?.pageSections ?? [];
    console.log('Homepage sections:', sections);
  } catch (err) {
    error = err instanceof Error ? err.message : 'Unknown error';
    console.error('GraphQL fetch error:', err);
  }

  return (
    <main>
      <pre style={{ padding: '2rem', whiteSpace: 'pre-wrap', wordBreak: 'break-word' }}>
        {error
          ? `Error: ${error}`
          : JSON.stringify(data, null, 2)}
      </pre>
    </main>
  );
}
