import { notFound } from 'next/navigation';
import PurchaseForm from '@/components/PurchaseForm';
import { SectionTitle } from '@/components/ui';
import { getJsonOrNull } from '@/lib/api';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Package } from '@/lib/types';

export const dynamic = 'force-dynamic';

export default async function BuyPage({ params }: { params: Promise<{ locale: Locale; id: string }> }) {
  const { locale, id } = await params;
  const t = dictionary(locale);
  const body = await getJsonOrNull<{ data: Package[] }>('/packages', locale);

  if (body === null) {
    notFound();
  }

  const item = body.data.find((candidate) => String(candidate.id) === id);

  if (item === undefined) {
    notFound();
  }

  return (
    <div className="mx-auto flex max-w-2xl flex-col gap-4">
      <SectionTitle>{localized(item.name, locale)}</SectionTitle>
      <p className="text-sm text-muted">{t.buy}</p>
      <PurchaseForm locale={locale} item={item} />
    </div>
  );
}
