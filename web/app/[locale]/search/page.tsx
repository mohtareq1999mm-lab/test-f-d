import Link from 'next/link';
import AdCardTile from '@/components/AdCardTile';
import SortSelect from '@/components/SortSelect';
import SearchFilters from '@/components/SearchFilters';
import Icon from '@/components/Icon';
import { Pagination } from '@/components/ui';
import { getJson } from '@/lib/api';
import { dictionary, localized, type Locale } from '@/lib/i18n';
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
  const view = single(query, 'view') === 'list' ? 'list' : 'grid';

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

  const href = (changes: Record<string, string>) => {
    const next = new URLSearchParams();
    Object.entries(query).forEach(([key, value]) => {
      const raw = Array.isArray(value) ? (value[0] ?? '') : (value ?? '');
      if (raw !== '' && key !== 'page') next.set(key, raw);
    });
    Object.entries(changes).forEach(([key, value]) => (value === '' ? next.delete(key) : next.set(key, value)));
    const qs = next.toString();

    return `/${locale}/search${qs === '' ? '' : `?${qs}`}`;
  };
  const activeCategory = categories.data.find((category) => String(category.id) === categoryId);
  const chips: Array<[string, string]> = [];
  if (q !== '') chips.push([`"${q}"`, href({ q: '' })]);
  if (activeCategory) chips.push([localized(activeCategory.name, locale), href({ category_id: '' })]);

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-[290px_1fr]">
      <aside className="lg:sticky lg:top-40 lg:self-start">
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

          <div className="flex items-center gap-2">
            <SortSelect locale={locale} label={t.sort} options={sortOptions} value={sort} />
            <div className="flex overflow-hidden rounded-full border border-line bg-card" role="group">
              {(['grid', 'list'] as const).map((mode) => (
                <Link
                  key={mode}
                  href={href({ view: mode === 'grid' ? '' : mode })}
                  aria-label={mode}
                  aria-current={view === mode ? 'true' : undefined}
                  className={`flex h-10 w-10 items-center justify-center ${view === mode ? 'bg-ink text-white' : 'text-body hover:bg-surface'}`}
                >
                  <Icon name={mode === 'grid' ? 'grid' : 'layers'} className="h-5 w-5" />
                </Link>
              ))}
            </div>
          </div>
        </div>

        {chips.length === 0 ? null : (
          <div className="flex flex-wrap gap-2">
            {chips.map(([label, to]) => (
              <Link
                key={label}
                href={to}
                className="inline-flex items-center gap-2 rounded-full bg-accent-soft px-3 py-1.5 text-sm font-semibold text-accent-strong transition hover:bg-accent/20"
              >
                {label}
                <span aria-hidden="true">×</span>
              </Link>
            ))}
          </div>
        )}

        {results.data.length === 0 ? (
          <div className="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-line bg-card px-6 py-14 text-center">
            <span className="flex h-14 w-14 items-center justify-center rounded-full bg-accent-soft text-accent-strong">
              <Icon name="search" className="h-7 w-7" />
            </span>
            <p className="text-muted">{t.noResults}</p>
          </div>
        ) : (
          <div className={view === 'list' ? 'flex flex-col gap-4' : 'grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3'}>
            {results.data.map((ad) => (
              <AdCardTile key={ad.id} ad={ad} locale={locale} layout={view === 'list' ? 'row' : 'grid'} />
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
