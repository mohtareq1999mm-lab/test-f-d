import { Suspense } from 'react';
import LoginForm from '@/components/LoginForm';
import { Spinner } from '@/components/ui';
import { dictionary, type Locale } from '@/lib/i18n';

export default async function LoginPage({ params }: { params: Promise<{ locale: Locale }> }) {
  const { locale } = await params;

  return (
    <Suspense fallback={<Spinner label={dictionary(locale).loading} />}>
      <LoginForm locale={locale} />
    </Suspense>
  );
}
