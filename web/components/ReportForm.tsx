'use client';

import { useEffect, useState } from 'react';
import { apiJson, apiFetch, jsonBody } from '@/lib/auth';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { useSession } from '@/lib/session';
import type { ReportReason } from '@/lib/types';
import { Alert, Button, Card, Field, Select, Textarea } from './ui';

export default function ReportForm({ adId, locale }: { adId: number; locale: Locale }) {
  const t = dictionary(locale);
  const { user, ready } = useSession();
  const [reasons, setReasons] = useState<ReportReason[]>([]);
  const [reasonId, setReasonId] = useState('');
  const [note, setNote] = useState('');
  const [done, setDone] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    void (async () => {
      const response = await apiFetch('/report-reasons');

      if (!response.ok) {
        return;
      }

      const body = (await response.json()) as { data: ReportReason[] };
      setReasons(body.data);
      setReasonId(body.data[0] === undefined ? '' : String(body.data[0].id));
    })();
  }, []);

  if (!ready) {
    return null;
  }

  if (user === null) {
    return <p className="text-sm text-muted">{t.needLogin}</p>;
  }

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setError(null);

    try {
      await apiJson(`/ads/${adId}/reports`, {
        method: 'POST',
        ...jsonBody({
          report_reason_id: reasonId === '' ? null : Number(reasonId),
          note: note === '' ? null : note,
        }),
      });

      setDone(true);
    } catch {
      setError(t.error);
    } finally {
      setBusy(false);
    }
  };

  return (
    <Card>
      <form onSubmit={submit} className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{t.reportTitle}</h2>

        {done ? <Alert tone="success">{t.reportSent}</Alert> : null}
        {error === null ? null : <Alert tone="error">{error}</Alert>}

        <Field label={t.reportReason} htmlFor="report-reason" required>
          <Select id="report-reason" value={reasonId} onChange={(event) => setReasonId(event.target.value)}>
            {reasons.map((reason) => (
              <option key={reason.id} value={reason.id}>
                {localized(reason.name, locale)}
              </option>
            ))}
          </Select>
        </Field>

        <Field label={t.reportNote} htmlFor="report-note">
          <Textarea id="report-note" value={note} onChange={(event) => setNote(event.target.value)} />
        </Field>

        <div>
          <Button type="submit" tone="danger" disabled={busy || reasons.length === 0}>
            {busy ? t.saving : t.send}
          </Button>
        </div>
      </form>
    </Card>
  );
}
