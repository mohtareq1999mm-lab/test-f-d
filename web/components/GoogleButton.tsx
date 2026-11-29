'use client';

import Script from 'next/script';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { Locale } from '@/lib/i18n';

type Google = {
  accounts: {
    id: {
      initialize: (options: { client_id: string; callback: (response: { credential: string }) => void }) => void;
      renderButton: (element: HTMLElement, options: Record<string, unknown>) => void;
    };
  };
};

const clientId = process.env.NEXT_PUBLIC_GOOGLE_CLIENT_ID ?? '';

/**
 * Google's own button. It renders only when a client id is configured, so a
 * site without Google sign-in shows nothing instead of a dead button. Closing
 * the popup leaves the page as it was.
 */
export default function GoogleButton({ locale, onToken }: { locale: Locale; onToken: (idToken: string) => void }) {
  const holder = useRef<HTMLDivElement>(null);
  const [loaded, setLoaded] = useState(false);

  const render = useCallback(() => {
    const google = (window as unknown as { google?: Google }).google;

    if (google === undefined || holder.current === null) {
      return;
    }

    google.accounts.id.initialize({ client_id: clientId, callback: (response) => onToken(response.credential) });
    google.accounts.id.renderButton(holder.current, { theme: 'outline', size: 'large', width: 320, locale });
  }, [locale, onToken]);

  useEffect(() => {
    if (loaded) {
      render();
    }
  }, [loaded, render]);

  if (clientId === '') {
    return null;
  }

  return (
    <>
      <Script src="https://accounts.google.com/gsi/client" strategy="afterInteractive" onLoad={() => setLoaded(true)} />
      <div ref={holder} className="flex justify-center" />
    </>
  );
}
