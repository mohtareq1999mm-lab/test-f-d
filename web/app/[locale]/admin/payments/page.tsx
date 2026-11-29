'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, Field, SectionTitle, Spinner, StatusBadge, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, downloadWithAuth, jsonBody } from '@/lib/auth';
import { formatDate, formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Paginated, PaymentRequest } from '@/lib/types';

export default function AdminPaymentsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [requests, setRequests] = useState<PaymentRequest[] | null>(null);
  const [reasons, setReasons] = useState<Record<number, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/payment-requests?status=pending');

    if (!response.ok) {
      setRequests([]);

      return;
    }

    const body = (await response.json()) as Paginated<PaymentRequest>;
    setRequests(body.data);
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

  if (requests === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.paymentRequests}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {requests.length === 0 ? (
        <EmptyState>{t.noRequests}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {requests.map((request) => (
            <li key={request.id}>
              <Card className="flex flex-col gap-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="font-semibold text-ink">{localized(request.package.name, locale)}</p>
                    <p className="text-xs text-muted">
                      {request.user === undefined || request.user === null ? '' : `${request.user.name ?? ''} · ${request.user.email ?? ''}`}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <span className="font-bold text-ink">{formatPrice(request.total_amount, locale)}</span>
                    <StatusBadge status={request.status} locale={locale} />
                  </div>
                </div>

                <p className="text-xs text-muted">
                  {formatDate(request.created_at, locale)}
                  {request.coupon_code === null ? '' : ` · ${request.coupon_code}`}
                  {request.payment_method === null ? '' : ` · ${localized(request.payment_method.name, locale)}`}
                </p>

                {request.note === null ? null : <p className="text-sm text-body">{request.note}</p>}

                <div className="flex flex-wrap items-center gap-2">
                  {request.proof === null ? null : (
                    <Button
                      tone="secondary"
                      onClick={() =>
                        void downloadWithAuth(`/admin/payment-requests/${request.id}/proof`, request.proof?.file_name ?? 'proof')
                          .catch(() => setError(t.error))
                      }
                    >
                      {t.proofView}
                    </Button>
                  )}
                  <Button disabled={busy} onClick={() => void act(`/admin/payment-requests/${request.id}/approve`, {})}>
                    {t.approve}
                  </Button>
                </div>

                <Field label={t.rejectReason} htmlFor={`reason-${request.id}`}>
                  <Textarea
                    id={`reason-${request.id}`}
                    value={reasons[request.id] ?? ''}
                    onChange={(event) => setReasons((current) => ({ ...current, [request.id]: event.target.value }))}
                  />
                </Field>

                <Button
                  tone="danger"
                  disabled={busy || (reasons[request.id] ?? '') === ''}
                  onClick={() => void act(`/admin/payment-requests/${request.id}/reject`, { reason: reasons[request.id] })}
                >
                  {t.reject}
                </Button>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
