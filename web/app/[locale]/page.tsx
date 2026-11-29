import Link from 'next/link';
import AdCardTile from '@/components/AdCardTile';
import { LinkButton, SectionTitle } from '@/components/ui';
import { getJson } from '@/lib/api';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdCard, Category, HomeSection, Paginated } from '@/lib/types';

export const dynamic = 'force-dynamic';

export default async function HomePage({ params }: { params: Promise<{ locale: Locale }> }) {
  const { locale } = await params;
  const t = dictionary(locale);

  const [sections, latest, categories] = await Promise.all([
    getJson<{ data: HomeSection[] }>('/home', locale),
    getJson<Paginated<AdCard>>('/search?per_page=8', locale),
    getJson<{ data: Category[] }>('/categories', locale),
  ]);

  return (
    <div className="flex flex-col gap-10">
      {sections.data.map((section) => {
        if (section.type === 'banner') {
          const image = section.image ?? null;

          return (
            <section
              key={section.id}
              className="relative overflow-hidden rounded-3xl bg-ink px-6 py-12 text-white sm:px-10 sm:py-16"
            >
              {image === null ? null : (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={image} alt="" className="absolute inset-0 h-full w-full object-cover opacity-25" />
              )}
              <div className="relative flex max-w-xl flex-col gap-3">
                <p className="text-sm text-accent">{t.tagline}</p>
                <h1 className="font-display text-3xl font-bold sm:text-4xl">{localized(section.title, locale)}</h1>
                <p className="text-white/80">{localized(section.body, locale)}</p>
                <div className="mt-2 flex gap-2">
                  <LinkButton href={`/${locale}/search`} tone="primary">
                    {t.search}
                  </LinkButton>
                  <LinkButton href={`/${locale}/my/ads/new`} tone="secondary">
                    {t.createAd}
                  </LinkButton>
                </div>
              </div>
            </section>
          );
        }

        if (section.type === 'categories') {
          return (
            <section key={section.id}>
              <SectionTitle as="h2">{localized(section.title, locale) || t.browseByCategory}</SectionTitle>
              <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                {(section.categories ?? []).map((category) => (
                  <Link
                    key={category.id}
                    href={`/${locale}/search?category_id=${category.id}`}
                    className="rounded-2xl border border-line bg-card px-4 py-6 text-center font-semibold text-ink transition hover:border-accent"
                  >
                    {localized(category.name, locale)}
                  </Link>
                ))}
              </div>
            </section>
          );
        }

        if (section.type === 'ads_slider') {
          // A slider with nothing to show leaves no title and no hole.
          if ((section.ads ?? []).length === 0) {
            return null;
          }

          return (
            <section key={section.id}>
              <SectionTitle as="h2"
                action={
                  <Link href={`/${locale}/search`} className="text-sm text-accent-strong">
                    {t.viewAll}
                  </Link>
                }
              >
                {localized(section.title, locale) || t.featured}
              </SectionTitle>
              <div className="flex snap-x gap-4 overflow-x-auto pb-2">
                {(section.ads ?? []).map((ad) => (
                  <div key={ad.id} className="w-64 shrink-0 snap-start">
                    <AdCardTile ad={ad} locale={locale} />
                  </div>
                ))}
              </div>
            </section>
          );
        }

        return (
          <section key={section.id} className="rounded-3xl border border-line bg-card p-6">
            <h2 className="text-xl font-bold text-ink">{localized(section.title, locale)}</h2>
            <p className="mt-2 whitespace-pre-line text-body">{localized(section.body, locale)}</p>
          </section>
        );
      })}

      <section>
        <SectionTitle as="h2"
          action={
            <Link href={`/${locale}/search`} className="text-sm text-accent-strong">
              {t.viewAll}
            </Link>
          }
        >
          {t.latestAds}
        </SectionTitle>

        {latest.data.length === 0 ? (
          <p className="rounded-2xl border border-dashed border-line bg-card px-6 py-10 text-center text-sm text-muted">
            {t.noAds}
          </p>
        ) : (
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {latest.data.map((ad) => (
              <AdCardTile key={ad.id} ad={ad} locale={locale} />
            ))}
          </div>
        )}
      </section>

      <section>
        <SectionTitle as="h2">{t.browseByCategory}</SectionTitle>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          {categories.data.map((category) => (
            <Link
              key={category.id}
              href={`/${locale}/search?category_id=${category.id}`}
              className="rounded-2xl border border-line bg-card px-4 py-6 text-center font-semibold text-ink transition hover:border-accent"
            >
              {localized(category.name, locale)}
            </Link>
          ))}
        </div>
      </section>
    </div>
  );
}
