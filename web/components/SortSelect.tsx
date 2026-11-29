'use client';

import { useRouter, useSearchParams } from 'next/navigation';
import { Select } from './ui';

/**
 * The sort control. It changes only `sort` in the URL and keeps the query, the
 * category and every filter, and the list refreshes without a full page load.
 */
export default function SortSelect({
  locale,
  label,
  options,
  value,
}: {
  locale: string;
  label: string;
  options: Array<[string, string]>;
  value: string;
}) {
  const router = useRouter();
  const params = useSearchParams();

  return (
    <div className="flex items-center gap-2">
      <label htmlFor="sort" className="text-sm text-muted">
        {label}
      </label>
      <Select
        id="sort"
        name="sort"
        value={value}
        className="w-44"
        onChange={(event) => {
          const next = new URLSearchParams(params.toString());

          if (event.target.value === '') {
            next.delete('sort');
          } else {
            next.set('sort', event.target.value);
          }

          next.delete('page');
          router.push(`/${locale}/search?${next.toString()}`);
        }}
      >
        {options.map(([optionValue, optionLabel]) => (
          <option key={optionValue} value={optionValue}>
            {optionLabel}
          </option>
        ))}
      </Select>
    </div>
  );
}
