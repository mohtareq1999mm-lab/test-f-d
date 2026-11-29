'use client';

import Link from 'next/link';
import { usePathname, useParams } from 'next/navigation';
import Icon from '@/components/Icon';
import { Spinner } from '@/components/ui';
import { dictionary, type Locale } from '@/lib/i18n';
import { useRequireUser } from '@/lib/session';

const NAV_ICONS: Record<string, string> = {
  '': 'dashboard', '/ads': 'ads', '/ads/new': 'plus', '/payments': 'card', '/invoices': 'receipt',
  '/notifications': 'bell', '/profile': 'user',
};

export default function MyLayout({ children }: { children: React.ReactNode }) {
  const params = useParams<{ locale: Locale }>();
  const locale = params.locale;
  const t = dictionary(locale);
  const session = useRequireUser(locale);
  const pathname = usePathname();

  if (!session.ready || session.blocked) {
    return <Spinner label={t.loading} />;
  }

  const links: Array<[string, string]> = [
    [`/${locale}/my`, t.dashboard],
    [`/${locale}/my/ads`, t.myAds],
    [`/${locale}/my/ads/new`, t.createAd],
    [`/${locale}/my/payments`, t.payments],
    [`/${locale}/my/invoices`, t.invoices],
    [`/${locale}/my/notifications`, t.notifications],
    [`/${locale}/my/profile`, t.profile],
    [`/${locale}/packages`, t.packages],
  ];

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-[220px_1fr]">
      <aside className="lg:sticky lg:top-40 lg:self-start">
        <nav className="flex flex-row gap-1 overflow-x-auto rounded-3xl border border-line/70 bg-card p-2 shadow-(--shadow-soft) lg:flex-col">
          {links.map(([href, label]) => (
            <Link
              key={href}
              href={href}
              className={`flex items-center gap-2 whitespace-nowrap rounded-2xl px-4 py-2.5 text-sm font-semibold transition ${
                pathname === href ? 'bg-accent text-white shadow-(--shadow-cta)' : 'text-ink hover:bg-surface'
              }`}
            >
              <Icon name={href.endsWith('/packages') ? 'package' : (NAV_ICONS[href.replace(`/${locale}/my`, '')] ?? 'grid')} className="h-4.5 w-4.5" />
              {label}
            </Link>
          ))}
        </nav>
      </aside>

      <section>{children}</section>
    </div>
  );
}
