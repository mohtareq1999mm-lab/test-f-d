import { dictionary, type Locale } from '@/lib/i18n';
import { Badge, Card } from './ui';

function Stars({ value }: { value: number }) {
  const rounded = Math.round(value);

  return (
    <span className="text-accent" aria-hidden>
      {'★'.repeat(rounded)}
      <span className="text-line">{'★'.repeat(Math.max(0, 5 - rounded))}</span>
    </span>
  );
}

export default function RatingBox({
  rating,
  locale,
}: {
  rating: { ad: { average: number; count: number }; advertiser: { average: number } | null };
  locale: Locale;
}) {
  const t = dictionary(locale);

  return (
    <Card className="flex flex-col gap-2">
      <h2 className="font-bold text-ink">{t.rating}</h2>
      <div className="flex items-center gap-2 text-sm">
        <Stars value={rating.ad.average} />
        <span className="font-semibold text-ink">{rating.ad.average.toFixed(1)}</span>
        <span className="text-muted">
          ({rating.ad.count} {t.reviews})
        </span>
      </div>
      {rating.advertiser === null ? null : (
        <div className="flex items-center gap-2 text-sm text-muted">
          <Badge>{t.owner}</Badge>
          <Stars value={rating.advertiser.average} />
          <span>{rating.advertiser.average.toFixed(1)}</span>
        </div>
      )}
    </Card>
  );
}
