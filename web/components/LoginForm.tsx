'use client';

import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useState } from 'react';
import { signIn, signInWithGoogle } from '@/lib/auth';
import { ApiError } from '@/lib/api';
import { dictionary, type Locale } from '@/lib/i18n';
import GoogleButton from './GoogleButton';
import { Alert, Button, Card, Field, Input } from './ui';

export default function LoginForm({ locale }: { locale: Locale }) {
  const t = dictionary(locale);
  const router = useRouter();
  const params = useSearchParams();
  const next = params.get('next') ?? `/${locale}/my`;
  const [identifier, setIdentifier] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);

    try {
      await signIn(identifier, password);
      router.replace(next.startsWith('/') ? next : `/${locale}/my`);
      router.refresh();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  const google = async (idToken: string) => {
    setError(null);

    try {
      const session = await signInWithGoogle(idToken);
      // A first-time Google user still owes the mobile number and the area.
      router.replace(session.data.needs_profile_details ? `/${locale}/my/profile` : next.startsWith('/') ? next : `/${locale}/my`);
      router.refresh();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  return (
    <Card className="mx-auto flex w-full max-w-md flex-col gap-4">
      <h1 className="text-2xl font-bold text-ink">{t.signInTitle}</h1>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      <form onSubmit={submit} className="flex flex-col gap-3">
        <Field label={`${t.email} / ${t.mobile}`} htmlFor="identifier" required>
          <Input
            id="identifier"
            name="identifier"
            autoComplete="username"
            value={identifier}
            onChange={(event) => setIdentifier(event.target.value)}
            required
          />
        </Field>

        <Field label={t.password} htmlFor="password" required>
          <Input
            id="password"
            name="password"
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            required
          />
        </Field>

        <Button type="submit" disabled={busy}>
          {busy ? t.loading : t.login}
        </Button>
      </form>

      <div className="flex flex-wrap items-center justify-between gap-2 text-sm">
        <Link href={`/${locale}/forgot`} className="text-accent-strong">
          {t.forgotPassword}
        </Link>
        <Link href={`/${locale}/register`} className="text-muted">
          {t.register}
        </Link>
      </div>
      <GoogleButton locale={locale} onToken={google} />
    </Card>
  );
}
