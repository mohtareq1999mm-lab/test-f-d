'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner, Textarea } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Page } from '@/lib/types';

export default function AdminPagesPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [pages, setPages] = useState<Page[] | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [editing, setEditing] = useState<Page | null>(null);
  const [saved, setSaved] = useState(false);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/pages');

    if (!response.ok) {
      setPages([]);

      return;
    }

    const body = (await response.json()) as { data: Page[] };
    setPages(body.data);
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const create = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    setError(null);
    const data = new FormData(form);

    setSaved(false);

    try {
      const content = {
        title: { ar: data.get('title_ar'), en: data.get('title_en') || data.get('title_ar') },
        body: { ar: data.get('body_ar'), en: data.get('body_en') || data.get('body_ar') },
      };

      if (editing === null) {
        await apiJson('/admin/pages', { method: 'POST', ...jsonBody({ slug: data.get('slug'), ...content }) });
      } else {
        await apiJson(`/admin/pages/${editing.id}`, { method: 'PATCH', ...jsonBody(content) });
        setEditing(null);
      }

      form.reset();
      setSaved(true);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const publish = async (page: Page) => {
    try {
      await apiJson(`/admin/pages/${page.id}/publish`, {
        method: 'POST',
        ...jsonBody({ is_published: !page.is_published }),
      });
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (pages === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.pages}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}
      {saved ? <Alert tone="success">{t.saved}</Alert> : null}

      {pages.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {pages.map((page) => (
            <li key={page.id}>
              <Card className="flex flex-wrap items-center justify-between gap-2">
                <div>
                  <p className="font-semibold text-ink">{localized(page.title, locale)}</p>
                  <p className="text-xs text-muted">/{page.slug} · v{page.version}</p>
                </div>
                <div className="flex items-center gap-2">
                  <Badge tone={page.is_published ? 'green' : 'neutral'}>{page.is_published ? t.published : t.unpublished}</Badge>
                  <Button tone="secondary" onClick={() => setEditing(page)}>
                    {t.edit}
                  </Button>
                  <Button tone="secondary" onClick={() => void publish(page)}>
                    {page.is_published ? t.disable : t.publish}
                  </Button>
                </div>
              </Card>
            </li>
          ))}
        </ul>
      )}

      <Card>
        <form key={editing?.id ?? 'new'} onSubmit={create} className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{editing === null ? t.addPage : `${t.edit}: /${editing.slug}`}</h2>
          <div className="grid grid-cols-2 gap-2">
            <Field label={t.slug} htmlFor="page_slug" required>
              <Input id="page_slug" name="slug" required defaultValue={editing?.slug ?? ''} disabled={editing !== null} />
            </Field>
            <Field label={`${t.title} (عربي)`} htmlFor="page_title_ar" required>
              <Input id="page_title_ar" name="title_ar" required defaultValue={editing?.title.ar ?? ''} />
            </Field>
            <Field label={`${t.title} (English)`} htmlFor="page_title_en">
              <Input id="page_title_en" name="title_en" defaultValue={editing?.title.en ?? ''} />
            </Field>
            <Field label={`${t.body} (عربي)`} htmlFor="page_body_ar" required>
              <Textarea id="page_body_ar" name="body_ar" required defaultValue={editing?.body.ar ?? ''} />
            </Field>
            <Field label={`${t.body} (English)`} htmlFor="page_body_en">
              <Textarea id="page_body_en" name="body_en" defaultValue={editing?.body.en ?? ''} />
            </Field>
          </div>
          <div>
            <Button type="submit">{editing === null ? t.create : t.save}</Button>
            {editing === null ? null : (
              <Button type="button" tone="secondary" onClick={() => setEditing(null)} className="ms-2">
                {t.cancel}
              </Button>
            )}
          </div>
        </form>
      </Card>
    </div>
  );
}
