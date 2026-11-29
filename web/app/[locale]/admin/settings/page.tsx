'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Card, Field, Input, SectionTitle, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { settingGroup, settingLabel, settingType } from '@/lib/settings-labels';
import type { Setting } from '@/lib/types';

export default function AdminSettingsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [settings, setSettings] = useState<Setting[] | null>(null);
  const [draft, setDraft] = useState<Record<string, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/settings');

    if (!response.ok) {
      setSettings([]);

      return;
    }

    const body = (await response.json()) as { data: Setting[] };
    setSettings(body.data);
    setDraft(
      Object.fromEntries(
        body.data.map((setting) => [
          setting.key,
          typeof setting.value === 'object' ? JSON.stringify(setting.value) : String(setting.value),
        ]),
      ),
    );
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const save = async (setting: Setting) => {
    setError(null);
    setMessage(null);

    const raw = draft[setting.key] ?? '';
    let value: unknown = raw;

    if (setting.type === 'integer') value = Number(raw);
    if (setting.type === 'boolean') value = raw === 'true' || raw === '1';
    if (setting.type === 'json') {
      try {
        value = JSON.parse(raw);
      } catch {
        setError(`${setting.key}: JSON`);
        return;
      }
    }

    try {
      await apiJson(`/admin/settings/${setting.key}`, { method: 'PATCH', ...jsonBody({ value }) });
      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (settings === null) {
    return <Spinner label={t.loading} />;
  }

  const groups = Array.from(new Set(settings.map((setting) => setting.group)));

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.settings}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}
      {message === null ? null : <Alert tone="success">{message}</Alert>}

      {groups.map((group) => (
        <Card key={group} className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{settingGroup(group, locale)}</h2>
          {settings
            .filter((setting) => setting.group === group)
            .map((setting) => (
              <div key={setting.key} className="flex flex-wrap items-end gap-2">
                <Field label={settingLabel(setting.key, locale)} htmlFor={`setting-${setting.key}`} hint={settingType(setting.type, locale)}>
                  <Input
                    id={`setting-${setting.key}`}
                    value={draft[setting.key] ?? ''}
                    onChange={(event) => setDraft((current) => ({ ...current, [setting.key]: event.target.value }))}
                    className="w-72"
                  />
                </Field>
                <Button tone="secondary" onClick={() => void save(setting)}>
                  {t.save}
                </Button>
              </div>
            ))}
        </Card>
      ))}
    </div>
  );
}
