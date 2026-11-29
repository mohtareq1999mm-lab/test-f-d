'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Partner } from '@/lib/types';

export default function AdminPartnersPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [partners, setPartners] = useState<Partner[] | null>(null);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/partners');

    if (!response.ok) {
      setPartners([]);

      return;
    }

    const body = (await response.json()) as { data: Partner[] };
    setPartners(body.data);
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const create = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    setError(null);
    const data = new FormData(form);

    try {
      await apiJson('/admin/partners', {
        method: 'POST',
        ...jsonBody({
          name: { ar: data.get('name_ar'), en: data.get('name_en') || data.get('name_ar') },
          slug: data.get('slug') || null,
          note: data.get('note') || null,
        }),
      });

      form.reset();
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (partners === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.partners}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {partners.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {partners.map((partner) => (
            <li key={partner.id}>
              <Card className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p className="font-semibold text-ink">{localized(partner.name, locale)}</p>
                  {partner.note === null ? null : <p className="text-xs text-muted">{partner.note}</p>}
                </div>
                <div className="flex items-center gap-2">
                  {partner.coupons === undefined ? null : (
                    <span className="text-xs text-muted">
                      {t.coupons}: {partner.coupons.total} · {t.used}: {partner.coupons.used}
                    </span>
                  )}
                  <Badge tone={partner.is_active ? 'green' : 'neutral'}>{partner.is_active ? t.active : t.inactive}</Badge>
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}

      <Card>
        <form onSubmit={create} className="flex flex-wrap items-end gap-2">
          <Field label={`${t.name} (عربي)`} htmlFor="partner_ar" required>
            <Input id="partner_ar" name="name_ar" required />
          </Field>
          <Field label={`${t.name} (English)`} htmlFor="partner_en">
            <Input id="partner_en" name="name_en" />
          </Field>
          <Field label={t.slug} htmlFor="partner_slug">
            <Input id="partner_slug" name="slug" />
          </Field>
          <Field label={t.note} htmlFor="partner_note">
            <Textarea id="partner_note" name="note" className="min-h-10" />
          </Field>
          <Button type="submit">{t.addPartner}</Button>
        </form>
      </Card>
    </div>
  );
}
