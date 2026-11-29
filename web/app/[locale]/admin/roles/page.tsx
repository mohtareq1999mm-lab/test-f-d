'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import { permissionLabel } from '@/lib/settings-labels';
import type { Role } from '@/lib/types';

export default function AdminRolesPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [roles, setRoles] = useState<Role[] | null>(null);
  const [permissions, setPermissions] = useState<Record<string, string>>({});
  const [name, setName] = useState('');
  const [chosen, setChosen] = useState<string[]>([]);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/roles');

    if (!response.ok) {
      setRoles([]);

      return;
    }

    const body = (await response.json()) as { data: Role[] };
    setRoles(body.data);
  }, []);

  useEffect(() => {
    void load();
    void (async () => {
      const response = await apiFetch('/admin/permissions');

      if (response.ok) {
        const body = (await response.json()) as { data: Record<string, string> };
        setPermissions(body.data);
      }
    })();
  }, [load]);

  const create = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);

    try {
      await apiJson('/admin/roles', { method: 'POST', ...jsonBody({ name, permissions: chosen }) });
      setName('');
      setChosen([]);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (roles === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.roles}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {roles.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {roles.map((role) => (
            <li key={role.id}>
              <Card>
                <p className="font-semibold text-ink">{role.name}</p>
                <p className="text-xs text-muted">{(role.permissions ?? []).join(' · ')}</p>
              </Card>
            </li>
          ))}
        </ul>
      )}

      <Card>
        <form onSubmit={create} className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{t.create}</h2>
          <Field label={t.name} htmlFor="role-name" required hint={t.roleNameHint}>
            <Input id="role-name" value={name} onChange={(event) => setName(event.target.value)} required />
          </Field>

          <div className="flex flex-wrap gap-2">
            {Object.entries(permissions).map(([permission]) => (
              <label key={permission} className="flex items-center gap-2 rounded-full border border-line px-3 py-1 text-xs">
                <input
                  type="checkbox"
                  checked={chosen.includes(permission)}
                  onChange={(event) =>
                    setChosen((current) =>
                      event.target.checked ? [...current, permission] : current.filter((item) => item !== permission),
                    )
                  }
                />
                {permission}
                <span className="text-muted">{permissionLabel(permission, locale)}</span>
              </label>
            ))}
          </div>

          <div>
            <Button type="submit" disabled={name === '' || chosen.length === 0}>
              {t.create}
            </Button>
          </div>
        </form>
      </Card>
    </div>
  );
}
