'use client';

import Link from 'next/link';
import Icon, { categoryIconName } from '@/components/Icon';
import { usePathname } from 'next/navigation';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/auth';
import { dictionary, localized, otherLocale, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Category, Paginated, Notification } from '@/lib/types';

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

  const [categories, setCategories] = useState<Category[]>([]);

  useEffect(() => {
    void (async () => {
      const response = await apiFetch('/categories');

      if (response.ok) {
        const body = (await response.json()) as { data: Category[] };
        setCategories(body.data);
      }
    })();
  }, []);

  const pill = 'inline-flex items-center gap-1.5 rounded-full px-3.5 py-2 text-sm font-semibold transition';

  return (
    <header className="sticky top-0 z-40 shadow-(--shadow-soft)">
      <div className="bg-ink-deep text-white">
        <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center gap-x-4 gap-y-3 px-4 py-3">
          <Link href={`/${locale}`} className="flex items-center gap-2" aria-label={t.brand}>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/brand/logo-dark.svg" alt={t.brand} className="h-8 w-auto" />
          </Link>

          <form
            action={`/${locale}/search`}
            className="order-3 flex w-full basis-full items-center sm:basis-0 sm:flex-1 overflow-hidden rounded-full bg-white shadow-lg ring-2 ring-transparent focus-within:ring-accent sm:order-none sm:w-auto"
          >
            <span aria-hidden="true" className="ps-4 text-muted">
              <Icon name="search" className="h-5 w-5" />
            </span>
            <input
              type="search"
              name="q"
              placeholder={t.searchPlaceholder}
              aria-label={t.search}
              className="w-full bg-transparent px-3 py-3 text-sm text-ink outline-none placeholder:text-muted"
            />
            <button type="submit" className="m-1 rounded-full bg-accent px-6 py-2.5 text-sm font-bold text-white transition hover:bg-accent-strong">
              {t.search}
            </button>
          </form>

          <nav className="flex items-center gap-1.5 text-sm">
            {ready && user === null ? (
              <>
                <Link href={`/${locale}/login`} className={`${pill} text-white hover:bg-white/10`}>
                  <Icon name="login" className="h-4.5 w-4.5" />
                  {t.login}
                </Link>
                <Link href={`/${locale}/register`} className={`${pill} hidden border border-white/30 text-white hover:bg-white/10 sm:inline-flex`}>
                  {t.register}
                </Link>
              </>
            ) : null}

            {user === null ? null : (
              <>
                <Link href={`/${locale}/my/notifications`} className={`${pill} relative text-white hover:bg-white/10`} aria-label={t.notifications}>
                  <Icon name="bell" className="h-5 w-5" />
                  <span className="hidden lg:inline">{t.notifications}</span>
                  {unread > 0 ? (
                    <span className="absolute -end-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[11px] font-bold text-white">
                      {unread}
                    </span>
                  ) : null}
                </Link>
                <Link href={`/${locale}/my`} className={`${pill} text-white hover:bg-white/10`} aria-label={t.myAccount}>
                  <Icon name="user" className="h-5 w-5" />
                  <span className="hidden md:inline">{t.myAccount}</span>
                </Link>
                {can('ads.manage') || can('users.manage') || can('content.manage') ? (
                  <Link href={`/${locale}/admin`} className={`${pill} hidden text-white hover:bg-white/10 md:inline-flex`}>
                    <Icon name="shield" className="h-4.5 w-4.5" />
                    {t.admin}
                  </Link>
                ) : null}
                <button type="button" onClick={() => void signOut()} className={`${pill} hidden text-white/70 hover:text-white md:inline-flex`}>
                  {t.logout}
                </button>
              </>
            )}

            <Link
              href={switchedPath(pathname ?? `/${locale}`, locale)}
              className={`${pill} border border-white/30 text-white hover:bg-white/10`}
            >
              {t.language}
            </Link>

            <Link
              href={`/${locale}/my/ads/new`}
              className="hidden items-center gap-1.5 rounded-full bg-accent px-5 py-2.5 text-sm font-bold text-white shadow-(--shadow-cta) ring-4 ring-white/15 transition hover:bg-accent-strong hover:-translate-y-px sm:inline-flex"
            >
              <Icon name="plus" className="h-5 w-5" />
              {t.createAd}
            </Link>
          </nav>
        </div>
      </div>

      {categories.length === 0 ? null : (
        <div className="border-b border-line bg-card">
          <nav aria-label={t.browseByCategory} className="mx-auto flex w-full max-w-6xl gap-1 overflow-x-auto px-4 py-2 text-sm">
            <Link href={`/${locale}/search`} className="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 font-semibold text-ink hover:bg-ink/5">
              <Icon name="grid" className="h-4.5 w-4.5" />
              {t.allCategories}
            </Link>
            {categories.map((category) => (
              <Link
                key={category.id}
                href={`/${locale}/search?category_id=${category.id}`}
                className="inline-flex shrink-0 items-center gap-1.5 rounded-full px-3.5 py-1.5 font-medium text-body transition hover:bg-accent-soft hover:text-accent-strong"
              >
                <Icon name={categoryIconName(category.slug)} className="h-4.5 w-4.5" />
                {localized(category.name, locale)}
              </Link>
            ))}
          </nav>
        </div>
      )}
    </header>
  );
}
