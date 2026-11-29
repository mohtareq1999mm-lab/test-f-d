'use client';

import Link from 'next/link';
import { usePathname, useParams } from 'next/navigation';
import { Spinner } from '@/components/ui';
import { dictionary, type Locale } from '@/lib/i18n';
import { useRequireUser } from '@/lib/session';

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
      <aside>
        <nav className="flex flex-row gap-1 overflow-x-auto rounded-2xl border border-line bg-card p-2 lg:flex-col">
          {links.map(([href, label]) => (
            <Link
              key={href}
              href={href}
              className={`whitespace-nowrap rounded-xl px-3 py-2 text-sm font-medium ${
                pathname === href ? 'bg-ink text-white' : 'text-ink hover:bg-surface'
              }`}
            >
              {label}
            </Link>
          ))}
        </nav>
      </aside>

      <section>{children}</section>
    </div>
  );
}
