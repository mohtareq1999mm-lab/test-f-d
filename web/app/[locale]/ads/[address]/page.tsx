import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import AdCardTile from '@/components/AdCardTile';
import AdGallery from '@/components/AdGallery';
import ContactBox from '@/components/ContactBox';
import FieldValue, { fieldLabel } from '@/components/FieldValue';
import RatingBox from '@/components/RatingBox';
import SellerCard from '@/components/SellerCard';
import ShareButton from '@/components/ShareButton';
import ReviewForm from '@/components/ReviewForm';
import Icon from '@/components/Icon';
import { Card, SectionTitle } from '@/components/ui';
import { getJsonOrNull } from '@/lib/api';
import { formatDate, formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdPage, Review } from '@/lib/types';

export const dynamic = 'force-dynamic';

async function ad(locale: Locale, address: string): Promise<AdPage | null> {
  const body = await getJsonOrNull<{ data: AdPage }>(`/ads/${address}`, locale);

  return body?.data ?? null;
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ locale: Locale; address: string }>;
}): Promise<Metadata> {
  const { locale, address } = await params;
  const found = await ad(locale, address);

  if (found === null) {
    return { title: '404 · 4-DEAL' };
  }

  const title = localized(found.meta.title, locale);
  const description = localized(found.meta.description, locale);
  const images = found.media.images.length > 0 ? [found.media.images[0].url] : ['/brand/og.png'];

  return {
    title,
    description,
    openGraph: { title, description, images, type: 'article' },
    alternates: {
      canonical: `/${locale}/ads/${found.address}`,
      languages: { ar: `/ar/ads/${found.address}`, en: `/en/ads/${found.address}` },
    },
  };
}

export default async function AdPageView({
  params,
}: {
  params: Promise<{ locale: Locale; address: string }>;
}) {
  const { locale, address } = await params;
  const found = await ad(locale, address);

  if (found === null) {
    notFound();
  }

  const t = dictionary(locale);
  const title = localized(found.title, locale);
  const description = localized(found.description, locale);
  const location = localized(found.location?.name, locale);
  const price = formatPrice(found.price, locale);

  const reviews = await getJsonOrNull<{ data: Review[] }>(`/ads/${found.id}/reviews`, locale);

  const jsonLd = {
    '@context': 'https://schema.org',
    '@type': 'Product',
    name: title,
    description,
    image: found.media.images.map((image) => image.url),
    offers: found.price === null ? undefined : { '@type': 'Offer', price: found.price, priceCurrency: 'EGP' },
  };

  return (
    <article className="flex flex-col gap-8">
      <script type="application/ld+json" dangerouslySetInnerHTML={{ __html: JSON.stringify(jsonLd) }} />

      <nav className="flex flex-wrap items-center gap-2 text-sm text-muted [&_a:hover]:text-accent-strong">
        <Link href={`/${locale}`}>{t.home}</Link>
        <span>/</span>
        {found.category === null ? null : (
          <Link href={`/${locale}/search?category_id=${found.category.id}`}>
            {localized(found.category.name, locale)}
          </Link>
        )}
      </nav>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-[2fr_1fr]">
        <div className="flex flex-col gap-6">
          <AdGallery images={found.media.images} title={title} locale={locale} />

          <div className="flex flex-col gap-4 rounded-3xl border border-line/70 bg-card p-6 shadow-(--shadow-soft)">
            <h1 className="text-2xl font-bold leading-snug text-ink sm:text-3xl">{title}</h1>
            <div className="flex flex-wrap items-center gap-2 text-sm text-body">
              {location === '' ? null : (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-surface px-3 py-1.5">
                  <Icon name="pin" className="h-4 w-4 text-accent-strong" />
                  {location}
                </span>
              )}
              {found.published_at === null ? null : (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-surface px-3 py-1.5">
                  <Icon name="clock" className="h-4 w-4 text-accent-strong" />
                  {t.posted} {formatDate(found.published_at, locale)}
                </span>
              )}
              {found.rating.ad.count === 0 ? null : (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-accent-soft px-3 py-1.5 font-semibold text-accent-strong">
                  ★ {found.rating.ad.average.toFixed(1)} · {found.rating.ad.count} {t.reviews}
                </span>
              )}
            </div>

            {description === '' ? null : (
              <p className="whitespace-pre-line border-t border-line/70 pt-4 leading-8 text-body">{description}</p>
            )}

            {found.media.video_link === null ? null : (
              <a
                href={found.media.video_link}
                target="_blank"
                rel="noopener noreferrer"
                className="text-sm text-accent-strong underline"
              >
                {t.video}
              </a>
            )}
          </div>

          {found.fields.length === 0 ? null : (
            <dl className="grid grid-cols-1 gap-x-8 gap-y-3 rounded-3xl border border-line/70 bg-card p-6 shadow-(--shadow-soft) sm:grid-cols-2">
              {found.fields.map((field) => (
                <div
                  key={field.field_id}
                  className="flex items-baseline justify-between gap-3 border-b border-line/60 pb-2"
                >
                  <dt className="text-sm text-muted">{fieldLabel(field, locale)}</dt>
                  <dd className="text-end font-medium text-ink">
                    <FieldValue field={field} locale={locale} />
                  </dd>
                </div>
              ))}
            </dl>
          )}

          <section>
            <SectionTitle as="h2">{t.reviews}</SectionTitle>
            {reviews === null || reviews.data.length === 0 ? (
              <p className="text-sm text-muted">{t.reviewsEmpty}</p>
            ) : (
              <ul className="flex flex-col gap-3">
                {reviews.data.map((review) => (
                  <li key={review.id}>
                    <Card>
                      <div className="flex items-center justify-between gap-3">
                        <span className="font-semibold text-ink">{review.author ?? t.owner}</span>
                        <span className="text-accent">{'★'.repeat(review.rating)}</span>
                      </div>
                      {review.comment === null ? null : <p className="mt-1 text-sm text-body">{review.comment}</p>}
                      <p className="mt-1 text-xs text-muted">{formatDate(review.created_at, locale)}</p>
                    </Card>
                  </li>
                ))}
              </ul>
            )}
          </section>

          <ReviewForm adId={found.id} locale={locale} />

          {found.related.length === 0 ? null : (
            <section>
              <SectionTitle as="h2">{t.related}</SectionTitle>
              <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {found.related.map((relatedAd) => (
                  <AdCardTile key={relatedAd.id} ad={relatedAd} locale={locale} />
                ))}
              </div>
            </section>
          )}
        </div>

        <aside className="flex flex-col gap-4 lg:sticky lg:top-40 lg:self-start">
          <div className="rounded-3xl bg-linear-to-br from-ink-deep to-ink p-6 text-white shadow-(--shadow-lift)">
            <p className="text-sm text-white/70">{t.price}</p>
            <p className="mt-1 font-display text-4xl font-bold">{price ?? t.negotiable}</p>
          </div>

          <ShareButton locale={locale} title={title} />

          <RatingBox rating={found.rating} locale={locale} />

          <SellerCard locale={locale} advertiser={found.rating.advertiser} />

          <ContactBox adId={found.id} locale={locale} enabled={found.contact} />

          <Link
            href={`/${locale}/ads/${found.address}/report`}
            className="text-center text-sm text-muted underline underline-offset-4"
          >
            {t.report}
          </Link>
        </aside>
      </div>
    </article>
  );
}
