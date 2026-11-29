'use client';

import { createPortal } from 'react-dom';
import { useCallback, useEffect, useRef, useState } from 'react';
import Icon from '@/components/Icon';
import { dictionary, type Locale } from '@/lib/i18n';

export default function AdGallery({
  images,
  title,
  locale,
}: {
  images: Array<{ id: number; url: string; name: string }>;
  title: string;
  locale: Locale;
}) {
  const t = dictionary(locale);
  const [active, setActive] = useState(0);
  const [viewer, setViewer] = useState(false);
  const touchStart = useRef<number | null>(null);
  const count = images.length;
  const step = useCallback((by: number) => setActive((current) => (current + by + count) % Math.max(count, 1)), [count]);

  useEffect(() => {
    if (!viewer) {
      return;
    }

    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setViewer(false);
      if (event.key === 'ArrowLeft') step(locale === 'ar' ? 1 : -1);
      if (event.key === 'ArrowRight') step(locale === 'ar' ? -1 : 1);
    };
    const overflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    window.addEventListener('keydown', onKey);

    return () => {
      window.removeEventListener('keydown', onKey);
      document.body.style.overflow = overflow;
    };
  }, [viewer, step, locale]);

  if (images.length === 0) {
    return (
      <div className="flex aspect-4/3 items-center justify-center rounded-3xl border border-line bg-surface text-muted">
        {t.brand}
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-3">
      <button
        type="button"
        onClick={() => setViewer(true)}
        aria-label={t.openPhoto}
        className="group relative cursor-zoom-in overflow-hidden rounded-3xl border border-line/70 bg-card shadow-(--shadow-soft)"
      >
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={images[active].url} alt={title} className="aspect-4/3 w-full object-cover sm:aspect-16/10" />
        <span className="absolute bottom-3 end-3 flex h-10 w-10 items-center justify-center rounded-full bg-ink-deep/70 text-white opacity-90 backdrop-blur transition group-hover:bg-accent">
          <Icon name="expand" className="h-5 w-5" />
        </span>
      </button>

      {viewer ? createPortal(
        <div
          role="dialog"
          aria-modal="true"
          aria-label={title}
          className="fixed inset-0 z-50 flex items-center justify-center bg-ink-deep/95 p-4"
          onClick={() => setViewer(false)}
          onTouchStart={(event) => (touchStart.current = event.touches[0].clientX)}
          onTouchEnd={(event) => {
            if (touchStart.current === null) return;
            const delta = event.changedTouches[0].clientX - touchStart.current;
            touchStart.current = null;
            if (Math.abs(delta) > 50) step(delta > 0 ? -1 : 1);
          }}
        >
          <button type="button" onClick={() => setViewer(false)} aria-label={t.closeViewer} className="absolute end-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/15 text-2xl text-white hover:bg-accent">
            ×
          </button>
          {count > 1 ? (
            <>
              <button type="button" onClick={(event) => { event.stopPropagation(); step(-1); }} aria-label={t.prevPhoto} className="absolute start-4 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 text-2xl text-white hover:bg-accent">
                ‹
              </button>
              <button type="button" onClick={(event) => { event.stopPropagation(); step(1); }} aria-label={t.nextPhoto} className="absolute end-4 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 text-2xl text-white hover:bg-accent">
                ›
              </button>
            </>
          ) : null}
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={images[active].url} alt={title} className="max-h-full max-w-full rounded-2xl object-contain" onClick={(event) => event.stopPropagation()} />
          <span dir="ltr" className="absolute bottom-4 rounded-full bg-white/15 px-3 py-1 text-sm text-white">
            {active + 1} / {count}
          </span>
        </div>,
        document.body,
      ) : null}

      {images.length === 1 ? null : (
        <div className="flex gap-2 overflow-x-auto pb-1">
          {images.map((image, index) => (
            <button
              key={image.id}
              type="button"
              onClick={() => setActive(index)}
              aria-label={`${title} ${index + 1}`}
              aria-current={index === active}
              className={`h-16 w-20 shrink-0 overflow-hidden rounded-xl border-2 transition ${
                index === active ? 'border-accent' : 'border-transparent opacity-70 hover:opacity-100'
              }`}
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={image.url} alt="" className="h-full w-full object-cover" />
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
