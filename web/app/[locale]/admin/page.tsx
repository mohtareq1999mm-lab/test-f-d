'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { Card, SectionTitle, Spinner } from '@/components/ui';
import { apiJson } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import type { AdminDashboard } from '@/lib/types';

export default function AdminDashboardPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [data, setData] = useState<AdminDashboard | null>(null);

  useEffect(() => {
    void (async () => {
      try {
        const body = await apiJson<{ data: AdminDashboard }>('/admin/dashboard');
        setData(body.data);
      } catch {
        setData(null);
      }
    })();
  }, []);

  if (data === null) {
    return <Spinner label={t.loading} />;
  }

  const cards: Array<[string, number, string]> = [
    [t.pending, data.ads.pending, `/${locale}/admin/ads?status=pending`],
    [t.waitingApproval, data.ads.pending_edits, `/${locale}/admin/ads?pending_edits=1`],
    [t.reports, data.reports.open, `/${locale}/admin/reports`],
    [t.reviews, data.reviews.pending, `/${locale}/admin/reviews`],
    [t.paymentRequests, data.payments.pending, `/${locale}/admin/payments`],
    [t.users, data.users.total, `/${locale}/admin/users`],
    [t.live, data.ads.live, `/${locale}/admin/ads?status=live`],
    [t.expired, data.ads.expired, `/${locale}/admin/ads?status=expired`],
    [t.subscriptions, data.subscriptions.active, `/${locale}/admin/users`],
  ];

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.adminDashboard}</SectionTitle>

      <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
        {cards.map(([label, value, href]) => (
          <Link key={label} href={href}>
            <Card className="h-full transition hover:-translate-y-0.5 hover:shadow-(--shadow-lift)">
              <p className="text-sm text-muted">{label}</p>
              <p className="mt-1 font-display text-3xl font-bold text-ink">{value}</p>
            </Card>
          </Link>
        ))}
      </div>
    </div>
  );
}
