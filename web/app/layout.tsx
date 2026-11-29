import type { Metadata } from 'next';
import './globals.css';

export const metadata: Metadata = {
  title: { default: '4-DEAL', template: '%s · 4-DEAL' },
  description: '4-DEAL — منصة بيع وشراء بين الناس.',
  icons: { icon: '/brand/mark.svg' },
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return children;
}
