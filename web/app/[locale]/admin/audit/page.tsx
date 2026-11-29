'use client';

import { useCallback, useEffect, useState } from 'react';
import { Button, Card, EmptyState, Field, Input, SectionTitle, Spinner } from '@/components/ui';
import { apiFetch } from '@/lib/auth';
import { formatDateTime } from '@/lib/format';
import { dictionary, type Locale } from '@/lib/i18n';
import type { AuditLog } from '@/lib/types';

export default function AdminAuditPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [logs, setLogs] = useState<AuditLog[] | null>(null);
  const [action, setAction] = useState('');
  const [from, setFrom] = useState('');
  const [to, setTo] = useState('');

  const load = useCallback(async () => {
    const query = new URLSearchParams();

    if (action !== '') query.set('action', action);
    if (from !== '') query.set('from', from);
    if (to !== '') query.set('to', to);

    const response = await apiFetch(`/admin/audit-logs?${query.toString()}`);

    if (!response.ok) {
      setLogs([]);

      return;
    }

    const body = (await response.json()) as { data: AuditLog[] };
    setLogs(body.data);
  }, [action, from, to]);

  useEffect(() => {
    void load();
  }, [load]);

  if (logs === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.auditLog}</SectionTitle>

      <form
        onSubmit={(event) => {
          event.preventDefault();
          void load();
        }}
        className="flex flex-wrap items-end gap-2"
      >
        <Field label={t.auditAction} htmlFor="action">
          <Input id="action" value={action} onChange={(event) => setAction(event.target.value)} />
        </Field>
        <Field label={t.dateFrom} htmlFor="from">
          <Input id="from" type="date" value={from} onChange={(event) => setFrom(event.target.value)} />
        </Field>
        <Field label={t.dateTo} htmlFor="to">
          <Input id="to" type="date" value={to} onChange={(event) => setTo(event.target.value)} />
        </Field>
        <Button type="submit" tone="secondary">
          {t.search}
        </Button>
      </form>

      {logs.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {logs.map((log) => (
            <li key={log.id}>
              <Card className="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span className="font-mono text-ink">{log.action}</span>
                <span className="text-muted">
                  {log.actor_id === null ? '—' : `#${log.actor_id}`} · {log.target_type ?? ''} {log.target_id ?? ''}
                </span>
                <span className="text-xs text-muted">{formatDateTime(log.created_at, locale)}</span>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
