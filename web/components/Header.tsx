'use client';

import Link from 'next/link';
import Icon from '@/components/Icon';
import { usePathname } from 'next/navigation';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/auth';
import { dictionary, otherLocale, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Paginated, Notification } from '@/lib/types';

/** The same page in the other language, query string kept. */
function switchedPath(pathname: string, locale: Locale): string {
  const target = otherLocale(locale);
  const rest = pathname.replace(/^\/(ar|en)/, '');

  return `/${target}${rest === '' ? '' : rest}`;
}

export default function Header({ locale }: { locale: Locale }) {
  const t = dictionary(locale);
  const { user, ready, signOut, can } = useSession();
  const pathname = usePathname();
  const [unread, setUnread] = useState(0);

  const [refreshTick, setRefreshTick] = useState(0);

  // The notifications page tells the header when something was read.
  useEffect(() => {
    const listener = () => setRefreshTick((value) => value + 1);
    window.addEventListener('notifications:changed', listener);

    return () => window.removeEventListener('notifications:changed', listener);
  }, []);

  useEffect(() => {
    if (user === null) {
      setUnread(0);

      return;
    }

    let alive = true;

    void (async () => {
      const response = await apiFetch('/notifications?unread=1');

      if (!alive || !response.ok) {
        return;
      }

      const body = (await response.json()) as Paginated<Notification>;
      setUnread(body.meta.unread_count ?? 0);
    })();

    return () => {
      alive = false;
    };
  }, [user, pathname, refreshTick]);

  return (
    <header className="border-b border-line bg-card">
      <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center gap-3 px-4 py-3">
        <Link href={`/${locale}`} className="flex items-center gap-2" aria-label={t.brand}>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/brand/logo-light.svg" alt={t.brand} className="h-9 w-auto" />
        </Link>

        <form action={`/${locale}/search`} className="order-3 flex w-full flex-1 items-center gap-2 sm:order-none sm:w-auto">
          <input
            type="search"
            name="q"
            placeholder={t.searchPlaceholder}
            aria-label={t.search}
            className="w-full rounded-full border border-line bg-surface px-4 py-2 text-sm outline-none focus:border-accent"
          />
          <button
            type="submit"
            className="rounded-full bg-accent px-5 py-2 text-sm font-semibold text-white hover:bg-accent-strong"
          >
            {t.search}
          </button>
        </form>

        <nav className="flex items-center gap-2 text-sm">
          <Link href={`/${locale}/packages`} className="hidden items-center gap-1.5 rounded-full px-3 py-1.5 text-ink hover:bg-surface sm:inline-flex">
            <Icon name="package" className="h-4.5 w-4.5" />
            {t.packages}
          </Link>

          {ready && user === null ? (
            <>
              <Link href={`/${locale}/login`} className="inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1.5 font-medium text-ink">
                <Icon name="login" className="h-4.5 w-4.5" />
                {t.login}
              </Link>
              <Link href={`/${locale}/register`} className="rounded-full bg-ink px-3 py-1.5 font-medium text-white">
                {t.register}
              </Link>
            </>
          ) : null}

          {user === null ? null : (
            <>
              <Link href={`/${locale}/my/notifications`} className="relative inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1.5 text-ink">
                <Icon name="bell" className="h-4.5 w-4.5" />
                {t.notifications}
                {unread > 0 ? (
                  <span className="absolute -end-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[11px] font-bold text-white">
                    {unread}
                  </span>
                ) : null}
              </Link>
              <Link href={`/${locale}/my`} className="inline-flex items-center gap-1.5 rounded-full bg-ink px-3 py-1.5 font-medium text-white">
                <Icon name="user" className="h-4.5 w-4.5" />
                {t.myAccount}
              </Link>
              {can('ads.manage') || can('users.manage') || can('content.manage') ? (
                <Link href={`/${locale}/admin`} className="inline-flex items-center gap-1.5 rounded-full border border-line px-3 py-1.5 text-ink">
                  <Icon name="shield" className="h-4.5 w-4.5" />
                  {t.admin}
                </Link>
              ) : null}
              <button
                type="button"
                onClick={() => void signOut()}
                className="rounded-full px-2 py-1.5 text-muted hover:text-ink"
              >
                {t.logout}
              </button>
            </>
          )}

          <Link
            href={switchedPath(pathname ?? `/${locale}`, locale)}
            className="rounded-full border border-line px-3 py-1.5 font-medium text-ink"
          >
            {t.language}
          </Link>
        </nav>
      </div>
    </header>
  );
}
