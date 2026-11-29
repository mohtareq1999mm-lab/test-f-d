import Link from 'next/link';
import { dictionary, type Locale } from '@/lib/i18n';

export default function Footer({ locale }: { locale: Locale }) {
  const t = dictionary(locale);

  return (
    <footer className="mt-10 border-t border-line bg-card">
      <div className="mx-auto flex w-full max-w-6xl flex-col gap-4 px-4 py-8 text-sm text-muted sm:flex-row sm:items-center sm:justify-between">
        <div className="flex items-center gap-3">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/brand/logo-light.svg" alt={t.brand} className="h-8 w-auto" />
          <p>{t.footerNote}</p>
        </div>

        <nav className="flex flex-wrap items-center gap-4">
          <Link href={`/${locale}/pages/about`}>{t.about}</Link>
          <Link href={`/${locale}/pages/terms`}>{t.terms}</Link>
          <Link href={`/${locale}/pages/privacy`}>{t.privacy}</Link>
          <Link href={`/${locale}/packages`}>{t.packages}</Link>
        </nav>
      </div>
    </footer>
  );
}
