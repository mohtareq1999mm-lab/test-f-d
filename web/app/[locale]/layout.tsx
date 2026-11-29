import type { Metadata } from 'next';
import { Archivo, IBM_Plex_Sans_Arabic } from 'next/font/google';
import { notFound } from 'next/navigation';
import Footer from '@/components/Footer';
import Header from '@/components/Header';
import MobileTabBar from '@/components/MobileTabBar';
import { SessionProvider } from '@/lib/session';
import { dictionary, direction, isLocale, locales, type Locale } from '@/lib/i18n';

const arabic = IBM_Plex_Sans_Arabic({
  subsets: ['arabic', 'latin'],
  weight: ['400', '500', '600', '700'],
  variable: '--font-arabic',
  display: 'swap',
});

const latin = Archivo({
  subsets: ['latin'],
  weight: ['500', '600', '700'],
  variable: '--font-latin',
  display: 'swap',
});

export function generateStaticParams() {
  return locales.map((locale) => ({ locale }));
}

export async function generateMetadata({
  params,
}: {
  params: Promise<{ locale: string }>;
}): Promise<Metadata> {
  const { locale } = await params;

  if (!isLocale(locale)) {
    return {};
  }

  return {
    metadataBase: new URL(process.env.NEXT_PUBLIC_SITE_URL ?? 'http://localhost:3000'),
    title: { default: '4-DEAL', template: '%s · 4-DEAL' },
    description: dictionary(locale).tagline,
    openGraph: { images: ['/brand/og.png'], siteName: '4-DEAL' },
    alternates: { languages: { ar: '/ar', en: '/en' } },
  };
}

export default async function LocaleLayout({
  children,
  params,
}: {
  children: React.ReactNode;
  params: Promise<{ locale: string }>;
}) {
  const { locale } = await params;

  if (!isLocale(locale)) {
    notFound();
  }

  const dir = direction(locale as Locale);

  return (
    <html lang={locale} dir={dir} className={`${arabic.variable} ${latin.variable}`}>
      <body className="min-h-screen bg-surface text-ink">
        <SessionProvider>
          <Header locale={locale} />
          <main className="mx-auto w-full max-w-6xl px-4 pb-16 pt-8">{children}</main>
          <Footer locale={locale} />
          <MobileTabBar locale={locale} />
        </SessionProvider>
      </body>
    </html>
  );
}
