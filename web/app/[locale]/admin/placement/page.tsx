'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { sectionTypeLabel } from '@/lib/settings-labels';
import type { Category, HomePlacement, HomeSectionAdmin } from '@/lib/types';

export default function AdminPlacementPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [sections, setSections] = useState<HomeSectionAdmin[] | null>(null);
  const [placements, setPlacements] = useState<HomePlacement[]>([]);
  const [categories, setCategories] = useState<Category[]>([]);
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    const [sectionResponse, placementResponse, categoryResponse] = await Promise.all([
      apiFetch('/admin/home-sections'),
      apiFetch('/admin/home-placements'),
      apiFetch('/categories'),
    ]);

    if (sectionResponse.ok) {
      const body = (await sectionResponse.json()) as { data: HomeSectionAdmin[] };
      setSections(body.data);
    } else {
      setSections([]);
    }

    if (placementResponse.ok) {
      const body = (await placementResponse.json()) as { data: HomePlacement[] };
      setPlacements(body.data);
    }

    if (categoryResponse.ok) {
      const body = (await categoryResponse.json()) as { data: Category[] };
      setCategories(body.data);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const toggleSection = async (section: HomeSectionAdmin) => {
    try {
      await apiJson(`/admin/home-sections/${section.id}`, {
        method: 'PATCH',
        ...jsonBody({ is_visible: !section.is_visible }),
      });
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const addSection = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);

    try {
      await apiJson('/admin/home-sections', {
        method: 'POST',
        ...jsonBody({
          type: data.get('type'),
          title: { ar: data.get('title_ar'), en: data.get('title_en') || data.get('title_ar') },
          is_visible: true,
        }),
      });
      form.reset();
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (sections === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.placements}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      <Card className="flex flex-col gap-2">
        <h2 className="font-bold text-ink">{t.home}</h2>

        {sections.length === 0 ? (
          <EmptyState>{t.noResults}</EmptyState>
        ) : (
          <ul className="flex flex-col gap-1 text-sm">
            {sections.map((section) => (
              <li key={section.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-surface px-3 py-2">
                <span>
                  {localized(section.title, locale)} <span className="text-xs text-muted">({sectionTypeLabel(section.type, locale)} · {section.position})</span>
                </span>
                <div className="flex items-center gap-2">
                  <Badge tone={section.is_visible ? 'green' : 'neutral'}>{section.is_visible ? t.visible : t.hidden}</Badge>
                  <Button tone="secondary" onClick={() => void toggleSection(section)}>
                    {section.is_visible ? t.hide : t.show}
                  </Button>
                </div>
              </li>
            ))}
          </ul>
        )}

        <form onSubmit={addSection} className="flex flex-wrap items-end gap-2">
          <Field label={t.type} htmlFor="section-type" required>
            <select id="section-type" name="type" required className="rounded-xl border border-line px-3 py-2 text-sm">
              <option value="banner">{sectionTypeLabel('banner', locale)}</option>
              <option value="categories">{sectionTypeLabel('categories', locale)}</option>
              <option value="ads_slider">{sectionTypeLabel('ads_slider', locale)}</option>
              <option value="text_block">{sectionTypeLabel('text_block', locale)}</option>
            </select>
          </Field>
          <Field label={`${t.title} (عربي)`} htmlFor="section_title_ar" required>
            <Input id="section_title_ar" name="title_ar" required />
          </Field>
          <Field label={`${t.title} (English)`} htmlFor="section_title_en">
            <Input id="section_title_en" name="title_en" />
          </Field>
          <Button type="submit">{t.addSection}</Button>
        </form>
      </Card>

      <Card className="flex flex-col gap-2">
        <h2 className="font-bold text-ink">{t.placements}</h2>

        {placements.length === 0 ? (
          <p className="text-sm text-muted">{t.noResults}</p>
        ) : (
          <ul className="flex flex-col gap-1 text-sm">
            {placements.map((placement) => (
              <li key={placement.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-surface px-3 py-2">
                <span>
                  #{placement.position} {placement.ad === null ? '' : localized(placement.ad.title, locale)}
                </span>
                <span className="text-xs text-muted">
                  {formatDate(placement.starts_at, locale)} → {formatDate(placement.ends_at, locale)}
                  {placement.is_override ? ` · ${t.override}` : ''}
                </span>
              </li>
            ))}
          </ul>
        )}
      </Card>

      <p className="text-xs text-muted">
        {categories.length} {t.categories}
      </p>
    </div>
  );
}
