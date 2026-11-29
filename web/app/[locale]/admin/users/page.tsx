'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner, StatusBadge } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, type Locale } from '@/lib/i18n';
import type { Paginated, Role, User } from '@/lib/types';

export default function AdminUsersPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [users, setUsers] = useState<User[] | null>(null);
  const [roles, setRoles] = useState<Role[]>([]);
  const [query, setQuery] = useState('');
  const [draft, setDraft] = useState<Record<number, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const load = useCallback(async (term: string) => {
    const response = await apiFetch(`/admin/users${term === '' ? '' : `?q=${encodeURIComponent(term)}`}`);

    if (!response.ok) {
      setUsers([]);

      return;
    }

    const body = (await response.json()) as Paginated<User>;
    setUsers(body.data);
    setDraft(Object.fromEntries(body.data.map((user) => [user.id, (user.roles ?? []).join(',')])));
  }, []);

  useEffect(() => {
    void load('');
  }, [load]);

  useEffect(() => {
    void (async () => {
      const response = await apiFetch('/admin/roles');

      if (response.ok) {
        const body = (await response.json()) as { data: Role[] };
        setRoles(body.data);
      }
    })();
  }, []);

  const act = async (path: string, body: unknown, method = 'POST') => {
    setBusy(true);
    setError(null);

    try {
      await apiJson(path, { method, ...jsonBody(body) });
      await load(query);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  if (users === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.users}</SectionTitle>

      <form
        onSubmit={(event) => {
          event.preventDefault();
          void load(query);
        }}
        className="flex items-end gap-2 rounded-3xl border border-line/70 bg-card p-4 shadow-(--shadow-soft) [&>div]:flex-1"
      >
        <Field label={t.search} htmlFor="q">
          <Input id="q" value={query} onChange={(event) => setQuery(event.target.value)} placeholder={t.searchUsers} />
        </Field>
        <Button type="submit" tone="secondary">
          {t.search}
        </Button>
      </form>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {users.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {users.map((user) => (
            <li key={user.id}>
              <Card className="flex flex-col gap-2">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-3">
                    <span aria-hidden="true" className="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-ink font-bold text-white">
                      {(user.name ?? '#').trim().charAt(0)}
                    </span>
                    <div>
                    <p className="font-semibold text-ink">{user.name ?? `#${user.id}`}</p>
                    <p className="text-xs text-muted">
                      {user.email} · {user.mobile ?? ''}
                    </p>
                    <p className="text-xs text-muted">
                      {formatDate(user.created_at ?? null, locale)}
                    </p>
                    </div>
                  </div>
                  <StatusBadge status={user.status} locale={locale} />
                </div>

                <Field label={t.roles} htmlFor={`roles-${user.id}`} hint={roles.length === 0 ? undefined : roles.map((role) => role.name).join(' · ')}>
                  <Input
                    id={`roles-${user.id}`}
                    value={draft[user.id] ?? ''}
                    onChange={(event) => setDraft((current) => ({ ...current, [user.id]: event.target.value }))}
                  />
                </Field>

                <div className="flex flex-wrap gap-2">
                  <Button
                    disabled={busy}
                    onClick={() =>
                      void act(
                        `/admin/users/${user.id}/roles`,
                        {
                          roles: (draft[user.id] ?? '')
                            .split(',')
                            .map((role) => role.trim())
                            .filter((role) => role !== ''),
                        },
                        'PUT',
                      )
                    }
                  >
                    {t.assignRoles}
                  </Button>

                  {user.status === 'suspended' ? null : (
                    <Button tone="danger" disabled={busy} onClick={() => void act(`/admin/users/${user.id}/suspend`, {})}>
                      {t.suspendUser}
                    </Button>
                  )}
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
