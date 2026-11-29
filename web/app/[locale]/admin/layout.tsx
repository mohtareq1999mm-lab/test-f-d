'use client';

import Link from 'next/link';
import { usePathname, useParams } from 'next/navigation';
import Icon from '@/components/Icon';
import { Spinner } from '@/components/ui';
import { dictionary, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';

const ADMIN_PERMISSIONS = [
  'ads.manage',
  'payments.manage',
  'packages.manage',
  'coupons.manage',
  'placement.manage',
  'content.manage',
  'settings.manage',
  'users.manage',
  'roles.manage',
  'audit.view',
];

const NAV_ICONS: Record<string, string> = {
  '': 'dashboard', '/ads': 'ads', '/reports': 'flag', '/reviews': 'star', '/payments': 'card', '/users': 'users',
  '/categories': 'grid', '/locations': 'pin', '/packages': 'package', '/partners': 'handshake', '/coupons': 'coupon',
  '/placement': 'layers', '/pages': 'page', '/settings': 'settings', '/roles': 'shield', '/audit': 'history',
};

export default function AdminLayout({ children }: { children: React.ReactNode }) {
  const params = useParams<{ locale: Locale }>();
  const locale = params.locale;
  const t = dictionary(locale);
  const { user, ready } = useSession();
  const pathname = usePathname();

  if (!ready) {
    return <Spinner label={t.loading} />;
  }

  const allowed = user?.permissions?.some((permission) => ADMIN_PERMISSIONS.includes(permission)) ?? false;

  if (!allowed) {
    return (
      <p className="rounded-2xl border border-line bg-card px-6 py-10 text-center text-sm text-muted">{t.noPermission}</p>
    );
  }

  const links: Array<[string, string, string]> = [
    [`/${locale}/admin`, t.adminDashboard, 'ads.manage'],
    [`/${locale}/admin/ads`, t.reviewQueue, 'ads.manage'],
    [`/${locale}/admin/reports`, t.reports, 'ads.manage'],
    [`/${locale}/admin/reviews`, t.reviews, 'ads.manage'],
    [`/${locale}/admin/payments`, t.payments, 'payments.manage'],
    [`/${locale}/admin/users`, t.users, 'users.manage'],
    [`/${locale}/admin/categories`, t.categories, 'content.manage'],
    [`/${locale}/admin/locations`, t.locations, 'content.manage'],
    [`/${locale}/admin/packages`, t.packages, 'packages.manage'],
    [`/${locale}/admin/partners`, t.partners, 'coupons.manage'],
    [`/${locale}/admin/coupons`, t.coupons, 'coupons.manage'],
    [`/${locale}/admin/placement`, t.placements, 'placement.manage'],
    [`/${locale}/admin/pages`, t.pages, 'content.manage'],
    [`/${locale}/admin/settings`, t.settings, 'settings.manage'],
    [`/${locale}/admin/roles`, t.roles, 'roles.manage'],
    [`/${locale}/admin/audit`, t.auditLog, 'audit.view'],
  ];

  // A person without the permission for this area sees the same notice as a
  // visitor, even when they type the address by hand. The API refuses too.
  const current = links
    .filter(([href]) => pathname === href || pathname.startsWith(`${href}/`))
    .sort((a, b) => b[0].length - a[0].length)[0];

  if (current !== undefined && !(user?.permissions?.includes(current[2]) ?? false)) {
    return (
      <p className="rounded-2xl border border-line bg-card px-6 py-10 text-center text-sm text-muted">{t.noPermission}</p>
    );
  }

  const visible = links.filter(([, , permission]) => user?.permissions?.includes(permission) ?? false);

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-[220px_1fr]">
      <aside className="lg:sticky lg:top-40 lg:self-start">
        <nav className="flex flex-row gap-1 overflow-x-auto rounded-3xl bg-ink-deep p-2 shadow-(--shadow-lift) lg:flex-col">
          {visible.map(([href, label]) => (
            <Link
              key={href}
              href={href}
              className={`flex items-center gap-2 whitespace-nowrap rounded-2xl px-4 py-2.5 text-sm font-semibold transition ${
                pathname === href ? 'bg-accent text-white' : 'text-white/80 hover:bg-white/10'
              }`}
            >
              <Icon name={NAV_ICONS[href.replace(`/${locale}/admin`, '')] ?? 'grid'} className="h-4.5 w-4.5" />
              {label}
            </Link>
          ))}
        </nav>
      </aside>

      <section className="min-w-0">{children}</section>
    </div>
  );
}
