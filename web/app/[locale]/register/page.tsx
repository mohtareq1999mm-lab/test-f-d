import RegisterForm from '@/components/RegisterForm';
import type { Locale } from '@/lib/i18n';

export default async function RegisterPage({ params }: { params: Promise<{ locale: Locale }> }) {
  const { locale } = await params;

  return <RegisterForm locale={locale} />;
}
