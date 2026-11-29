'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Button, Card, EmptyState, Field, SectionTitle, Spinner, StatusBadge, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Report } from '@/lib/types';

export default function AdminReportsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [reports, setReports] = useState<Report[] | null>(null);
  const [notes, setNotes] = useState<Record<number, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/reports?status=open');

    if (!response.ok) {
      setReports([]);

      return;
    }

    const body = (await response.json()) as { data: Report[] };
    setReports(body.data);
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const act = async (path: string, note: string) => {
    setBusy(true);
    setError(null);

    try {
      await apiJson(path, { method: 'POST', ...jsonBody({ note }) });
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    } finally {
      setBusy(false);
    }
  };

  if (reports === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.reports}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {reports.length === 0 ? (
        <EmptyState>{t.handled}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-3">
          {reports.map((report) => (
            <li key={report.id}>
              <Card className="flex flex-col gap-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="font-semibold text-ink">
                      {report.reason === null ? `#${report.id}` : localized(report.reason.name, locale)}
                    </p>
                    <p className="text-xs text-muted">
                      {t.postedOn}: {formatDate(report.created_at, locale)}
                    </p>
                  </div>
                  <StatusBadge status={report.status} locale={locale} />
                </div>

                {report.note === null ? null : <p className="text-sm text-body">{report.note}</p>}

                <Field label={t.note} htmlFor={`note-${report.id}`}>
                  <Textarea
                    id={`note-${report.id}`}
                    value={notes[report.id] ?? ''}
                    onChange={(event) => setNotes((current) => ({ ...current, [report.id]: event.target.value }))}
                  />
                </Field>

                <div className="flex flex-wrap gap-2">
                  <Button
                    disabled={busy}
                    onClick={() => void act(`/admin/reports/${report.id}/handle`, notes[report.id] ?? '')}
                  >
                    {t.handle}
                  </Button>
                  <Button
                    tone="danger"
                    disabled={busy}
                    onClick={() => void act(`/admin/reports/${report.id}/suspend`, notes[report.id] ?? '')}
                  >
                    {t.suspend}
                  </Button>
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}
