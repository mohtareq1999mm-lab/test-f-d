'use client';

import { useState } from 'react';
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

  if (images.length === 0) {
    return (
      <div className="flex aspect-4/3 items-center justify-center rounded-3xl border border-line bg-surface text-muted">
        {t.brand}
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-3">
      <div className="overflow-hidden rounded-3xl border border-line/70 bg-card shadow-(--shadow-soft)">
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={images[active].url} alt={title} className="aspect-4/3 w-full object-cover sm:aspect-16/10" />
      </div>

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
