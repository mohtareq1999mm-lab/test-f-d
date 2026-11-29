/**
 * One small icon set, drawn here as inline SVG (24x24, 1.75 stroke, rounded
 * ends) so every icon has the same weight and no icon library is needed.
 */
const PATHS: Record<string, string> = {
  share: 'M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM18 22a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM8.6 13.5l6.8 4M15.4 6.5l-6.8 4',
  rocket: 'M5 19c0-3 1-4 3-5l-3-1 4-4c3-3 7-4 10-4 0 3-1 7-4 10l-4 4-1-3c-1 2-2 3-5 3ZM15 9h.01',
  expand: 'M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5',
  home: 'M3 11.5 12 4l9 7.5M5.5 10v9.5h13V10M10 19.5v-5h4v5',
  search: 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14ZM20 20l-4-4',
  plus: 'M12 5v14M5 12h14',
  user: 'M12 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8ZM4.5 20c.8-3.6 3.7-5.5 7.5-5.5s6.7 1.9 7.5 5.5',
  bell: 'M6 16.5V11a6 6 0 1 1 12 0v5.5l1.5 2h-15l1.5-2ZM10 21h4',
  ads: 'M4 5h16v11H9l-5 4V5ZM8 9h8M8 12.5h5',
  card: 'M3 6.5h18v11H3v-11ZM3 10.5h18M7 14.5h3',
  receipt: 'M6 3h12v18l-3-2-3 2-3-2-3 2V3ZM9 8h6M9 12h6',
  package: 'M12 3 4 7v10l8 4 8-4V7l-8-4ZM4 7l8 4 8-4M12 11v10',
  dashboard: 'M4 4h7v8H4V4ZM13 4h7v5h-7V4ZM13 11h7v9h-7v-9ZM4 14h7v6H4v-6Z',
  flag: 'M6 21V4M6 5h11l-2 4 2 4H6',
  star: 'm12 3.5 2.6 5.4 5.9.8-4.3 4.1 1 5.9L12 16.9l-5.2 2.8 1-5.9-4.3-4.1 5.9-.8L12 3.5Z',
  users: 'M9 5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7ZM2.5 19.5c.7-3.2 3.1-4.8 6.5-4.8s5.8 1.6 6.5 4.8M16 5.3a3.5 3.5 0 0 1 0 6.4M18 14.9c1.9.6 3.1 2 3.5 4.6',
  tag: 'M3 12V4h8l10 10-8 8L3 12ZM7.5 8.5h.01',
  grid: 'M4 4h7v7H4V4ZM13 4h7v7h-7V4ZM4 13h7v7H4v-7ZM13 13h7v7h-7v-7Z',
  pin: 'M12 21s7-6 7-11.5a7 7 0 1 0-14 0C5 15 12 21 12 21ZM12 7.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5Z',
  handshake: 'M3 12l4-4 4 2 3-2 4 3 3-1M7 8l-4 4 6 6 2-2 2 2 2-1.5M14 16l2.5-2.5',
  coupon: 'M3 8a2 2 0 0 0 0 4v4h18v-4a2 2 0 0 1 0-4V6H3v2ZM9 6v12M15 10l-3 4',
  layers: 'm12 3 9 5-9 5-9-5 9-5ZM3 12.5l9 5 9-5M3 16.5l9 5 9-5',
  page: 'M6 3h9l4 4v14H6V3ZM14 3v5h5M9 13h7M9 17h5',
  settings: 'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6ZM19 12l2-1.3-2-3.4-2.3.8-1.7-1-.4-2.4H9.4L9 7.1l-1.7 1-2.3-.8-2 3.4L5 12l-2 1.3 2 3.4 2.3-.8 1.7 1 .4 2.4h4.2l.4-2.4 1.7-1 2.3.8 2-3.4L19 12Z',
  shield: 'M12 3 4.5 6v5.5c0 4.5 3 8 7.5 9.5 4.5-1.5 7.5-5 7.5-9.5V6L12 3ZM9 12l2.2 2.2L15.5 10',
  history: 'M4 12a8 8 0 1 0 2.5-5.8M4 4v4.5h4.5M12 8v4.5l3 2',
  logout: 'M10 4H5v16h5M14 8l4 4-4 4M18 12H9',
  login: 'M14 4h5v16h-5M10 8l-4 4 4 4M6 12h9',
  heart: 'M12 20s-7.5-4.6-7.5-10A4.3 4.3 0 0 1 12 7.4 4.3 4.3 0 0 1 19.5 10c0 5.4-7.5 10-7.5 10Z',
  clock: 'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16ZM12 8v4.5l3 1.5',
  car: 'M4 16v-4l2-5h12l2 5v4M4 16h16M4 16v2h3v-2M17 16v2h3v-2M6.5 12h11M7.5 14h.01M16.5 14h.01',
  building: 'M5 21V4h9v17M14 9h5v12M3 21h18M8 8h3M8 12h3M8 16h3M16.5 13h.01M16.5 17h.01',
  phone: 'M8 3h8a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1ZM11 18h2',
  sofa: 'M5 11V8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v3M3 13a2 2 0 0 1 4 0v1h10v-1a2 2 0 0 1 4 0v5H3v-5ZM6 18v2M18 18v2',
  shirt: 'M8 4 3.5 6.5 5.5 11 8 10v10h8V10l2.5 1 2-4.5L16 4a4 4 0 0 1-8 0Z',
  briefcase: 'M4 8h16v11H4V8ZM9 8V5h6v3M4 13h16M11 13h2',
  wrench: 'M14.5 6.5a4 4 0 0 0 5 5L20 13l-7 7a2 2 0 0 1-3-3l7-7-1.5-1.5ZM5 5l3 3',
};

export type IconName = keyof typeof PATHS;

export default function Icon({ name, className = 'h-5 w-5' }: { name: IconName | string; className?: string }) {
  const d = PATHS[name] ?? PATHS.grid;

  return (
    <svg
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.75"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      className={`shrink-0 ${className}`}
    >
      <path d={d} />
    </svg>
  );
}

/** The icon for a category, by its slug. Unknown slugs get the grid. */
export function categoryIconName(slug: string): IconName {
  const map: Record<string, IconName> = {
    cars: 'car',
    'real-estate': 'building',
    electronics: 'phone',
    furniture: 'sofa',
    fashion: 'shirt',
    jobs: 'briefcase',
    services: 'wrench',
  };

  return map[slug] ?? 'grid';
}
