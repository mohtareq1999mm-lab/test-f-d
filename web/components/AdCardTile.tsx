import Link from 'next/link';
import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdCard } from '@/lib/types';

export default function AdCardTile({ ad, locale }: { ad: AdCard; locale: Locale }) {
  const t = dictionary(locale);
  const price = formatPrice(ad.price, locale);
  const location = localized(ad.location?.name, locale);
  const title = localized(ad.title, locale);

  return (
    <Link
      href={`/${locale}/ads/${ad.address}`}
      className="group flex flex-col overflow-hidden rounded-2xl border border-line bg-card transition hover:border-ink/20"
    >
      <div className="relative aspect-4/3 bg-surface">
        {ad.image === null ? (
          <div className="flex h-full items-center justify-center text-sm text-muted">{t.brand}</div>
        ) : (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={ad.image.url}
            alt={title}
            className="h-full w-full object-cover transition group-hover:scale-[1.02]"
            loading="lazy"
          />
        )}
        {ad.badges.featured ? (
          <span className="absolute start-3 top-3 rounded-full bg-accent px-2.5 py-1 text-xs font-semibold text-white">
            {t.featured}
          </span>
        ) : null}
        {ad.badges.new ? (
          <span className="absolute end-3 top-3 rounded-full bg-ink px-2.5 py-1 text-xs font-semibold text-white">
            {t.isNew}
          </span>
        ) : null}
      </div>

      <div className="flex flex-1 flex-col gap-2 p-4">
        <h3 className="line-clamp-2 font-semibold text-ink">{title}</h3>
        {location === '' ? null : <p className="text-sm text-muted">{location}</p>}
        <div className="mt-auto flex items-center justify-between gap-2 pt-2">
          <span className="font-display text-lg font-bold text-ink">{price ?? t.negotiable}</span>
          {ad.posted_since === null ? null : <span className="text-xs text-muted">{ad.posted_since}</span>}
        </div>
      </div>
    </Link>
  );
}
