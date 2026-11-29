'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import Confirm from '@/components/Confirm';
import Icon from '@/components/Icon';
import { Badge, Button, Card, EmptyState, SectionTitle, Spinner, StatusBadge } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiJson } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Dashboard, MyAd, Paginated } from '@/lib/types';

export default function MyAdsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const { ready } = useSession();
  const [ads, setAds] = useState<MyAd[] | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [allowance, setAllowance] = useState<Dashboard['allowance'] | null>(null);

  const load = useCallback(async () => {
    try {
      const body = await apiJson<Paginated<MyAd>>('/my/ads');
      setAds(body.data);

      const dashboard = await apiJson<{ data: Dashboard }>('/my/dashboard');
      setAllowance(dashboard.data.allowance);
    } catch {
      setAds([]);
    }
  }, []);

  useEffect(() => {
    if (ready) {
      void load();
    }
  }, [ready, load]);

  const act = async (path: string, method: string) => {
    try {
      await apiJson(path, { method });
      await load();
    } catch (caught) {
      setMessage(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (ads === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle action={<Link href={`/${locale}/my/ads/new`} className="text-sm text-accent-strong">{t.createAd}</Link>}>
        {t.myAds}
      </SectionTitle>

      {allowance === null ? null : (
        <p data-testid="allowance" className="text-sm text-muted">
          {t.allowance}: {t.remaining} {String(allowance.remaining ?? 0)} / {String(allowance.quota ?? allowance.ads_count ?? 0)}
        </p>
      )}

      {message === null ? null : <p className="text-sm text-red-600">{message}</p>}

      {ads.length === 0 ? (
        <EmptyState action={<Link href={`/${locale}/my/ads/new`} className="text-sm text-accent-strong">{t.createAd}</Link>}>
          {t.noAds}
        </EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {ads.map((ad) => (
            <li key={ad.id}>
              <Card className="flex flex-col gap-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="font-semibold text-ink">{localized(ad.title, locale) || (ad.draft ? localized(ad.draft.title, locale) : '') || `#${ad.id}`}</p>
                    <p className="text-xs text-muted">
                      {formatDate(ad.published_at, locale)}
                      {ad.has_pending_edit ? ` · ${t.waitingApproval}` : ''}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <StatusBadge status={ad.status} locale={locale} />
                    <Badge tone={ad.funding === 'package' ? 'ink' : 'neutral'}>
                      {ad.funding === 'package' ? t.package : t.free}
                    </Badge>
                  </div>
                </div>

                {ad.rejection_reason === null ? null : (
                  <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">
                    {t.rejectionReason}: {ad.rejection_reason}
                  </p>
                )}

                {ad.suspension_reason === null ? null : (
                  <p className="rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    {t.suspensionReason}: {ad.suspension_reason}
                    <span className="mt-1 block text-xs">{t.suspensionHelp}</span>
                  </p>
                )}

                <div className="flex flex-wrap items-center gap-2">
                  {ad.funding !== 'package' && ad.status === 'live' ? (
                    <Link href={`/${locale}/packages`} className="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3 py-1.5 text-sm font-semibold text-accent-strong hover:bg-accent/20">
                      <Icon name="rocket" className="h-4 w-4" />
                      {t.boostAd}
                    </Link>
                  ) : null}
                  <Link href={`/${locale}/my/ads/${ad.id}/edit`} className="rounded-full border border-line px-3 py-1.5 text-sm font-medium">
                    {t.edit}
                  </Link>

                  {ad.status === 'live' ? (
                    <Button tone="secondary" onClick={() => void act(`/my/ads/${ad.id}/pause`, 'POST')}>
                      {t.pause}
                    </Button>
                  ) : null}

                  {ad.status === 'paused' ? (
                    <Button tone="secondary" onClick={() => void act(`/my/ads/${ad.id}/resume`, 'POST')}>
                      {t.resume}
                    </Button>
                  ) : null}

                  {ad.funding !== 'package' && (ad.status === 'live' || ad.status === 'paused') ? (
                    <Confirm
                      label={t.moveToPackage}
                      title={`${t.moveToPackage}؟`}
                      confirmLabel={t.moveToPackage}
                      tone="secondary"
                      cancelLabel={t.cancel}
                      onConfirm={() => act(`/my/ads/${ad.id}/package`, 'POST')}
                    >
                      {t.moveToPackageNote}
                    </Confirm>
                  ) : null}

                  {ad.status === 'expired' ? (
                    <Button tone="secondary" onClick={() => void act(`/my/ads/${ad.id}/free`, 'POST')}>
                      {t.moveToFree}
                    </Button>
                  ) : null}

                  {ad.status === 'live' ? null : (
                  <Confirm
                    label={t.delete}
                    title={`${t.delete}؟`}
                    confirmLabel={t.delete}
                    tone="danger"
                    cancelLabel={t.cancel}
                    onConfirm={() => act(`/my/ads/${ad.id}`, 'DELETE')}
                  >
                    {localized(ad.title, locale) || (ad.draft ? localized(ad.draft.title, locale) : '')}
                  </Confirm>
                  )}

                  <Link href={`/${locale}/ads/${ad.address}`} className="text-sm text-accent-strong">
                    {t.viewAd}
                  </Link>
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
