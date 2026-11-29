import type { Locale } from './i18n';

const localeTag: Record<Locale, string> = { ar: 'ar-EG', en: 'en-EG' };

/** Prices are EGP in both languages; the digits follow the page language. */
export function formatPrice(value: string | number | null | undefined, locale: Locale): string | null {
  if (value === null || value === undefined || value === '') {
    return null;
  }

  const amount = typeof value === 'number' ? value : Number(value);

  if (!Number.isFinite(amount)) {
    return null;
  }

  return new Intl.NumberFormat(localeTag[locale], {
    style: 'currency',
    currency: 'EGP',
    maximumFractionDigits: amount % 1 === 0 ? 0 : 2,
  }).format(amount);
}

const dateFormat: Record<Locale, Intl.DateTimeFormatOptions> = {
  ar: { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Africa/Cairo', numberingSystem: 'latn' },
  en: { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'Africa/Cairo' },
};

/** Business dates are Cairo dates; the API stores UTC. */
export function formatDate(value: string | null | undefined, locale: Locale): string {
  if (value === null || value === undefined || value === '') {
    return '';
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return '';
  }

  return new Intl.DateTimeFormat(localeTag[locale], dateFormat[locale]).format(date);
}

export function formatDateTime(value: string | null | undefined, locale: Locale): string {
  if (value === null || value === undefined || value === '') {
    return '';
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return '';
  }

  return new Intl.DateTimeFormat(localeTag[locale], {
    ...dateFormat[locale],
    hour: '2-digit',
    minute: '2-digit',
  }).format(date);
}

/** A Cairo calendar date for an `<input type="date">`. */
export function toDateInput(value: string | null | undefined): string {
  if (value === null || value === undefined) {
    return '';
  }

  return value.slice(0, 10);
}
