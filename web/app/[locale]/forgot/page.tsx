import { Suspense } from 'react';
import PasswordForms from '@/components/PasswordForms';
import { Spinner } from '@/components/ui';
import { dictionary, type Locale } from '@/lib/i18n';

export default async function ForgotPage({ params }: { params: Promise<{ locale: Locale }> }) {
  const { locale } = await params;

  return (
    <Suspense fallback={<Spinner label={dictionary(locale).loading} />}>
      <PasswordForms locale={locale} mode="forgot" />
    </Suspense>
  );
}
