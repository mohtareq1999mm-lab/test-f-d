import Link from 'next/link';
import Icon from '@/components/Icon';
import { dictionary, type Locale } from '@/lib/i18n';

export default function Footer({ locale }: { locale: Locale }) {
  const t = dictionary(locale);
  const links: Array<[string, string]> = [
    [`/${locale}/pages/about`, t.about],
    [`/${locale}/pages/help`, t.helpCenter],
    [`/${locale}/pages/safety`, t.safetyTips],
    [`/${locale}/pages/terms`, t.terms],
    [`/${locale}/pages/privacy`, t.privacy],
    [`/${locale}/packages`, t.packages],
  ];

  return (
    <footer className="mt-16 bg-ink-deep text-white/80 max-md:pb-20">
      <div className="mx-auto grid w-full max-w-6xl gap-8 px-4 py-12 md:grid-cols-[1.4fr_1fr_1fr]">
        <div className="flex flex-col gap-4">
          <span className="self-start">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/brand/logo-dark.svg" alt={t.brand} className="h-9 w-auto" />
          </span>
          <p className="max-w-sm text-sm leading-7">{t.footerNote}</p>
          <Link
            href={`/${locale}/my/ads/new`}
            className="inline-flex items-center gap-2 self-start rounded-full bg-accent px-5 py-2.5 text-sm font-bold text-white transition hover:bg-accent-strong"
          >
            <Icon name="plus" className="h-5 w-5" />
            {t.createAd}
          </Link>
        </div>

        <nav className="flex flex-col gap-3 text-sm" aria-label={t.brand}>
          {links.map(([href, label]) => (
            <Link key={href} href={href} className="w-fit transition hover:text-accent">
              {label}
            </Link>
          ))}
        </nav>

        <ul className="flex flex-col gap-3 text-sm">
          {[
            ['shield', t.footerTrustSafe],
            ['handshake', t.footerTrustDirect],
            ['tag', t.footerTrustFree],
          ].map(([icon, label]) => (
            <li key={icon} className="flex items-center gap-3">
              <span className="flex h-9 w-9 items-center justify-center rounded-full bg-white/10 text-accent">
                <Icon name={icon} className="h-5 w-5" />
              </span>
              {label}
            </li>
          ))}
        </ul>
      </div>
      <div className="border-t border-white/10 py-4 text-center text-xs text-white/50">© 4-DEAL</div>
    </footer>
  );
}
