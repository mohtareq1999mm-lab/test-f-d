'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, Field, SectionTitle, Spinner, StatusBadge, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, type Locale } from '@/lib/i18n';
import type { Review } from '@/lib/types';

export default function AdminReviewsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [reviews, setReviews] = useState<Review[] | null>(null);
  const [selected, setSelected] = useState<number[]>([]);
  const [reasons, setReasons] = useState<Record<number, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/reviews?status=pending');

    if (!response.ok) {
      setReviews([]);

      return;
    }

    const body = (await response.json()) as { data: Review[] };
    setReviews(body.data);
    setSelected([]);
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const act = async (path: string, body: unknown) => {
    setBusy(true);
    setError(null);

    try {
      await apiJson(path, { method: 'POST', ...jsonBody(body) });
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  if (reviews === null) {
    return <Spinner label={t.loading} />;
  }

  const toggle = (id: number) => {
    setSelected((current) => (current.includes(id) ? current.filter((item) => item !== id) : [...current, id]));
  };

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle
        action={
          selected.length === 0 ? null : (
            <div className="flex gap-2">
              <Button disabled={busy} onClick={() => void act('/admin/reviews/bulk-approve', { ids: selected })}>
                {t.bulkApprove} ({selected.length})
              </Button>
              <Button
                tone="danger"
                disabled={busy}
                onClick={() => void act('/admin/reviews/bulk-reject', { ids: selected })}
              >
                {t.bulkReject} ({selected.length})
              </Button>
            </div>
          )
        }
      >
        {t.reviews}
      </SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {reviews.length === 0 ? (
        <EmptyState>{t.reviewsEmpty}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {reviews.map((review) => (
            <li key={review.id}>
              <Card className="flex flex-col gap-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" checked={selected.includes(review.id)} onChange={() => toggle(review.id)} />
                    {review.author ?? `#${review.id}`}
                  </label>
                  <div className="flex items-center gap-2">
                    <span className="text-accent">{'★'.repeat(review.rating)}</span>
                    <StatusBadge status={review.status} locale={locale} />
                  </div>
                </div>

                {review.comment === null ? null : <p className="text-sm text-body">{review.comment}</p>}
                <p className="text-xs text-muted">{formatDate(review.created_at, locale)}</p>

                <Field label={t.reason} htmlFor={`reason-${review.id}`}>
                  <Textarea
                    id={`reason-${review.id}`}
                    value={reasons[review.id] ?? ''}
                    onChange={(event) => setReasons((current) => ({ ...current, [review.id]: event.target.value }))}
                  />
                </Field>

                <div className="flex gap-2">
                  <Button disabled={busy} onClick={() => void act(`/admin/reviews/${review.id}/approve`, {})}>
                    {t.approve}
                  </Button>
                  <Button
                    tone="danger"
                    disabled={busy}
                    onClick={() => void act(`/admin/reviews/${review.id}/reject`, { reason: reasons[review.id] ?? null })}
                  >
                    {t.reject}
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
