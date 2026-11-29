import { describe, expect, it } from 'vitest';
import { dictionary, direction, isLocale, localized, otherLocale } from '@/lib/i18n';

describe('i18n', () => {
  it('defaults Arabic to RTL and English to LTR', () => {
    expect(direction('ar')).toBe('rtl');
    expect(direction('en')).toBe('ltr');
    expect(isLocale('ar')).toBe(true);
    expect(isLocale('fr')).toBe(false);
  });

  it('switches to the other locale', () => {
    expect(otherLocale('ar')).toBe('en');
    expect(otherLocale('en')).toBe('ar');
  });

  it('reads a translatable field with an Arabic fallback', () => {
    expect(localized({ ar: 'شقة', en: 'Apartment' }, 'en')).toBe('Apartment');
    expect(localized({ ar: 'شقة' }, 'en')).toBe('شقة');
    expect(localized(null, 'ar')).toBe('');
  });

  it('has a dictionary in both languages', () => {
    expect(dictionary('ar').search).not.toBe(dictionary('en').search);
  });
});
