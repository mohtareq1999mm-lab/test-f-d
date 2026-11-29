'use client';

import Link from 'next/link';
import { useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import { apiJson, jsonBody, signIn } from '@/lib/auth';
import { ApiError } from '@/lib/api';
import { dictionary, type Locale } from '@/lib/i18n';
import { Alert, Button, Card, Field, Input } from './ui';

export default function RegisterForm({ locale }: { locale: Locale }) {
  const t = dictionary(locale);
  const router = useRouter();
  const [termsVersion, setTermsVersion] = useState<string | null>(null);
  const [step, setStep] = useState<'form' | 'code'>('form');
  const [email, setEmail] = useState('');
  const [mobile, setMobile] = useState('');
  const [area, setArea] = useState('');
  const [password, setPassword] = useState('');
  const [code, setCode] = useState('');
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    void (async () => {
      try {
        const body = await apiJson<{ data: { terms_version: string } }>('/config');
        setTermsVersion(body.data.terms_version);
      } catch {
        setTermsVersion(null);
      }
    })();
  }, []);

  const register = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setErrors({});

    try {
      await apiJson('/auth/register', {
        method: 'POST',
        ...jsonBody({
          email,
          mobile,
          password,
          area,
          terms_version: termsVersion ?? '1',
        }),
      });

      setStep('code');
      setMessage(t.sendCode);
    } catch (caught) {
      setErrors(caught instanceof ApiError ? caught.errors : {});
      setMessage(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  const verify = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setErrors({});

    try {
      await apiJson('/auth/register/verify', { method: 'POST', ...jsonBody({ email, code }) });
      try {
        await signIn(email, password);
        router.replace(`/${locale}/my`);
      } catch {
        router.replace(`/${locale}/login`);
      }
    } catch (caught) {
      setErrors(caught instanceof ApiError ? caught.errors : {});
      setMessage(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  const resend = async () => {
    setBusy(true);

    try {
      await apiJson('/auth/register/resend', { method: 'POST', ...jsonBody({ email }) });
      setMessage(t.sendCode);
    } catch {
      setMessage(t.error);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Card className="mx-auto flex w-full max-w-md flex-col gap-4">
      <h1 className="text-2xl font-bold text-ink">{t.registerTitle}</h1>

      {message === null ? null : <Alert tone={Object.keys(errors).length > 0 ? 'error' : 'info'}>{message}</Alert>}

      {step === 'form' ? (
        <form onSubmit={register} className="flex flex-col gap-3">
          <Field label={t.email} htmlFor="email" error={errors.email} required>
            <Input id="email" type="email" autoComplete="email" value={email} onChange={(event) => setEmail(event.target.value)} required />
          </Field>

          <Field label={t.mobile} htmlFor="mobile" error={errors.mobile} required hint="+201000000000">
            <Input id="mobile" inputMode="tel" value={mobile} onChange={(event) => setMobile(event.target.value)} required />
          </Field>

          <Field label={t.area} htmlFor="area" error={errors.area} required>
            <Input id="area" value={area} onChange={(event) => setArea(event.target.value)} required />
          </Field>

          <Field label={t.password} htmlFor="password" error={errors.password} required hint="8 حروف على الأقل، فيها حروف وأرقام">
            <Input id="password" type="password" autoComplete="new-password" value={password} onChange={(event) => setPassword(event.target.value)} required />
          </Field>

          <Button type="submit" disabled={busy}>
            {busy ? t.loading : t.register}
          </Button>
        </form>
      ) : (
        <form onSubmit={verify} className="flex flex-col gap-3">
          <Field label={t.code} htmlFor="code" error={errors.code} required>
            <Input id="code" inputMode="numeric" value={code} onChange={(event) => setCode(event.target.value)} required />
          </Field>

          <Button type="submit" disabled={busy}>
            {busy ? t.loading : t.verify}
          </Button>

          <Button tone="secondary" onClick={resend} disabled={busy}>
            {t.resendCode}
          </Button>
        </form>
      )}

      <Link href={`/${locale}/login`} className="text-sm text-muted">
        {t.login}
      </Link>
    </Card>
  );
}
