'use client';

import { useEffect, useState } from 'react';
import { Alert, Button, Card, Field, Input, SectionTitle, Select, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiJson, jsonBody } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { Location } from '@/lib/types';

export default function ProfilePage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const { user, ready, reload } = useSession();
  const [locations, setLocations] = useState<Location[]>([]);
  const [name, setName] = useState('');
  const [mobile, setMobile] = useState('');
  const [area, setArea] = useState('');
  const [locationId, setLocationId] = useState('');
  const [currentPassword, setCurrentPassword] = useState('');
  const [password, setPassword] = useState('');
  const [message, setMessage] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    if (user === null) {
      return;
    }

    setName(user.name ?? '');
    setMobile(user.mobile ?? '');
    setArea(user.area ?? '');
    setLocationId(user.location_id === null ? '' : String(user.location_id));
  }, [user]);

  useEffect(() => {
    void (async () => {
      try {
        const body = await apiJson<{ data: Location[] }>('/locations');
        setLocations(body.data);
      } catch {
        setLocations([]);
      }
    })();
  }, []);

  if (!ready || user === null) {
    return <Spinner label={t.loading} />;
  }

  const saveProfile = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setMessage(null);

    try {
      await apiJson('/me/profile', {
        method: 'PATCH',
        ...jsonBody({
          name: name === '' ? null : name,
          mobile,
          area,
          location_id: locationId === '' ? null : Number(locationId),
        }),
      });

      await reload();
      setMessage(t.saved);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  const savePassword = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);
    setMessage(null);

    try {
      await apiJson('/me/password', {
        method: 'PATCH',
        ...jsonBody({ current_password: currentPassword, password }),
      });

      setCurrentPassword('');
      setPassword('');
      setMessage(t.saved);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  const flat: Array<{ id: number; label: string }> = [];
  const walk = (items: Location[], depth = 0) => {
    items.forEach((item) => {
      flat.push({ id: item.id, label: `${'— '.repeat(depth)}${item.name.ar ?? item.name.en ?? ''}` });
      walk(item.children ?? [], depth + 1);
    });
  };
  walk(locations);

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.profile}</SectionTitle>

      {message === null ? null : <Alert tone="success">{message}</Alert>}
      {error === null ? null : <Alert tone="error">{error}</Alert>}

      <Card>
        <form onSubmit={saveProfile} className="flex flex-col gap-3">
          <Field label={t.name} htmlFor="name">
            <Input id="name" value={name} onChange={(event) => setName(event.target.value)} />
          </Field>
          <Field label={t.mobile} htmlFor="mobile" required>
            <Input id="mobile" value={mobile} onChange={(event) => setMobile(event.target.value)} required />
          </Field>
          <Field label={t.area} htmlFor="area" required>
            <Input id="area" value={area} onChange={(event) => setArea(event.target.value)} required />
          </Field>
          <Field label={t.location} htmlFor="location">
            <Select id="location" value={locationId} onChange={(event) => setLocationId(event.target.value)}>
              <option value="">{t.selectLocation}</option>
              {flat.map((location) => (
                <option key={location.id} value={location.id}>
                  {location.label}
                </option>
              ))}
            </Select>
          </Field>
          <Field label={t.email} htmlFor="email">
            <Input id="email" value={user.email} disabled />
          </Field>
          <div>
            <Button type="submit" disabled={busy}>
              {busy ? t.saving : t.save}
            </Button>
          </div>
        </form>
      </Card>

      <Card>
        <form onSubmit={savePassword} className="flex flex-col gap-3">
          <Field label={t.currentPassword} htmlFor="current-password" required>
            <Input
              id="current-password"
              type="password"
              value={currentPassword}
              onChange={(event) => setCurrentPassword(event.target.value)}
              required
            />
          </Field>
          <Field label={t.newPassword} htmlFor="new-password" required>
            <Input
              id="new-password"
              type="password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              required
            />
          </Field>
          <div>
            <Button type="submit" tone="secondary" disabled={busy}>
              {t.save}
            </Button>
          </div>
        </form>
      </Card>
    </div>
  );
}
