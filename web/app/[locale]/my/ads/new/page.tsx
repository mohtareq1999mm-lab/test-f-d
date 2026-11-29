'use client';

import AdForm from '@/components/AdForm';
import { SectionTitle } from '@/components/ui';
import { dictionary, type Locale } from '@/lib/i18n';
import { useRequireUser } from '@/lib/session';
import { Spinner } from '@/components/ui';

export default function NewAdPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const session = useRequireUser(locale);

  if (!session.ready || session.blocked) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.createAd}</SectionTitle>
      <AdForm locale={locale} />
    </div>
  );
}
