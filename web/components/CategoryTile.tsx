'use client';

import Link from 'next/link';
import { useState } from 'react';
import Icon, { categoryIconName } from '@/components/Icon';
import { localized, type Locale } from '@/lib/i18n';
import type { Category } from '@/lib/types';

/** A category on the home page: its picture, its icon and its name. */
export default function CategoryTile({ category, locale }: { category: Category; locale: Locale }) {
  const [src, setSrc] = useState(`/categories/${category.slug}.jpg`);

  return (
    <Link
      href={`/${locale}/search?category_id=${category.id}`}
      className="group overflow-hidden rounded-3xl border border-line/70 bg-card shadow-(--shadow-soft) transition duration-300 hover:-translate-y-1 hover:border-accent hover:shadow-(--shadow-lift)"
    >
      {/* eslint-disable-next-line @next/next/no-img-element */}
      <img
        src={src}
        alt=""
        loading="lazy"
        onError={() =>
          setSrc((current) =>
            current.endsWith('.jpg') ? `/categories/${category.slug}.svg` : '/categories/default.svg',
          )
        }
        className="aspect-[8/5] w-full object-cover transition group-hover:scale-105"
      />
      <span className="flex items-center gap-2 px-3 py-3 font-semibold text-ink">
        <span className="flex h-8 w-8 items-center justify-center rounded-full bg-accent/10 text-accent-strong">
          <Icon name={categoryIconName(category.slug)} className="h-4.5 w-4.5" />
        </span>
        {localized(category.name, locale)}
      </span>
    </Link>
  );
}
