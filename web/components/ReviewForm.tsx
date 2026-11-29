'use client';

import { useState } from 'react';
import { apiJson, jsonBody } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import { Alert, Button, Card, Field, Select, Textarea } from './ui';

export default function ReviewForm({ adId, locale }: { adId: number; locale: Locale }) {
  const t = dictionary(locale);
  const { user, ready } = useSession();
  const [adRating, setAdRating] = useState('5');
  const [advertiserRating, setAdvertiserRating] = useState('');
  const [comment, setComment] = useState('');
  const [done, setDone] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  if (!ready) {
    return null;
  }

  if (user === null) {
    return <p className="text-sm text-muted">{t.signInToReview}</p>;
  }

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);

    try {
      await apiJson(`/ads/${adId}/reviews`, {
        method: 'POST',
        ...jsonBody({
          ad_rating: Number(adRating),
          advertiser_rating: advertiserRating === '' ? null : Number(advertiserRating),
          comment: comment === '' ? null : comment,
        }),
      });

      setDone(true);
      setComment('');
    } catch {
      setError(t.error);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Card>
      <form onSubmit={submit} className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{t.reviewTitle}</h2>

        {done ? <Alert tone="success">{t.reviewSent}</Alert> : null}
        {error === null ? null : <Alert tone="error">{error}</Alert>}

        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <Field label={t.rateAd} htmlFor="ad-rating" required>
            <Select id="ad-rating" value={adRating} onChange={(event) => setAdRating(event.target.value)}>
              {[5, 4, 3, 2, 1].map((value) => (
                <option key={value} value={value}>
                  {value} ★
                </option>
              ))}
            </Select>
          </Field>
          <Field label={t.rateAdvertiser} htmlFor="advertiser-rating">
            <Select
              id="advertiser-rating"
              value={advertiserRating}
              onChange={(event) => setAdvertiserRating(event.target.value)}
            >
              <option value="">—</option>
              {[5, 4, 3, 2, 1].map((value) => (
                <option key={value} value={value}>
                  {value} ★
                </option>
              ))}
            </Select>
          </Field>
        </div>

        <Field label={t.reviewComment} htmlFor="review-comment">
          <Textarea id="review-comment" value={comment} onChange={(event) => setComment(event.target.value)} />
        </Field>

        <div>
          <Button type="submit" disabled={busy}>
            {busy ? t.saving : t.send}
          </Button>
        </div>
      </form>
    </Card>
  );
}
