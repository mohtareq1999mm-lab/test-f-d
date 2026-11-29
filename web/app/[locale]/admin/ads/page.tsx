'use client';

import Link from 'next/link';
import { useSearchParams } from 'next/navigation';
import { Suspense, useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, SectionTitle, Select, Spinner, StatusBadge, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdminAd, Category, Paginated } from '@/lib/types';

function AdminAdsScreen({ locale }: { locale: Locale }) {
  const t = dictionary(locale);
  const params = useSearchParams();
  const [status, setStatus] = useState(params.get('status') ?? 'pending');
  const [pendingEdits, setPendingEdits] = useState(params.get('pending_edits') === '1');
  const [ads, setAds] = useState<AdminAd[] | null>(null);
  const [categories, setCategories] = useState<Category[]>([]);
  const [reason, setReason] = useState<Record<number, string>>({});
  const [categoryChoice, setCategoryChoice] = useState<Record<number, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [done, setDone] = useState(false);

  const load = useCallback(async () => {
    const query = new URLSearchParams();

    if (status !== '') {
      query.set('status', status);
    }

    if (pendingEdits) {
      query.set('pending_edits', '1');
    }

    const response = await apiFetch(`/admin/ads?${query.toString()}`);

    if (!response.ok) {
      setAds([]);

      return;
    }

    const body = (await response.json()) as Paginated<AdminAd>;
    setAds(body.data);
  }, [status, pendingEdits]);

  useEffect(() => {
    void load();
  }, [load]);

  useEffect(() => {
    void (async () => {
      const response = await apiFetch('/categories');

      if (response.ok) {
        const body = (await response.json()) as { data: Category[] };
        setCategories(body.data);
      }
    })();
  }, []);

  const act = async (path: string, body?: unknown, method: 'POST' | 'PATCH' = 'POST') => {
    setBusy(true);
    setError(null);
    setDone(false);

    try {
      await apiJson(path, { method, ...(body === undefined ? {} : jsonBody(body)) });
      await load();
      setDone(true);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  if (ads === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.reviewQueue}</SectionTitle>

      <div className="flex flex-wrap items-end gap-3">
        <Field label={t.filterStatus} htmlFor="status">
          <Select id="status" value={status} onChange={(event) => setStatus(event.target.value)} className="w-44">
            <option value="">{t.all}</option>
            {['pending', 'live', 'paused', 'rejected', 'expired', 'suspended'].map((value) => (
              <option key={value} value={value}>
                {(t as Record<string, string>)[value] ?? value}
              </option>
            ))}
          </Select>
        </Field>

        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={pendingEdits} onChange={(event) => setPendingEdits(event.target.checked)} />
          {t.waitingApproval}
        </label>
      </div>

      {error === null ? null : <Alert tone="error">{error}</Alert>}
      {done ? <Alert tone="success">{t.saved}</Alert> : null}

      {ads.length === 0 ? (
        <EmptyState>{t.noAds}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {ads.map((ad) => (
            <li key={ad.id}>
              <Card className="flex flex-col gap-3">
                <div className="flex flex-wrap items-start justify-between gap-2">
                  <div>
                    <p className="font-semibold text-ink">{localized(ad.title, locale) || `#${ad.id}`}</p>
                    <p className="text-xs text-muted">
                      {ad.owner === null ? '' : `${ad.owner.name ?? ''} · ${ad.owner.mobile ?? ''}`}
                      {ad.category === null ? '' : ` · ${localized(ad.category.name, locale)}`}
                    </p>
                    {ad.pending_edit === null ? null : (
                      <p className="mt-1 text-xs text-accent-strong">
                        {t.waitingApproval}: {localized(ad.pending_edit.title, locale)} · {formatDate(ad.pending_edit.submitted_at, locale)}
                      </p>
                    )}
                  </div>
                  <div className="flex items-center gap-2">
                    <StatusBadge status={ad.status} locale={locale} />
                    <Badge tone={ad.funding === 'package' ? 'ink' : 'neutral'}>
                      {ad.funding === 'package' ? t.package : t.free}
                    </Badge>
                  </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                  <Link href={`/${locale}/ads/${ad.address}`} className="text-sm text-accent-strong">
                    {t.viewAd}
                  </Link>

                  {ad.status === 'pending' || ad.pending_edit !== null ? (
                    <Button disabled={busy} onClick={() => void act(`/admin/ads/${ad.id}/approve`)}>
                      {t.approve}
                    </Button>
                  ) : null}

                  {ad.status === 'suspended' ? (
                    <Button tone="secondary" disabled={busy} onClick={() => void act(`/admin/ads/${ad.id}/reinstate`)}>
                      {t.reinstate}
                    </Button>
                  ) : null}
                </div>

                <div className="flex flex-wrap items-end gap-2 border-t border-line pt-3">
                  <Field label={t.rejectReason} htmlFor={`reason-${ad.id}`} className="min-w-56 flex-1">
                    <Textarea
                      rows={1}
                      className="!min-h-0 h-11"
                      id={`reason-${ad.id}`}
                      value={reason[ad.id] ?? ''}
                      onChange={(event) => setReason((current) => ({ ...current, [ad.id]: event.target.value }))}
                    />
                  </Field>

                  <div className="flex gap-2">
                    <Button
                      tone="danger"
                      disabled={busy || (reason[ad.id] ?? '') === ''}
                      onClick={() => void act(`/admin/ads/${ad.id}/reject`, { reason: reason[ad.id] })}
                    >
                      {t.reject}
                    </Button>

                    <Button
                      tone="secondary"
                      disabled={busy || (reason[ad.id] ?? '') === ''}
                      onClick={() => void act(`/admin/ads/${ad.id}/suspend`, { reason: reason[ad.id] })}
                    >
                      {t.suspend}
                    </Button>
                  </div>
                </div>

                <div className="flex flex-wrap items-end gap-2">
                  <Field label={t.moveToCategory} htmlFor={`category-${ad.id}`}>
                    <Select
                      id={`category-${ad.id}`}
                      value={categoryChoice[ad.id] ?? ''}
                      onChange={(event) => setCategoryChoice((current) => ({ ...current, [ad.id]: event.target.value }))}
                      className="w-56"
                    >
                      <option value="">—</option>
                      {categories.map((category) => (
                        <option key={category.id} value={category.id}>
                          {localized(category.name, locale)}
                        </option>
                      ))}
                    </Select>
                  </Field>
                  <Button
                    tone="secondary"
                    disabled={busy || (categoryChoice[ad.id] ?? '') === ''}
                    onClick={() => void act(`/admin/ads/${ad.id}/category`, { category_id: Number(categoryChoice[ad.id]) }, 'PATCH')}
                  >
                    {t.moveToCategory}
                  </Button>
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

export default function AdminAdsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;

  return (
    <Suspense fallback={<Spinner label={dictionary(locale).loading} />}>
      <AdminAdsScreen locale={locale} />
    </Suspense>
  );
}
