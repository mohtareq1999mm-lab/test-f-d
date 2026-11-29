import type { Metadata } from 'next';
import { notFound } from 'next/navigation';
import { getJsonOrNull } from '@/lib/api';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Page } from '@/lib/types';

export const dynamic = 'force-dynamic';

async function page(slug: string, locale: Locale): Promise<Page | null> {
  const body = await getJsonOrNull<{ data: Page }>(`/pages/${slug}`, locale);

  return body?.data ?? null;
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ locale: Locale; slug: string }>;
}): Promise<Metadata> {
  const { locale, slug } = await params;
  const found = await page(slug, locale);

  return found === null ? { title: '404 · 4-DEAL' } : { title: localized(found.title, locale) };
}

export default async function StaticPage({
  params,
}: {
  params: Promise<{ locale: Locale; slug: string }>;
}) {
  const { locale, slug } = await params;
  const found = await page(slug, locale);

  if (found === null) {
    notFound();
  }

  const t = dictionary(locale);

  return (
    <article className="mx-auto flex max-w-3xl flex-col gap-4">
      <h1 className="text-3xl font-bold text-ink">{localized(found.title, locale)}</h1>
      <p className="whitespace-pre-line leading-8 text-body">{localized(found.body, locale)}</p>
      <p className="text-xs text-muted">
        {t.terms} · {found.updated_at.slice(0, 10)}
      </p>
    </article>
  );
}
