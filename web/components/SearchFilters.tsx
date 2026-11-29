'use client';

import { useRouter, useSearchParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { apiFetch } from '@/lib/auth';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Category, SearchFilters as Filters } from '@/lib/types';
import { Button, Card, Field, Input, Select } from './ui';

/**
 * The panel is built from the category the visitor picked: its filterable
 * fields, their options, and a price range when the category carries a price
 * field. Everything lands in the URL so a filter survives a reload.
 */
export default function SearchFilters({
  locale,
  categories,
  categoryId,
}: {
  locale: Locale;
  categories: Category[];
  categoryId: string;
}) {
  const t = dictionary(locale);
  const router = useRouter();
  const params = useSearchParams();
  const [filters, setFilters] = useState<Filters | null>(null);
  // One entry per field: a choice keeps its value, a number keeps its range.
  const [values, setValues] = useState<Record<string, { value?: string; min?: string; max?: string }>>({});

  useEffect(() => {
    setValues({});

    if (categoryId === '') {
      setFilters(null);

      return;
    }

    let alive = true;

    void (async () => {
      const response = await apiFetch(`/search/filters?category_id=${categoryId}`);

      if (!alive || !response.ok) {
        return;
      }

      const body = (await response.json()) as { data: Filters };
      setFilters(body.data);

      const next: Record<string, { value?: string; min?: string; max?: string }> = {};

      body.data.fields.forEach((field) => {
        const plain = params.get(`filters[${field.field_id}]`);
        const min = params.get(`filters[${field.field_id}][min]`);
        const max = params.get(`filters[${field.field_id}][max]`);

        if (plain !== null || min !== null || max !== null) {
          next[field.field_id] = { value: plain ?? '', min: min ?? '', max: max ?? '' };
        }
      });

      setValues(next);
    })();

    return () => {
      alive = false;
    };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [categoryId]);

  const apply = () => {
    const next = new URLSearchParams();

    ['q', 'category_id', 'location_id', 'sort'].forEach((key) => {
      const value = params.get(key);

      if (value !== null && value !== '') {
        next.set(key, value);
      }
    });

    Object.entries(values).forEach(([fieldId, entry]) => {
      if ((entry.value ?? '') !== '') {
        next.set(`filters[${fieldId}]`, entry.value as string);
      }

      if ((entry.min ?? '') !== '') {
        next.set(`filters[${fieldId}][min]`, entry.min as string);
      }

      if ((entry.max ?? '') !== '') {
        next.set(`filters[${fieldId}][max]`, entry.max as string);
      }
    });

    router.push(`/${locale}/search?${next.toString()}`);
  };

  const clear = () => {
    const next = new URLSearchParams();
    const q = params.get('q');

    if (q !== null && q !== '') {
      next.set('q', q);
    }

    router.push(`/${locale}/search?${next.toString()}`);
  };

  return (
    <Card className="flex flex-col gap-4">
      <h2 className="font-bold text-ink">{t.filters}</h2>

      <Field label={t.category} htmlFor="filter-category">
        <Select
          id="filter-category"
          value={categoryId}
          onChange={(event) => {
            const next = new URLSearchParams(params.toString());

            if (event.target.value === '') {
              next.delete('category_id');
            } else {
              next.set('category_id', event.target.value);
            }

            next.delete('page');
            router.push(`/${locale}/search?${next.toString()}`);
          }}
        >
          <option value="">{t.allCategories}</option>
          {categories.map((category) => (
            <option key={category.id} value={category.id}>
              {localized(category.name, locale)}
            </option>
          ))}
        </Select>
      </Field>

      {filters === null
        ? null
        : filters.fields.map((field) => (
            <Field key={field.field_id} label={localized(field.label, locale)} htmlFor={`filter-${field.field_id}`}>
              {field.options.length > 0 ? (
                <Select
                  id={`filter-${field.field_id}`}
                  value={values[field.field_id]?.value ?? ''}
                  onChange={(event) =>
                    setValues((current) => ({
                      ...current,
                      [field.field_id]: { ...current[field.field_id], value: event.target.value },
                    }))
                  }
                >
                  <option value="">—</option>
                  {field.options.map((option) => (
                    <option key={option.value} value={option.value}>
                      {localized(option.name, locale)}
                    </option>
                  ))}
                </Select>
              ) : field.type === 'number' || field.type === 'price' ? (
                <div className="grid grid-cols-2 gap-2">
                  <Input
                    id={`filter-${field.field_id}`}
                    type="number"
                    min="0"
                    placeholder={t.from}
                    aria-label={`${localized(field.label, locale)} ${t.from}`}
                    value={values[field.field_id]?.min ?? ''}
                    onChange={(event) =>
                      setValues((current) => ({
                        ...current,
                        [field.field_id]: { ...current[field.field_id], min: event.target.value },
                      }))
                    }
                  />
                  <Input
                    type="number"
                    min="0"
                    placeholder={t.to}
                    aria-label={`${localized(field.label, locale)} ${t.to}`}
                    value={values[field.field_id]?.max ?? ''}
                    onChange={(event) =>
                      setValues((current) => ({
                        ...current,
                        [field.field_id]: { ...current[field.field_id], max: event.target.value },
                      }))
                    }
                  />
                </div>
              ) : (
                <Input
                  id={`filter-${field.field_id}`}
                  value={values[field.field_id]?.value ?? ''}
                  onChange={(event) =>
                    setValues((current) => ({
                      ...current,
                      [field.field_id]: { ...current[field.field_id], value: event.target.value },
                    }))
                  }
                />
              )}
            </Field>
          ))}

      <div className="flex gap-2">
        <Button onClick={apply}>{t.apply}</Button>
        <Button tone="secondary" onClick={clear}>
          {t.clearFilters}
        </Button>
      </div>
    </Card>
  );
}
