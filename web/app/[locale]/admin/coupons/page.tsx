'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner, StatusBadge } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Coupon, CouponBatch, Partner } from '@/lib/types';

export default function AdminCouponsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [batches, setBatches] = useState<CouponBatch[] | null>(null);
  const [partners, setPartners] = useState<Partner[]>([]);
  const [coupons, setCoupons] = useState<Coupon[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  const load = useCallback(async () => {
    const [batchResponse, partnerResponse, couponResponse] = await Promise.all([
      apiFetch('/admin/coupon-batches'),
      apiFetch('/admin/partners'),
      apiFetch('/admin/coupons?status=all'),
    ]);

    if (batchResponse.ok) {
      const body = (await batchResponse.json()) as { data: CouponBatch[] };
      setBatches(body.data);
    } else {
      setBatches([]);
    }

    if (partnerResponse.ok) {
      const body = (await partnerResponse.json()) as { data: Partner[] };
      setPartners(body.data);
    }

    if (couponResponse.ok) {
      const body = (await couponResponse.json()) as { data: Coupon[] };
      setCoupons(body.data);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const create = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    setError(null);
    setMessage(null);
    const data = new FormData(form);

    try {
      await apiJson('/admin/coupon-batches', {
        method: 'POST',
        ...jsonBody({
          partner_id: Number(data.get('partner_id')),
          name: { ar: data.get('name_ar'), en: data.get('name_en') || data.get('name_ar') },
          quantity: Number(data.get('quantity') ?? 1),
          prefix: data.get('prefix'),
          discount_type: data.get('discount_type'),
          discount_value: Number(data.get('discount_value') ?? 0),
          starts_at: data.get('starts_at'),
          ends_at: data.get('ends_at'),
        }),
      });

      form.reset();
      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (batches === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.coupons}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}
      {message === null ? null : <Alert tone="success">{message}</Alert>}

      {batches.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {batches.map((batch) => (
            <li key={batch.id}>
              <Card className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p className="font-semibold text-ink">{localized(batch.name, locale)}</p>
                  <p className="text-xs text-muted">
                    {batch.partner === null ? '' : localized(batch.partner.name, locale)} · {batch.quantity} · {batch.prefix}
                    {' · '}
                    {batch.discount_type === 'percent' ? `${batch.discount_value}%` : batch.discount_value}
                  </p>
                  <p className="text-xs text-muted">
                    {formatDate(batch.starts_at, locale)} → {formatDate(batch.ends_at, locale)}
                  </p>
                </div>
                <Badge>{batch.codes === null ? '' : Object.entries(batch.codes).map(([state, count]) => `${(t as Record<string, string>)[state] ?? state}: ${count}`).join(' · ')}</Badge>
              </Card>
            </li>
          ))}
        </ul>
      )}

      {coupons.length === 0 ? null : (
        <Card>
          <h2 className="mb-2 font-bold text-ink">{t.codes}</h2>
          <ul className="flex flex-col gap-1 text-sm">
            {coupons.slice(0, 20).map((coupon) => (
              <li key={coupon.id} className="flex items-center justify-between gap-2">
                <span className="font-mono">{coupon.code}</span>
                <StatusBadge status={coupon.state} locale={locale} />
              </li>
            ))}
          </ul>
        </Card>
      )}

      <Card>
        <form onSubmit={create} className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{t.addBatch}</h2>
          <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <Field label={t.partner} htmlFor="partner_id" required>
              <select id="partner_id" name="partner_id" required className="w-full rounded-xl border border-line px-3 py-2 text-sm">
                <option value="">—</option>
                {partners.map((partner) => (
                  <option key={partner.id} value={partner.id}>
                    {localized(partner.name, locale)}
                  </option>
                ))}
              </select>
            </Field>
            <Field label={`${t.name} (عربي)`} htmlFor="batch_name_ar" required>
              <Input id="batch_name_ar" name="name_ar" required />
            </Field>
            <Field label={`${t.name} (English)`} htmlFor="batch_name_en">
              <Input id="batch_name_en" name="name_en" />
            </Field>
            <Field label={t.quantity} htmlFor="quantity" required>
              <Input id="quantity" name="quantity" type="number" min="1" defaultValue="10" required />
            </Field>
            <Field label={t.prefix} htmlFor="prefix" required hint={t.prefixHint}>
              <Input id="prefix" name="prefix" maxLength={3} required />
            </Field>
            <Field label={t.discountType} htmlFor="discount_type" required>
              <select id="discount_type" name="discount_type" required className="w-full rounded-xl border border-line px-3 py-2 text-sm">
                <option value="percent">{t.percent}</option>
                <option value="fixed">{t.fixed}</option>
              </select>
            </Field>
            <Field label={t.discountValue} htmlFor="discount_value" required>
              <Input id="discount_value" name="discount_value" type="number" min="0" step="0.01" required />
            </Field>
            <Field label={t.startsAt} htmlFor="starts_at" required>
              <Input id="starts_at" name="starts_at" type="date" required />
            </Field>
            <Field label={t.endsAt} htmlFor="ends_at" required>
              <Input id="ends_at" name="ends_at" type="date" required />
            </Field>
          </div>
          <div>
            <Button type="submit">{t.create}</Button>
          </div>
        </form>
      </Card>
    </div>
  );
}
