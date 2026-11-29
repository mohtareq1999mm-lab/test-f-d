import type { MetadataRoute } from 'next';
import { getJson } from '@/lib/api';

export const dynamic = 'force-dynamic';

type Entry = { url?: string; loc?: string; last_modified?: string; lastmod?: string };

export default async function sitemap(): Promise<MetadataRoute.Sitemap> {
  const site = process.env.NEXT_PUBLIC_SITE_URL ?? 'http://localhost:3000';

  try {
    const body = await getJson<{ data: Array<Entry | string> }>('/sitemap', 'ar');

    return body.data.map((entry) => {
      const path = typeof entry === 'string' ? entry : (entry.url ?? entry.loc ?? '/');
      const lastModified = typeof entry === 'string' ? undefined : (entry.last_modified ?? entry.lastmod);

      return {
        url: `${site}${path.startsWith('/') ? path : `/${path}`}`,
        lastModified: lastModified === undefined ? undefined : new Date(lastModified),
      };
    });
  } catch {
    return [{ url: site }];
  }
}
