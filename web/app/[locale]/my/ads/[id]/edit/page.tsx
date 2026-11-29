'use client';

import { useEffect, useState } from 'react';
import { useParams } from 'next/navigation';
import AdForm from '@/components/AdForm';
import { Alert, SectionTitle, Spinner } from '@/components/ui';
import { apiJson } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { useRequireUser } from '@/lib/session';
import type { MyAdDetail } from '@/lib/types';

export default function EditAdPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const session = useRequireUser(locale);
  const routeParams = useParams<{ id: string }>();
  const [ad, setAd] = useState<MyAdDetail | null>(null);
  const [failed, setFailed] = useState(false);

  useEffect(() => {
    if (!session.ready || session.blocked) {
      return;
    }

    void (async () => {
      try {
        const body = await apiJson<{ data: MyAdDetail }>(`/my/ads/${routeParams.id}`);
        setAd(body.data);
      } catch {
        setFailed(true);
      }
    })();
  }, [session.ready, session.blocked, routeParams.id]);

  if (failed) {
    return <Alert tone="error">{t.error}</Alert>;
  }

  if (ad === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.edit}</SectionTitle>
      {ad.rejection_reason === null ? null : (
        <Alert tone="error">
          {t.rejectionReason}: {ad.rejection_reason}
        </Alert>
      )}
      <AdForm locale={locale} ad={ad} />
    </div>
  );
}
