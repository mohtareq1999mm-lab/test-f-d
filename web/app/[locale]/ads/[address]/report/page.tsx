import Link from 'next/link';
import { notFound } from 'next/navigation';
import ReportForm from '@/components/ReportForm';
import { getJsonOrNull } from '@/lib/api';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdPage } from '@/lib/types';

export const dynamic = 'force-dynamic';

export default async function ReportPage({
  params,
}: {
  params: Promise<{ locale: Locale; address: string }>;
}) {
  const { locale, address } = await params;
  const t = dictionary(locale);
  const body = await getJsonOrNull<{ data: AdPage }>(`/ads/${address}`, locale);

  if (body === null) {
    notFound();
  }

  return (
    <div className="mx-auto flex max-w-xl flex-col gap-4">
      <Link href={`/${locale}/ads/${body.data.address}`} className="text-sm text-muted">
        ← {localized(body.data.title, locale)}
      </Link>
      <h1 className="text-2xl font-bold text-ink">{t.reportTitle}</h1>
      <ReportForm adId={body.data.id} locale={locale} />
    </div>
  );
}
