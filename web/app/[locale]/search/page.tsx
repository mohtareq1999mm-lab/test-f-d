import AdCardTile from '@/components/AdCardTile';
import SearchFilters from '@/components/SearchFilters';
import { Pagination, Select } from '@/components/ui';
import { getJson } from '@/lib/api';
import { dictionary, type Locale } from '@/lib/i18n';
import type { AdCard, Category, Paginated } from '@/lib/types';

export const dynamic = 'force-dynamic';

type SearchParams = Record<string, string | string[] | undefined>;

function single(params: SearchParams, key: string): string {
  const value = params[key];

  return Array.isArray(value) ? (value[0] ?? '') : (value ?? '');
}

/**
 * The API takes `filters[<field id>]=value` for a choice and
 * `filters[<field id>][min|max]=number` for a range; the URL keeps that shape
 * so the panel and the results read the same names.
 */
function fieldFilters(params: SearchParams): Array<[string, string]> {
  return Object.entries(params)
    .map(([key, value]): [string, string] => {
      const raw = Array.isArray(value) ? (value[0] ?? '') : (value ?? '');

      return [key, raw];
    })
    .filter(([key, value]) => key.startsWith('filters[') && value !== '');
}

export default async function SearchPage({
  params,
  searchParams,
}: {
  params: Promise<{ locale: Locale }>;
  searchParams: Promise<SearchParams>;
}) {
  const { locale } = await params;
  const query = await searchParams;
  const t = dictionary(locale);

  const q = single(query, 'q');
  const categoryId = single(query, 'category_id');
  const locationId = single(query, 'location_id');
  const sort = single(query, 'sort');
  const page = single(query, 'page') || '1';

  const search = new URLSearchParams({ page });

  if (q !== '') search.set('q', q);
  if (categoryId !== '') search.set('category_id', categoryId);
  if (locationId !== '') search.set('location_id', locationId);
  if (sort !== '') search.set('sort', sort);
  fieldFilters(query).forEach(([key, value]) => search.set(key, value));

  const [results, categories] = await Promise.all([
    getJson<Paginated<AdCard>>(`/search?${search.toString()}`, locale),
    getJson<{ data: Category[] }>('/categories', locale),
  ]);

  const sortOptions: Array<[string, string]> = [
    ['', t.relevance],
    ['newest', t.newest],
    ['price_asc', t.priceLow],
    ['price_desc', t.priceHigh],
  ];

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-[280px_1fr]">
      <aside>
        <SearchFilters locale={locale} categories={categories.data} categoryId={categoryId} />
      </aside>

      <section className="flex flex-col gap-4">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div>
            <h1 className="text-2xl font-bold text-ink">{q === '' ? t.latestAds : `"${q}"`}</h1>
            <p className="text-sm text-muted">
              {results.meta.total} {t.results}
            </p>
          </div>

          <form action={`/${locale}/search`} className="flex items-center gap-2">
            {q === '' ? null : <input type="hidden" name="q" value={q} />}
            {categoryId === '' ? null : <input type="hidden" name="category_id" value={categoryId} />}
            <label htmlFor="sort" className="text-sm text-muted">
              {t.sort}
            </label>
            <Select id="sort" name="sort" defaultValue={sort} className="w-44">
              {sortOptions.map(([value, label]) => (
                <option key={value} value={value}>
                  {label}
                </option>
              ))}
            </Select>
            <button type="submit" className="rounded-full border border-line px-3 py-2 text-sm font-medium">
              {t.apply}
            </button>
          </form>
        </div>

        {results.data.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-line bg-card px-6 py-10 text-center text-sm text-muted">
            {t.noResults}
          </p>
        ) : (
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {results.data.map((ad) => (
              <AdCardTile key={ad.id} ad={ad} locale={locale} />
            ))}
          </div>
        )}

        <Pagination
          locale={locale}
          page={results.meta.current_page}
          lastPage={results.meta.last_page}
          basePath={`/${locale}/search`}
          query={{ q, category_id: categoryId, location_id: locationId, sort }}
        />
      </section>
    </div>
  );
}
