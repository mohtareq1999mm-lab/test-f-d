import Icon from '@/components/Icon';
import Link from 'next/link';
import { dictionary, type Locale } from '@/lib/i18n';
import { Card } from './ui';

/** The seller at a glance: how buyers rated them, and a safety reminder. */
export default function SellerCard({
  locale,
  advertiser,
}: {
  locale: Locale;
  advertiser: { average: number } | null;
}) {
  const t = dictionary(locale);

  return (
    <Card className="flex flex-col gap-3">
      <div className="flex items-center gap-3">
        <span className="flex h-12 w-12 items-center justify-center rounded-full bg-ink text-white">
          <Icon name="user" className="h-6 w-6" />
        </span>
        <div>
          <p className="font-bold text-ink">{t.owner}</p>
          {advertiser === null ? null : (
            <p className="text-sm text-accent-strong">★ {advertiser.average.toFixed(1)}</p>
          )}
        </div>
      </div>
      <p className="flex gap-2 rounded-2xl bg-accent-soft p-3 text-xs leading-6 text-body">
        <Icon name="shield" className="h-5 w-5 shrink-0 text-accent-strong" />
        {t.sellerSafety}
      </p>
      <Link href={`/${locale}/pages/safety`} className="text-sm text-accent-strong underline underline-offset-4">
        {t.safetyTips}
      </Link>
    </Card>
  );
}
