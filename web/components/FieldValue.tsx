import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { AdFieldAnswer } from '@/lib/types';

function asList(value: unknown): string[] {
  if (Array.isArray(value)) {
    return value.map((item) => String(item));
  }

  return value === null || value === undefined || value === '' ? [] : [String(value)];
}

/**
 * One value, rendered the way its field type asks for. An unknown type falls
 * back to text so a new field type never blanks the ad page.
 */
export default function FieldValue({ field, locale }: { field: AdFieldAnswer; locale: Locale }) {
  const t = dictionary(locale);
  const values = asList(field.value).map((value) => {
    const option = field.options?.[value];

    return option === undefined ? value : localized(option, locale);
  });

  if (values.length === 0) {
    return <span className="text-muted">—</span>;
  }

  if (field.type === 'yes_no') {
    return <span>{['1', 'true'].includes(values[0]) ? t.yes : t.no}</span>;
  }

  if (field.type === 'price' || field.type === 'number') {
    const formatted = field.type === 'price' || field.key === 'price' ? formatPrice(values[0], locale) : null;

    return <span>{formatted ?? values[0]}</span>;
  }

  if (field.type === 'link' || field.type === 'url') {
    return (
      <a href={values[0]} target="_blank" rel="noopener noreferrer" className="text-accent-strong underline">
        {values[0]}
      </a>
    );
  }

  if (field.type === 'date') {
    return <span>{new Date(values[0]).toLocaleDateString(locale === 'ar' ? 'ar-EG' : 'en-EG', { timeZone: 'Africa/Cairo' })}</span>;
  }

  if (values.length > 1) {
    return (
      <span className="flex flex-wrap gap-1">
        {values.map((value) => (
          <span key={value} className="rounded-full bg-surface px-2 py-0.5 text-xs">
            {value}
          </span>
        ))}
      </span>
    );
  }

  return <span>{values[0]}</span>;
}

/** The label of a field in the page language. */
export function fieldLabel(field: AdFieldAnswer, locale: Locale): string {
  return localized(field.label, locale);
}
