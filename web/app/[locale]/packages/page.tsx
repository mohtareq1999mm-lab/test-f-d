import Link from 'next/link';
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

  return (
    <div className="flex flex-col gap-6">
      <SectionTitle>{t.packages}</SectionTitle>

      {packages.length === 0 ? (
        <p className="rounded-2xl border border-dashed border-line bg-card px-6 py-10 text-center text-sm text-muted">
          {t.noResults}
        </p>
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {packages.map((item) => (
            <Card key={item.id} className="flex flex-col gap-3">
              <div>
                <h2 className="text-lg font-bold text-ink">{localized(item.name, locale)}</h2>
                <p className="font-display text-2xl font-bold text-accent-strong">
                  {formatPrice(item.price, locale)}
                </p>
              </div>

              <ul className="flex flex-col gap-1 text-sm text-body">
                <li>
                  {item.ads_count} {t.adsCount}
                </li>
                <li>
                  {item.period_days} {t.days}
                </li>
                {item.rights.home_ads_count > 0 ? <li>{t.homeAds}: {item.rights.home_ads_count}</li> : null}
                {item.rights.top_of_category ? <li>{t.topOfCategory}</li> : null}
                {item.rights.related_ads ? <li>{t.relatedAdsRight}</li> : null}
              </ul>

              <Link
                href={`/${locale}/packages/${item.id}/buy`}
                className="mt-auto inline-flex justify-center rounded-full bg-accent px-4 py-2 text-sm font-semibold text-white hover:bg-accent-strong"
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
