import { render, screen } from '@testing-library/react';
import { describe, expect, it } from 'vitest';
import AdCardTile from '@/components/AdCardTile';
import type { AdCard } from '@/lib/types';

const ad: AdCard = {
  id: 7,
  address: '7-شقة-للايجار',
  path: '/ads/7',
  title: { ar: 'شقة للإيجار في المعادي', en: 'Apartment in Maadi' },
  image: { url: 'http://localhost/img.jpg', name: 'img.jpg' },
  location: { id: 1, name: { ar: 'المعادي', en: 'Maadi' } },
  price: '4500',
  published_at: '2026-11-28T10:00:00Z',
  posted_since: 'منذ يوم',
  badges: { featured: true, new: false },
};

describe('AdCardTile', () => {
  it('renders the ad in Arabic with the featured badge and price', () => {
    render(<AdCardTile ad={ad} locale="ar" />);

    expect(screen.getByRole('heading', { name: 'شقة للإيجار في المعادي' })).toBeInTheDocument();
    expect(screen.getByText('مميز')).toBeInTheDocument();
    expect(screen.getByText('المعادي')).toBeInTheDocument();
    expect(screen.getByText(/4,500|٤٬٥٠٠/)).toBeInTheDocument();
    expect(screen.getByRole('link')).toHaveAttribute('href', '/ar/ads/7-شقة-للايجار');
  });

  it('keeps a clean placeholder when the ad has no image', () => {
    render(<AdCardTile ad={{ ...ad, image: null }} locale="ar" />);

    expect(screen.queryByRole('img')).toBeNull();
    expect(screen.getByRole('heading', { name: 'شقة للإيجار في المعادي' })).toBeInTheDocument();
  });

  it('renders the English title when the page is English', () => {
    render(<AdCardTile ad={ad} locale="en" />);

    expect(screen.getByRole('heading', { name: 'Apartment in Maadi' })).toBeInTheDocument();
    expect(screen.getByText(/EGP/)).toBeInTheDocument();
  });

  it('shows the negotiable label when there is no price', () => {
    render(<AdCardTile ad={{ ...ad, price: null, badges: { featured: false, new: true } }} locale="ar" />);

    expect(screen.getByText('قابل للتفاوض')).toBeInTheDocument();
    expect(screen.queryByText('مميز')).toBeNull();
  });
});
