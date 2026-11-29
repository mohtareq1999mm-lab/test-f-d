'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { Alert, Button, Card, Field, Input, Select, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { useRequireUser } from '@/lib/session';
import type { Package, PaymentMethod } from '@/lib/types';

type Preview = { code: string; price: string; discount: string; total: string };

/**
 * Buying a package: pick the method the admin enabled, apply a coupon if the
 * user has one, attach the proof and send the request. A coupon that brings
 * the total to zero removes the proof step.
 */
export default function PurchaseForm({ locale, item }: { locale: Locale; item: Package }) {
  const t = dictionary(locale);
  const router = useRouter();
  const session = useRequireUser(locale);

  const [methods, setMethods] = useState<PaymentMethod[]>([]);
  const [methodId, setMethodId] = useState('');
  const [coupon, setCoupon] = useState('');
  const [preview, setPreview] = useState<Preview | null>(null);
  const [note, setNote] = useState('');
  const [proof, setProof] = useState<File | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [couponError, setCouponError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    void (async () => {
      const response = await apiFetch('/payment-methods');

      if (!response.ok) {
        return;
      }

      const body = (await response.json()) as { data: PaymentMethod[] };
      const enabled = body.data.filter((method) => method.is_enabled);
      setMethods(enabled);
      setMethodId(enabled[0] === undefined ? '' : String(enabled[0].id));
    })();
  }, []);

  const selected = methods.find((method) => String(method.id) === methodId) ?? null;
  const total = preview?.total ?? item.price;
  const free = Number(total) === 0;

  const applyCoupon = async () => {
    setCouponError(null);

    try {
      const body = await apiJson<{ data: Preview }>('/my/coupons/preview', {
        method: 'POST',
        ...jsonBody({ package_id: item.id, coupon_code: coupon }),
      });

      setPreview(body.data);
    } catch (caught) {
      setPreview(null);
      setCouponError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);

    const body = new FormData();
    body.set('package_id', String(item.id));
    body.set('payment_method_id', methodId);
    body.set('coupon_code', preview === null ? '' : preview.code);
    body.set('note', note);

    if (!free && proof !== null) {
      body.set('proof', proof);
    }

    try {
      const response = await apiFetch('/my/payment-requests', { method: 'POST', body });

      if (!response.ok) {
        const failure = await response.json().catch(() => ({}));
        setError((failure as { message?: string }).message ?? t.error);

        return;
      }

      router.push(`/${locale}/my/payments`);
      router.refresh();
    } catch {
      setError(t.error);
    } finally {
      setBusy(false);
    }
  };

  if (!session.ready || session.blocked) {
    return null;
  }

  if (methods.length === 0) {
    return <Alert tone="info">{t.noPaymentMethods}</Alert>;
  }

  return (
    <form onSubmit={submit} className="flex flex-col gap-4">
      {error === null ? null : <Alert tone="error">{error}</Alert>}

      <Card className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{t.orderSummary}</h2>
        <div className="flex items-center justify-between text-sm">
          <span>{localized(item.name, locale)}</span>
          <span>{formatPrice(item.price, locale)}</span>
        </div>
        {preview === null ? null : (
          <div className="flex items-center justify-between text-sm text-green-700">
            <span>
              {t.discount} · {preview.code}
            </span>
            <span>-{formatPrice(preview.discount, locale)}</span>
          </div>
        )}
        <div className="flex items-center justify-between border-t border-line pt-2 font-bold text-ink">
          <span>{t.total}</span>
          <span>{formatPrice(total, locale)}</span>
        </div>
      </Card>

      <Card className="flex flex-col gap-3">
        <Field label={t.paymentMethod} htmlFor="method" required>
          <Select id="method" value={methodId} onChange={(event) => setMethodId(event.target.value)} required>
            {methods.map((method) => (
              <option key={method.id} value={method.id}>
                {localized(method.name, locale)}
              </option>
            ))}
          </Select>
        </Field>

        {selected === null ? null : (
          <div className="rounded-xl bg-surface p-3 text-sm">
            {localized(selected.instructions, locale) === '' ? null : (
              <p className="whitespace-pre-line text-body">{localized(selected.instructions, locale)}</p>
            )}
            <p className="mt-1 font-mono text-ink">
              {t.accountNumber}: {selected.account_number}
            </p>
          </div>
        )}
      </Card>

      <Card className="flex flex-col gap-3">
        <Field label={t.coupon} htmlFor="coupon" error={couponError ?? undefined}>
          <div className="flex gap-2">
            <Input id="coupon" value={coupon} onChange={(event) => setCoupon(event.target.value)} placeholder={t.couponPlaceholder} />
            <Button tone="secondary" onClick={() => void applyCoupon()} disabled={coupon === ''}>
              {t.applyCoupon}
            </Button>
          </div>
        </Field>

        {free ? null : (
          <Field label={t.proof} htmlFor="proof" required hint={t.uploadProof}>
            <Input
              id="proof"
              type="file"
              accept="image/*,application/pdf"
              onChange={(event) => setProof(event.target.files?.[0] ?? null)}
            />
          </Field>
        )}

        <Field label={t.note} htmlFor="note">
          <Textarea id="note" value={note} onChange={(event) => setNote(event.target.value)} />
        </Field>
      </Card>

      <div>
        <Button type="submit" disabled={busy || (!free && proof === null)}>
          {busy ? t.saving : t.submitRequest}
        </Button>
      </div>
    </form>
  );
}
