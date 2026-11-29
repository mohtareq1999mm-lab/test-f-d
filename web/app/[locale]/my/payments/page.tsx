'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, SectionTitle, Spinner, StatusBadge } from '@/components/ui';
import { apiJson, downloadWithAuth } from '@/lib/auth';
import { formatDate, formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { PaymentRequest } from '@/lib/types';

export default function MyPaymentsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const { ready } = useSession();
  const [requests, setRequests] = useState<PaymentRequest[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!ready) {
      return;
    }

    void (async () => {
      try {
        const body = await apiJson<{ data: PaymentRequest[] }>('/my/payment-requests');
        setRequests(body.data);
      } catch {
        setRequests([]);
      }
    })();
  }, [ready]);

  if (requests === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle action={<Link href={`/${locale}/packages`} className="text-sm text-accent-strong">{t.packages}</Link>}>
        {t.paymentRequests}
      </SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {requests.length === 0 ? (
        <EmptyState>{t.noRequests}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {requests.map((request) => (
            <li key={request.id}>
              <Card className="flex flex-col gap-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <p className="font-semibold text-ink">{localized(request.package.name, locale)}</p>
                  <StatusBadge status={request.status} locale={locale} />
                </div>

                <p className="text-sm text-muted">
                  {formatPrice(request.total_amount, locale)} · {formatDate(request.created_at, locale)}
                  {request.coupon_code === null ? '' : ` · ${request.coupon_code}`}
                </p>

                {request.payment_method === null ? null : (
                  <p className="text-xs text-muted">
                    {t.paymentMethod}: {localized(request.payment_method.name, locale)}
                  </p>
                )}

                {request.rejection_reason === null ? null : (
                  <p className="rounded-xl bg-red-50 px-3 py-2 text-sm text-red-700">
                    {t.rejectionReason}: {request.rejection_reason}
                  </p>
                )}

                <div className="flex flex-wrap items-center gap-2">
                  {request.proof === null ? null : (
                    <Button
                      tone="secondary"
                      onClick={() =>
                        void downloadWithAuth(`/my/payment-requests/${request.id}/proof`, request.proof?.file_name ?? 'proof')
                          .catch(() => setError(t.error))
                      }
                    >
                      {t.proofView}
                    </Button>
                  )}

                  {request.status === 'rejected' ? (
                    <Link
                      href={`/${locale}/packages/${request.package.id}/buy`}
                      className="rounded-full bg-accent px-4 py-2 text-sm font-semibold text-white"
                    >
                      {t.buy}
                    </Link>
                  ) : null}
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
