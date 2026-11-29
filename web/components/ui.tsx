import Link from 'next/link';
import type { ReactNode } from 'react';
import Icon from '@/components/Icon';
import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';

type Tone = 'primary' | 'secondary' | 'ghost' | 'danger';

const tones: Record<Tone, string> = {
  primary: 'bg-accent text-white shadow-(--shadow-cta) hover:bg-accent-strong hover:-translate-y-px disabled:bg-accent/60 disabled:shadow-none',
  secondary: 'border border-line bg-card text-ink shadow-sm hover:border-ink/40 hover:bg-surface',
  ghost: 'text-ink hover:bg-ink/5',
  danger: 'border border-red-200 bg-red-50 text-red-700 hover:bg-red-100',
};

export function Button({
  children,
  tone = 'primary',
  type = 'button',
  onClick,
  disabled,
  className = '',
  ...rest
}: {
  children: ReactNode;
  tone?: Tone;
  type?: 'button' | 'submit';
  onClick?: () => void;
  disabled?: boolean;
  className?: string;
} & Record<string, unknown>) {
  return (
    <button
      type={type}
      onClick={onClick}
      disabled={disabled}
      className={`inline-flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-bold transition active:translate-y-px disabled:cursor-not-allowed ${tones[tone]} ${className}`}
      {...rest}
    >
      {children}
    </button>
  );
}

export function LinkButton({
  href,
  children,
  tone = 'secondary',
  className = '',
}: {
  href: string;
  children: ReactNode;
  tone?: Tone;
  className?: string;
}) {
  return (
    <Link
      href={href}
      className={`inline-flex items-center justify-center gap-2 rounded-full px-5 py-2.5 text-sm font-bold transition active:translate-y-px ${tones[tone]} ${className}`}
    >
      {children}
    </Link>
  );
}

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
  return <div className={`rounded-3xl border border-line/70 bg-card p-5 shadow-(--shadow-soft) ${className}`}>{children}</div>;
}

export function SectionTitle({ children, action, as = 'h1' }: { children: ReactNode; action?: ReactNode; as?: 'h1' | 'h2' }) {
  const Heading = as;

  return (
    <div className="mb-5 flex items-center justify-between gap-3">
      <Heading className="flex items-center gap-3 font-display text-2xl font-bold tracking-tight text-ink sm:text-3xl">
        <span aria-hidden="true" className="h-7 w-1.5 rounded-full bg-accent" />
        {children}
      </Heading>
      {action}
    </div>
  );
}

export function Field({
  label,
  htmlFor,
  error,
  hint,
  children,
  required,
  className = '',
}: {
  label: string;
  htmlFor?: string;
  error?: string | string[];
  hint?: string;
  children: ReactNode;
  required?: boolean;
  className?: string;
}) {
  const message = Array.isArray(error) ? error[0] : error;

  return (
    <div className={`flex flex-col gap-1.5 ${className}`}>
      <label htmlFor={htmlFor} className="text-sm font-semibold text-ink">
        {label}
        {required ? <span className="text-accent"> *</span> : null}
      </label>
      {children}
      {hint === undefined ? null : <p className="text-xs text-muted">{hint}</p>}
      {message === undefined ? null : <p className="text-xs font-medium text-red-600">{message}</p>}
    </div>
  );
}

const controlClass =
  'w-full rounded-2xl border border-line bg-card px-4 py-2.5 text-sm text-ink outline-none transition placeholder:text-muted/80 hover:border-ink/30 focus:border-accent focus:ring-4 focus:ring-accent/15 disabled:bg-surface';

export function Input(props: React.InputHTMLAttributes<HTMLInputElement>) {
  return <input {...props} className={`${controlClass} ${props.className ?? ''}`} />;
}

export function Textarea(props: React.TextareaHTMLAttributes<HTMLTextAreaElement>) {
  return <textarea {...props} className={`${controlClass} min-h-24 ${props.className ?? ''}`} />;
}

export function Select(props: React.SelectHTMLAttributes<HTMLSelectElement>) {
  return <select {...props} className={`${controlClass} ${props.className ?? ''}`} />;
}

export function Alert({
  tone = 'info',
  children,
}: {
  tone?: 'info' | 'success' | 'error';
  children: ReactNode;
}) {
  const tones = {
    info: 'border-ink/10 bg-ink/5 text-ink',
    success: 'border-green-200 bg-green-50 text-green-800',
    error: 'border-red-200 bg-red-50 text-red-700',
  } as const;

  return <div className={`rounded-2xl border px-4 py-3 text-sm font-medium ${tones[tone]}`}>{children}</div>;
}

export function Badge({ tone = 'neutral', children }: { tone?: 'neutral' | 'accent' | 'ink' | 'green' | 'red' | 'amber'; children: ReactNode }) {
  const tones = {
    neutral: 'bg-surface text-body',
    accent: 'bg-accent/10 text-accent-strong',
    ink: 'bg-ink text-white',
    green: 'bg-green-100 text-green-800',
    red: 'bg-red-100 text-red-700',
    amber: 'bg-amber-100 text-amber-800',
  } as const;

  return <span className={`inline-flex items-center rounded-full px-3 py-1 text-xs font-bold ${tones[tone]}`}>{children}</span>;
}

const statusTones: Record<string, 'neutral' | 'accent' | 'ink' | 'green' | 'red' | 'amber'> = {
  pending: 'amber',
  live: 'green',
  approved: 'green',
  active: 'green',
  paused: 'neutral',
  rejected: 'red',
  suspended: 'red',
  expired: 'neutral',
  open: 'amber',
  handled: 'green',
  unused: 'neutral',
  reserved: 'amber',
  used: 'green',
};

export function StatusBadge({ status, locale }: { status: string; locale: Locale }) {
  const t = dictionary(locale);
  const label = (t as Record<string, string>)[status] ?? status;

  return <Badge tone={statusTones[status] ?? 'neutral'}>{label}</Badge>;
}

export function EmptyState({ children, action }: { children: ReactNode; action?: ReactNode }) {
  return (
    <div className="flex flex-col items-center gap-3 rounded-3xl border border-dashed border-ink/20 bg-card px-6 py-12 text-center text-sm text-muted">
      <span aria-hidden="true" className="flex h-12 w-12 items-center justify-center rounded-full bg-accent-soft text-accent-strong">
        <Icon name="search" className="h-6 w-6" />
      </span>
      <p className="max-w-sm text-base text-body">{children}</p>
      {action}
    </div>
  );
}

export function Skeleton({ className = '' }: { className?: string }) {
  return <div aria-hidden="true" className={`animate-pulse rounded-2xl bg-line/60 ${className}`} />;
}

/** Loading state: grey placeholder blocks in the shape of the page, with the label for screen readers. */
export function Spinner({ label }: { label: string }) {
  return (
    <div className="flex flex-col gap-4 py-4" role="status">
      <span className="sr-only">{label}</span>
      <Skeleton className="h-8 w-48" />
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {[0, 1, 2].map((item) => (
          <Skeleton key={item} className="h-28" />
        ))}
      </div>
      <Skeleton className="h-24" />
    </div>
  );
}

export function Pagination({
  locale,
  page,
  lastPage,
  basePath,
  query,
}: {
  locale: Locale;
  page: number;
  lastPage: number;
  basePath: string;
  query: Record<string, string | undefined>;
}) {
  const t = dictionary(locale);

  if (lastPage <= 1) {
    return null;
  }

  const href = (target: number) => {
    const params = new URLSearchParams();

    Object.entries({ ...query, page: String(target) }).forEach(([key, value]) => {
      if (value !== undefined && value !== '') {
        params.set(key, value);
      }
    });

    return `${basePath}?${params.toString()}`;
  };

  return (
    <nav className="mt-8 flex items-center justify-center gap-3 text-sm" aria-label="pagination">
      {page > 1 ? <LinkButton href={href(page - 1)}>{t.previous}</LinkButton> : null}
      <span className="text-muted">
        {t.page} {page} {t.of} {lastPage}
      </span>
      {page < lastPage ? <LinkButton href={href(page + 1)}>{t.next}</LinkButton> : null}
    </nav>
  );
}

/** A translatable name with the current language applied. */
export function Name({ value, locale }: { value: Record<string, string> | null | undefined; locale: Locale }) {
  return <>{localized(value, locale)}</>;
}

export function Money({ value, locale }: { value: string | number | null | undefined; locale: Locale }) {
  return <>{formatPrice(value, locale) ?? dictionary(locale).negotiable}</>;
}
