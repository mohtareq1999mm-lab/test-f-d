'use client';

import { useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, SectionTitle, Spinner } from '@/components/ui';
import { apiJson, DownloadError, downloadWithAuth } from '@/lib/auth';
import { formatDate, formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Invoice } from '@/lib/types';

export default function InvoicesPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const { ready } = useSession();
  const [invoices, setInvoices] = useState<Invoice[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!ready) {
      return;
    }

    void (async () => {
      try {
        const body = await apiJson<{ data: Invoice[] }>('/my/invoices');
        setInvoices(body.data);
      } catch {
        setInvoices([]);
      }
    })();
  }, [ready]);

  if (invoices === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.invoices}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {invoices.length === 0 ? (
        <EmptyState>{t.noInvoice}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {invoices.map((invoice) => (
            <li key={invoice.id}>
              <Card className="flex flex-wrap items-center justify-between gap-3">
                <div>
                  <p className="font-semibold text-ink">{invoice.number}</p>
                  <p className="text-xs text-muted">
                    {localized(invoice.package_name, locale)} · {formatDate(invoice.issued_at, locale)}
                  </p>
                </div>
                <p className="font-display font-bold text-ink">{formatPrice(invoice.total_amount, locale)}</p>
                {invoice.pdf === null ? null : (
                  <Button
                    tone="secondary"
                    onClick={() =>
                      void downloadWithAuth(`/my/invoices/${invoice.id}/pdf`, `${invoice.number}.pdf`).catch((caught) =>
                        setError(caught instanceof DownloadError && caught.status === 404 ? t.invoiceMissing : t.error),
                      )
                    }
                  >
                    {t.downloadPdf}
                  </Button>
                )}
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
