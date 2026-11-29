'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatDate } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import { sectionTypeLabel } from '@/lib/settings-labels';
import type { Category, HomePlacement, HomeSectionAdmin } from '@/lib/types';

type QueueEntry = {
  id: number;
  position: number;
  ad: { id: number; title: Record<string, string> | null; is_pinned: boolean };
};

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

  const ar = locale === 'ar';
  const [queueCategory, setQueueCategory] = useState('');
  const [queue, setQueue] = useState<QueueEntry[]>([]);
  const [eligible, setEligible] = useState<Array<{ id: number; title: Record<string, string> }>>([]);
  const [notice, setNotice] = useState<string | null>(null);

  const flatCategories = categories.flatMap((category) => [category, ...(category.children ?? [])]);

  const loadQueue = useCallback(async (categoryId: string) => {
    if (categoryId === '') {
      setQueue([]);

      return;
    }

    const response = await apiFetch(`/admin/categories/${categoryId}/queue`);

    if (response.ok) {
      const body = (await response.json()) as { data: QueueEntry[] };
      setQueue(body.data);
    }
  }, []);

  useEffect(() => {
    void (async () => {
      const response = await apiFetch('/admin/home-placements/eligible');

      if (response.ok) {
        const body = (await response.json()) as { data: Array<{ id: number; title: Record<string, string> }> };
        setEligible(body.data);
      }
    })();
  }, []);

  const moveEntry = async (entry: QueueEntry, position: number) => {
    try {
      await apiJson(`/admin/queue/${entry.id}`, { method: 'PATCH', ...jsonBody({ position }) });
      setNotice(ar ? 'اتغيّر الترتيب' : 'Order updated');
      await loadQueue(queueCategory);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const pinAd = async (entry: QueueEntry) => {
    try {
      await apiJson(`/admin/ads/${entry.ad.id}/pin`, { method: 'PATCH', ...jsonBody({ pinned: !entry.ad.is_pinned }) });
      setNotice(entry.ad.is_pinned ? (ar ? 'اتشال التثبيت' : 'Unpinned') : ar ? 'اتثبّت الإعلان' : 'Pinned');
      await loadQueue(queueCategory);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const addOverride = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    const data = new FormData(form);

    try {
      await apiJson('/admin/home-placements', {
        method: 'POST',
        ...jsonBody({
          ad_id: Number(data.get('ad_id')),
          starts_at: new Date(String(data.get('starts_at'))).toISOString(),
          ends_at: new Date(String(data.get('ends_at'))).toISOString(),
          is_override: true,
        }),
      });
      form.reset();
      setNotice(ar ? 'اتضاف التمييز على الرئيسية' : 'Override placement added');
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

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
      {notice === null ? null : <Alert tone="info">{notice}</Alert>}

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

      <Card className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{ar ? 'تمييز يدوي على الرئيسية' : 'Manual home override'}</h2>
        <form onSubmit={addOverride} className="flex flex-wrap items-end gap-3">
          <Field label={ar ? 'الإعلان' : 'Ad'} htmlFor="override-ad" required>
            <select id="override-ad" name="ad_id" required className="rounded-xl border border-line px-3 py-2 text-sm">
              <option value="">{ar ? 'اختار إعلان' : 'Choose an ad'}</option>
              {eligible.map((ad) => (
                <option key={ad.id} value={ad.id}>
                  {localized(ad.title, locale)}
                </option>
              ))}
            </select>
          </Field>
          <Field label={ar ? 'من' : 'From'} htmlFor="override-from" required>
            <Input id="override-from" name="starts_at" type="datetime-local" required />
          </Field>
          <Field label={ar ? 'إلى' : 'To'} htmlFor="override-to" required>
            <Input id="override-to" name="ends_at" type="datetime-local" required />
          </Field>
          <Button type="submit">{ar ? 'ضيف التمييز' : 'Add override'}</Button>
        </form>
      </Card>

      <Card className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{ar ? 'طابور القسم' : 'Category queue'}</h2>
        <Field label={t.category} htmlFor="queue-category">
          <select
            id="queue-category"
            value={queueCategory}
            onChange={(event) => {
              setQueueCategory(event.target.value);
              void loadQueue(event.target.value);
            }}
            className="rounded-xl border border-line px-3 py-2 text-sm"
          >
            <option value="">{t.selectCategory}</option>
            {flatCategories.map((category) => (
              <option key={category.id} value={category.id}>
                {localized(category.name, locale)}
              </option>
            ))}
          </select>
        </Field>
        {queueCategory === '' ? null : queue.length === 0 ? (
          <p className="text-sm text-muted">{t.noResults}</p>
        ) : (
          <ul className="flex flex-col gap-1 text-sm">
            {queue.map((entry, index) => (
              <li key={entry.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-surface px-3 py-2">
                <span>
                  #{entry.position} {localized(entry.ad.title ?? {}, locale)}
                  {entry.ad.is_pinned ? ` · ${ar ? 'مثبّت' : 'Pinned'}` : ''}
                </span>
                <span className="flex gap-2">
                  <Button tone="secondary" disabled={index === 0} onClick={() => void moveEntry(entry, entry.position - 1)}>
                    {ar ? 'فوق' : 'Up'}
                  </Button>
                  <Button tone="secondary" disabled={index === queue.length - 1} onClick={() => void moveEntry(entry, entry.position + 1)}>
                    {ar ? 'تحت' : 'Down'}
                  </Button>
                  <Button tone="secondary" onClick={() => void pinAd(entry)}>
                    {entry.ad.is_pinned ? (ar ? 'شيل التثبيت' : 'Unpin') : ar ? 'ثبّت' : 'Pin'}
                  </Button>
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
