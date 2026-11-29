'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Select, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { dictionary, type Locale } from '@/lib/i18n';
import type { Location } from '@/lib/types';

type Flat = { id: number; label: string; is_hidden: boolean };

function flatten(locations: Location[], depth = 0): Flat[] {
  return locations.flatMap((location) => [
    { id: location.id, label: `${'— '.repeat(depth)}${location.name.ar ?? location.name.en ?? location.slug}`, is_hidden: location.is_hidden },
    ...flatten(location.children ?? [], depth + 1),
  ]);
}

export default function AdminLocationsPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [tree, setTree] = useState<Location[] | null>(null);
  const [nameAr, setNameAr] = useState('');
  const [slug, setSlug] = useState('');
  const [parentId, setParentId] = useState('');
  const [error, setError] = useState<string | null>(null);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/locations');

    if (!response.ok) {
      setTree([]);

      return;
    }

    const body = (await response.json()) as { data: Location[] };
    setTree(body.data);
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const create = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);

    try {
      await apiJson('/admin/locations', {
        method: 'POST',
        ...jsonBody({
          name: { ar: nameAr, en: nameAr },
          slug,
          parent_id: parentId === '' ? null : Number(parentId),
        }),
      });
      setNameAr('');
      setSlug('');
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const toggleHidden = async (location: Flat) => {
    try {
      await apiJson(`/admin/locations/${location.id}`, { method: 'PATCH', ...jsonBody({ is_hidden: !location.is_hidden }) });
      await load();
    } catch {
      setError(t.error);
    }
  };

  if (tree === null) {
    return <Spinner label={t.loading} />;
  }

  const flat = flatten(tree);

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.locations}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}

      {flat.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-1">
          {flat.map((location) => (
            <li key={location.id} className="flex items-center justify-between gap-2 rounded-xl border border-line bg-card px-3 py-2 text-sm">
              <span className="font-medium text-ink">{location.label}</span>
              <div className="flex items-center gap-2">
                {location.is_hidden ? <Badge>{t.hidden}</Badge> : null}
                <Button tone="secondary" onClick={() => void toggleHidden(location)}>
                  {location.is_hidden ? t.show : t.hide}
                </Button>
              </div>
            </li>
          ))}
        </ul>
      )}

      <Card>
        <form onSubmit={create} className="flex flex-wrap items-end gap-2">
          <Field label={t.name} htmlFor="location-name" required>
            <Input id="location-name" value={nameAr} onChange={(event) => setNameAr(event.target.value)} required />
          </Field>
          <Field label={t.slug} htmlFor="location-slug" required>
            <Input id="location-slug" value={slug} onChange={(event) => setSlug(event.target.value)} required />
          </Field>
          <Field label={t.parent} htmlFor="location-parent">
            <Select id="location-parent" value={parentId} onChange={(event) => setParentId(event.target.value)} className="w-56">
              <option value="">—</option>
              {flat.map((location) => (
                <option key={location.id} value={location.id}>
                  {location.label}
                </option>
              ))}
            </Select>
          </Field>
          <Button type="submit">{t.addLocation}</Button>
        </form>
      </Card>
    </div>
  );
}
