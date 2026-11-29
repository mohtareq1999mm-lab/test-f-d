import Link from 'next/link';
import AdCardTile from '@/components/AdCardTile';
import CategoryTile from '@/components/CategoryTile';
import Icon from '@/components/Icon';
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
              className="relative overflow-hidden rounded-[2rem] bg-linear-to-br from-ink-deep via-ink to-ink px-6 py-12 text-white shadow-(--shadow-lift) sm:px-12 sm:py-16"
            >
              {image === null ? null : (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={image} alt="" className="absolute inset-0 h-full w-full object-cover opacity-25" />
              )}
              <span aria-hidden="true" className="absolute -end-16 -top-16 h-64 w-64 rounded-full bg-accent/30 blur-3xl" />
              <div className="relative flex max-w-2xl flex-col gap-4">
                <p className="text-sm text-accent">{t.tagline}</p>
                <h1 className="font-display text-3xl font-bold sm:text-4xl">{localized(section.title, locale)}</h1>
                <p className="text-white/80">{localized(section.body, locale)}</p>
                <form action={`/${locale}/search`} className="mt-2 flex overflow-hidden rounded-full bg-white p-1.5 shadow-(--shadow-lift)">
                  <span className="flex items-center ps-4 text-muted">
                    <Icon name="search" className="h-5 w-5" />
                  </span>
                  <input
                    name="q"
                    placeholder={t.searchPlaceholder}
                    aria-label={t.search}
                    className="min-w-0 flex-1 bg-transparent px-3 py-3 text-ink outline-none placeholder:text-muted"
                  />
                  <button type="submit" className="rounded-full bg-accent px-6 text-sm font-bold text-white transition hover:bg-accent-strong">
                    {t.search}
                  </button>
                </form>
                <div className="flex flex-wrap gap-2">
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
                  <CategoryTile key={category.id} category={category} locale={locale} />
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

      <ul className="grid gap-3 sm:grid-cols-3">
        {[
          ['shield', t.footerTrustSafe],
          ['handshake', t.footerTrustDirect],
          ['tag', t.footerTrustFree],
        ].map(([icon, label]) => (
          <li key={icon} className="flex items-center gap-3 rounded-2xl border border-line/70 bg-card p-4 text-sm font-semibold text-ink shadow-(--shadow-soft)">
            <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-accent-soft text-accent-strong">
              <Icon name={icon} className="h-6 w-6" />
            </span>
            {label}
          </li>
        ))}
      </ul>

      <section>
        <SectionTitle as="h2"
          action={
            <Link href={`/${locale}/search`} className="text-sm font-semibold text-accent-strong">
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

      {sections.data.some((section) => section.type === 'categories') ? null : (
      <section>
        <SectionTitle as="h2">{t.browseByCategory}</SectionTitle>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
          {categories.data.map((category) => (
            <CategoryTile key={category.id} category={category} locale={locale} />
          ))}
        </div>
      </section>
      )}
    </div>
  );
}
