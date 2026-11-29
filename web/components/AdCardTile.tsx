import Link from 'next/link';
import Icon from '@/components/Icon';
import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdCard } from '@/lib/types';

export default function AdCardTile({
  ad,
  locale,
  layout = 'grid',
}: {
  ad: AdCard;
  locale: Locale;
  layout?: 'grid' | 'row';
}) {
  const row = layout === 'row';
  const t = dictionary(locale);
  const price = formatPrice(ad.price, locale);
  const location = localized(ad.location?.name, locale);
  const title = localized(ad.title, locale);

  return (
    <Link
      href={`/${locale}/ads/${ad.address}`}
      className={`group flex ${row ? 'flex-row' : 'flex-col'} overflow-hidden rounded-3xl border bg-card shadow-(--shadow-soft) transition duration-300 hover:-translate-y-1 hover:shadow-(--shadow-lift) ${
        ad.badges.featured ? 'border-accent/60' : 'border-line/70'
      }`}
    >
      <div className={`relative overflow-hidden bg-surface ${row ? 'w-2/5 shrink-0 sm:w-64' : 'aspect-4/3'}`}>
        {ad.image === null ? (
          <div className="flex h-full items-center justify-center text-sm text-muted">{t.brand}</div>
        ) : (
          // eslint-disable-next-line @next/next/no-img-element
          <img
            src={ad.image.url}
            alt={title}
            className="h-full w-full object-cover transition duration-500 group-hover:scale-105"
            loading="lazy"
          />
        )}
        <span
          aria-hidden="true"
          className="absolute inset-x-0 bottom-0 h-16 bg-linear-to-t from-ink-deep/55 to-transparent"
        />
        {ad.badges.featured ? (
          <span className="absolute start-3 top-3 inline-flex items-center gap-1 rounded-full bg-accent px-3 py-1 text-xs font-bold text-white shadow-md">
            <Icon name="star" className="h-3.5 w-3.5" />
            {t.featured}
          </span>
        ) : null}
        {ad.badges.new ? (
          <span className="absolute end-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-ink shadow-md">
            {t.isNew}
          </span>
        ) : null}
        <span className="absolute bottom-3 start-3 rounded-xl bg-white px-3 py-1 font-display text-base font-bold text-ink shadow-md">
          {price ?? t.negotiable}
        </span>
      </div>

      <div className="flex flex-1 flex-col gap-2 p-4">
        <h3 className="line-clamp-2 min-h-[3.2em] font-bold leading-snug text-ink">{title}</h3>
        <div className="mt-auto flex items-center justify-between gap-2 pt-1 text-xs text-muted">
          {location === '' ? <span /> : (
            <span className="inline-flex items-center gap-1">
              <Icon name="pin" className="h-4 w-4" />
              {location}
            </span>
          )}
          {ad.posted_since === null ? null : (
            <span className="inline-flex items-center gap-1">
              <Icon name="clock" className="h-4 w-4" />
              {ad.posted_since}
            </span>
          )}
        </div>
      </div>
    </Link>
  );
}
