import { describe, expect, it } from 'vitest';
import { formatDate, formatPrice } from '@/lib/format';

describe('format', () => {
  it('formats a price in the locale currency', () => {
    expect(formatPrice('1500', 'en')).toContain('1,500');
    expect(formatPrice(250, 'ar')).toContain('ج.م');
  });

  it('treats a missing price as no price', () => {
    expect(formatPrice(null, 'ar')).toBeNull();
    expect(formatPrice('', 'en')).toBeNull();
    expect(formatPrice('not-a-number', 'en')).toBeNull();
  });

  it('shows dates in Cairo time', () => {
    expect(formatDate('2026-11-29T22:30:00Z', 'en')).toContain('2026');
  });
});
