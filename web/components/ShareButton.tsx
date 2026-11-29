'use client';

import { useState } from 'react';
import Icon from '@/components/Icon';
import { dictionary, type Locale } from '@/lib/i18n';

/** Share the ad: the phone's share sheet when there is one, else copy the link or open WhatsApp. */
export default function ShareButton({ locale, title }: { locale: Locale; title: string }) {
  const t = dictionary(locale);
  const [open, setOpen] = useState(false);
  const [copied, setCopied] = useState(false);

  const url = () => window.location.href;

  const share = async () => {
    if (typeof navigator.share === 'function') {
      try {
        await navigator.share({ title, url: url() });

        return;
      } catch {
        // Closed without sharing: fall through to the menu.
      }
    }

    setOpen((current) => !current);
  };

  const copy = async () => {
    try {
      await navigator.clipboard.writeText(url());
      setCopied(true);
      window.setTimeout(() => setCopied(false), 2500);
    } catch {
      window.prompt(t.copyLink, url());
    }
  };

  return (
    <div className="relative">
      <button
        type="button"
        onClick={() => void share()}
        aria-expanded={open}
        className="inline-flex w-full items-center justify-center gap-2 rounded-full border border-line bg-card px-4 py-2.5 text-sm font-semibold text-ink transition hover:border-accent hover:text-accent-strong"
      >
        <Icon name="share" className="h-5 w-5" />
        {t.share}
      </button>

      {open ? (
        <div className="absolute inset-x-0 top-full z-20 mt-2 flex flex-col gap-1 rounded-2xl border border-line bg-card p-2 shadow-(--shadow-lift)">
          <button type="button" onClick={() => void copy()} className="rounded-xl px-3 py-2 text-start text-sm font-medium text-ink hover:bg-surface">
            {copied ? t.linkCopied : t.copyLink}
          </button>
          <a
            href={`https://wa.me/?text=${encodeURIComponent(`${title} ${typeof window === 'undefined' ? '' : window.location.href}`)}`}
            target="_blank"
            rel="noopener noreferrer"
            className="rounded-xl px-3 py-2 text-sm font-medium text-ink hover:bg-surface"
          >
            {t.shareWhatsapp}
          </a>
        </div>
      ) : null}
    </div>
  );
}
