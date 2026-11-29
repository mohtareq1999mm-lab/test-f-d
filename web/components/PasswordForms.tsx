'use client';

import Link from 'next/link';
import { useRouter, useSearchParams } from 'next/navigation';
import { useState } from 'react';
import { ApiError } from '@/lib/api';
import { apiJson, jsonBody } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { Alert, Button, Card, Field, Input } from './ui';

/** The forgot-password request and the code plus new password that finishes it. */
export default function PasswordForms({ locale, mode }: { locale: Locale; mode: 'forgot' | 'reset' }) {
  const t = dictionary(locale);
  const router = useRouter();
  const params = useSearchParams();
  const [email, setEmail] = useState(params.get('email') ?? '');
  const [code, setCode] = useState('');
  const [password, setPassword] = useState('');
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setMessage(null);

    try {
      if (mode === 'forgot') {
        await apiJson('/auth/password/forgot', { method: 'POST', ...jsonBody({ email }) });
        router.push(`/${locale}/reset?email=${encodeURIComponent(email)}`);
      } else {
        await apiJson('/auth/password/reset', { method: 'POST', ...jsonBody({ email, code, password }) });
        router.push(`/${locale}/login`);
      }
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Card className="mx-auto flex w-full max-w-md flex-col gap-4">
      <h1 className="text-2xl font-bold text-ink">{mode === 'forgot' ? t.forgotPassword : t.resetPassword}</h1>

      {message === null ? null : <Alert tone="success">{message}</Alert>}
      {error === null ? null : <Alert tone="error">{error}</Alert>}

      <form onSubmit={submit} className="flex flex-col gap-3">
        <Field label={t.email} htmlFor="email" required>
          <Input id="email" type="email" value={email} onChange={(event) => setEmail(event.target.value)} required />
        </Field>

        {mode === 'reset' ? (
          <>
            <Field label={t.code} htmlFor="code" required>
              <Input id="code" inputMode="numeric" value={code} onChange={(event) => setCode(event.target.value)} required />
            </Field>
            <Field label={t.newPassword} htmlFor="password" required>
              <Input id="password" type="password" value={password} onChange={(event) => setPassword(event.target.value)} required />
            </Field>
          </>
        ) : null}

        <Button type="submit" disabled={busy}>
          {busy ? t.loading : mode === 'forgot' ? t.sendCode : t.resetPassword}
        </Button>
      </form>

      <Link href={`/${locale}/login`} className="text-sm text-muted">
        {t.login}
      </Link>
    </Card>
  );
}
