'use client';

import Link from 'next/link';
import { usePathname } from 'next/navigation';
import Icon from '@/components/Icon';
import { dictionary, type Locale } from '@/lib/i18n';

/** The key places on a phone, one tap away. Hidden from the tablet size up. */
export default function MobileTabBar({ locale }: { locale: Locale }) {
  const t = dictionary(locale);
  const pathname = usePathname() ?? '';
  const tabs: Array<[string, string, string]> = [
    [`/${locale}`, 'home', t.home],
    [`/${locale}/search`, 'search', t.search],
    [`/${locale}/my/ads/new`, 'plus', t.createAd],
    [`/${locale}/my/ads`, 'ads', t.myAds],
    [`/${locale}/my`, 'user', t.myAccount],
  ];

  return (
    <nav
      aria-label={t.brand}
      className="fixed inset-x-0 bottom-0 z-40 grid grid-cols-5 border-t border-line bg-card/95 px-1 pb-[env(safe-area-inset-bottom)] shadow-(--shadow-lift) backdrop-blur md:hidden"
    >
      {tabs.map(([href, icon, label]) => {
        const active = href === `/${locale}` ? pathname === href : pathname === href || pathname.startsWith(`${href}/`);
        const sell = icon === 'plus';

        return (
          <Link
            key={href}
            href={href}
            aria-current={active ? 'page' : undefined}
            className={`flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold ${active ? 'text-accent-strong' : 'text-body'}`}
          >
            <span
              className={
                sell
                  ? '-mt-6 flex h-12 w-12 items-center justify-center rounded-full bg-accent text-white shadow-(--shadow-cta) ring-4 ring-card'
                  : 'flex h-7 items-center'
              }
            >
              <Icon name={icon} className={sell ? 'h-6 w-6' : 'h-6 w-6'} />
            </span>
            {label}
          </Link>
        );
      })}
    </nav>
  );
}
