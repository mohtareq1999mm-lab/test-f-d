'use client';

import Link from 'next/link';
import { useState } from 'react';
import { apiFetch } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import Icon from './Icon';
import { Alert, Button, Card } from './ui';

type Contact = { whatsapp: string | null; phone: string | null };

/**
 * The numbers are not in the ad body: they come from an authenticated call, so
 * a signed-out visitor is sent to sign in and brought back to this ad.
 */
export default function ContactBox({
  adId,
  locale,
  enabled,
}: {
  adId: number;
  locale: Locale;
  enabled: { whatsapp: boolean; phone: boolean };
}) {
  const t = dictionary(locale);
  const { user, ready } = useSession();
  const [contact, setContact] = useState<Contact | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const record = (type: 'reveal' | 'whatsapp' | 'call') => {
    void apiFetch(`/ads/${adId}/contact-events`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ type }),
    });
  };

  const reveal = async () => {
    setBusy(true);
    setError(null);

    try {
      const response = await apiFetch(`/ads/${adId}/contact`);

      if (!response.ok) {
        setError(t.error);

        return;
      }

      const body = (await response.json()) as { data: Contact };
      setContact(body.data);
      record('reveal');
    } finally {
      setBusy(false);
    }
  };

  if (!ready) {
    return null;
  }

  if (user === null) {
    return (
      <Card className="flex flex-col gap-3">
        <p className="text-sm text-body">{t.loginToContact}</p>
        <Link
          href={`/${locale}/login?next=${encodeURIComponent(`/${locale}/ads/${adId}`)}`}
          className="inline-flex justify-center rounded-full bg-accent px-4 py-2 text-sm font-semibold text-white hover:bg-accent-strong"
        >
          {t.login}
        </Link>
      </Card>
    );
  }

  return (
    <Card className="flex flex-col gap-3">
      <h2 className="flex items-center gap-2 font-bold text-ink">
        <Icon name="phone" className="h-5 w-5 text-accent-strong" />
        {t.contact}
      </h2>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {contact === null ? (
        <Button onClick={reveal} disabled={busy}>
          {busy ? t.loading : t.showNumber}
        </Button>
      ) : (
        <div className="flex flex-col gap-2">
          {contact.whatsapp === null ? null : (
            <a
              href={`https://wa.me/${contact.whatsapp.replace(/[^0-9]/g, '')}`}
              target="_blank"
              rel="noopener noreferrer"
              onClick={() => record('whatsapp')}
              className="inline-flex justify-center rounded-full bg-green-600 px-4 py-3 text-sm font-bold text-white shadow-md transition hover:bg-green-700"
            >
              {t.whatsapp} · {contact.whatsapp}
            </a>
          )}
          {contact.phone === null ? null : (
            <a
              href={`tel:${contact.phone}`}
              onClick={() => record('call')}
              className="inline-flex justify-center rounded-full border border-line px-4 py-2 text-sm font-semibold text-ink"
            >
              {t.call} · {contact.phone}
            </a>
          )}
          {contact.whatsapp === null && contact.phone === null ? (
            <p className="text-sm text-muted">{t.noResults}</p>
          ) : null}
        </div>
      )}

      {enabled.whatsapp || enabled.phone ? null : <p className="text-xs text-muted">{t.optional}</p>}
    </Card>
  );
}
