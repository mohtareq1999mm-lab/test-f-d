'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { apiJson } from '@/lib/auth';
import { formatDate, formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Dashboard } from '@/lib/types';
import Icon from '@/components/Icon';
import { Card, EmptyState, SectionTitle, Spinner, StatusBadge } from '@/components/ui';

export default function MyDashboardPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const { ready } = useSession();
  const [data, setData] = useState<Dashboard | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    if (!ready) {
      return;
    }

    void (async () => {
      try {
        const body = await apiJson<{ data: Dashboard }>('/my/dashboard');
        setData(body.data);
      } catch {
        setFailed(true);
      }
    })();
  }, [ready]);

  if (failed) {
    return <EmptyState>{t.error}</EmptyState>;
  }

  if (data === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-6">
      <SectionTitle>{t.dashboard}</SectionTitle>

      <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <Card>
          <span className="mb-2 flex h-10 w-10 items-center justify-center rounded-2xl bg-accent-soft text-accent-strong">
            <Icon name="ads" className="h-5 w-5" />
          </span>
          <p className="text-sm text-muted">{t.allowance}</p>
          <p className="font-display text-2xl font-bold text-ink">
            {String(data.allowance.remaining ?? 0)} / {String(data.allowance.quota ?? data.allowance.ads_count ?? 0)}
          </p>
        </Card>
        <Card>
          <span className="mb-2 flex h-10 w-10 items-center justify-center rounded-2xl bg-accent-soft text-accent-strong">
            <Icon name="package" className="h-5 w-5" />
          </span>
          <p className="text-sm text-muted">{t.package}</p>
          <p className="font-semibold text-ink">{data.package === null ? t.free : localized(data.package.name, locale)}</p>
          {data.package === null ? null : (
            <p className="text-xs text-muted">
              {t.ends}: {formatDate(data.package.ends_at, locale)}
            </p>
          )}
        </Card>
        <Card>
          <span className="mb-2 flex h-10 w-10 items-center justify-center rounded-2xl bg-accent-soft text-accent-strong">
            <Icon name="bell" className="h-5 w-5" />
          </span>
          <p className="text-sm text-muted">{t.notifications}</p>
          <p className="font-display text-2xl font-bold text-ink">{data.unread_notifications}</p>
          <Link href={`/${locale}/my/notifications`} className="text-xs text-accent-strong">
            {t.viewAll}
          </Link>
        </Card>
      </div>

      <section>
        <SectionTitle as="h2" action={<Link href={`/${locale}/my/ads/new`} className="text-sm text-accent-strong">{t.createAd}</Link>}>
          {t.yourAds}
        </SectionTitle>

        {data.ads.length === 0 ? (
          <EmptyState>{t.noAds}</EmptyState>
        ) : (
          <ul className="flex flex-col gap-2">
            {data.ads.map((ad) => (
              <li key={ad.id}>
                <Card className="flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <p className="font-semibold text-ink">{localized(ad.title, locale)}</p>
                    <p className="text-xs text-muted">
                      {t.views}: {ad.stats.views ?? ad.stats.view ?? 0} · {t.contacts}: {ad.stats.contacts ?? ad.stats.contact ?? 0}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    {ad.waiting_for_approval ? <span className="text-xs text-accent-strong">{t.waitingApproval}</span> : null}
                    <StatusBadge status={ad.status} locale={locale} />
                    <Link href={`/${locale}/ads/${ad.address}`} className="text-sm text-accent-strong">
                      {t.viewAd}
                    </Link>
                  </div>
                </Card>
              </li>
            ))}
          </ul>
        )}
      </section>

      <section>
        <SectionTitle as="h2" action={<Link href={`/${locale}/my/payments`} className="text-sm text-accent-strong">{t.viewAll}</Link>}>
          {t.paymentRequests}
        </SectionTitle>

        {data.payment_requests.length === 0 ? (
          <EmptyState>{t.noRequests}</EmptyState>
        ) : (
          <ul className="flex flex-col gap-2">
            {data.payment_requests.map((request) => (
              <li key={request.id}>
                <Card className="flex items-center justify-between gap-3">
                  <span className="text-sm text-ink">{localized(request.package_name, locale)}</span>
                  <span className="text-sm text-muted">{formatPrice(request.total_amount, locale)}</span>
                  <StatusBadge status={request.status} locale={locale} />
                </Card>
              </li>
            ))}
          </ul>
        )}
      </section>
    </div>
  );
}
