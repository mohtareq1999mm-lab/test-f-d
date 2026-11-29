import Link from 'next/link';

export default function NotFound() {
  return (
    <div className="mx-auto flex max-w-md flex-col items-center gap-4 py-20 text-center">
      <p className="font-display text-5xl font-bold text-ink">404</p>
      <p className="text-body">الصفحة مش موجودة / Page not found</p>
      <Link href="/ar" className="rounded-full bg-accent px-5 py-2 text-sm font-semibold text-white">
        الرئيسية
      </Link>
    </div>
  );
}
