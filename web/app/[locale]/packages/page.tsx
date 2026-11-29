import Link from 'next/link';
import Icon from '@/components/Icon';
import { Card, SectionTitle } from '@/components/ui';
import { getJson } from '@/lib/api';
import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Package } from '@/lib/types';

export const dynamic = 'force-dynamic';

export default async function PackagesPage({ params }: { params: Promise<{ locale: Locale }> }) {
  const { locale } = await params;
  const t = dictionary(locale);
  const body = await getJson<{ data: Package[] }>('/packages', locale);
  const packages = body.data.filter((item) => item.is_active);

  const topPrice = Math.max(0, ...packages.map((item) => Number(item.price)));
  const check = <Icon name="shield" className="h-5 w-5 shrink-0 text-accent-strong" />;

  return (
    <div className="flex flex-col gap-6">
      <SectionTitle>{t.packages}</SectionTitle>

      {packages.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-line bg-card px-6 py-10 text-center text-sm text-muted">
          {t.noResults}
        </p>
      ) : (
        <div className="grid grid-cols-1 items-stretch gap-5 sm:grid-cols-2 lg:grid-cols-3">
          {packages.map((item) => (
            <Card
              key={item.id}
              className={`relative flex flex-col gap-4 p-6 ${
                packages.length > 1 && Number(item.price) === topPrice
                  ? 'border-2 border-accent shadow-(--shadow-lift) lg:-translate-y-2'
                  : ''
              }`}
            >
              {packages.length > 1 && Number(item.price) === topPrice ? (
                <span className="absolute -top-3 start-6 inline-flex items-center gap-1 rounded-full bg-accent px-3 py-1 text-xs font-bold text-white">
                  <Icon name="star" className="h-3.5 w-3.5" />
                  {t.featured}
                </span>
              ) : null}
              <div>
                <h2 className="text-lg font-bold text-ink">{localized(item.name, locale)}</h2>
                <p className="font-display text-4xl font-bold text-accent-strong">
                  {formatPrice(item.price, locale)}
                </p>
              </div>

              <ul className="flex flex-col gap-3 border-t border-line/70 pt-4 text-sm text-body">
                <li className="flex items-center gap-2">{check}<span>{item.ads_count} {t.adsCount}</span></li>
                <li className="flex items-center gap-2">{check}<span>{item.period_days} {t.days}</span></li>
                {item.rights.home_ads_count > 0 ? <li className="flex items-center gap-2">{check}<span>{t.homeAds}: {item.rights.home_ads_count}</span></li> : null}
                {item.rights.top_of_category ? <li className="flex items-center gap-2">{check}<span>{t.topOfCategory}</span></li> : null}
                {item.rights.related_ads ? <li className="flex items-center gap-2">{check}<span>{t.relatedAdsRight}</span></li> : null}
              </ul>

              <Link
                href={`/${locale}/packages/${item.id}/buy`}
                className="mt-auto inline-flex justify-center rounded-full bg-accent px-4 py-3 text-sm font-bold text-white shadow-(--shadow-cta) transition hover:bg-accent-strong"
              >
                {t.buy}
              </Link>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}
