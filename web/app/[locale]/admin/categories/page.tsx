'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Select, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Category, CategoryField } from '@/lib/types';

type FlatCategory = { id: number; label: string; name: string; is_hidden: boolean; slug: string };

function flatten(categories: Category[], depth = 0): FlatCategory[] {
  return categories.flatMap((category) => [
    {
      id: category.id,
      label: `${'— '.repeat(depth)}${category.name.ar ?? category.name.en ?? category.slug}`,
      name: category.name.ar ?? category.name.en ?? category.slug,
      is_hidden: category.is_hidden,
      slug: category.slug,
    },
    ...flatten(category.children ?? [], depth + 1),
  ]);
}

export default function AdminCategoriesPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [tree, setTree] = useState<Category[] | null>(null);
  const [fields, setFields] = useState<CategoryField[]>([]);
  const [fieldTypes, setFieldTypes] = useState<Array<{ key: string; name: Record<string, string> }>>([]);
  const [selected, setSelected] = useState<number | null>(null);
  const [nameAr, setNameAr] = useState('');
  const [nameEn, setNameEn] = useState('');
  const [slug, setSlug] = useState('');
  const [parentId, setParentId] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  const load = useCallback(async () => {
    const response = await apiFetch('/admin/categories');

    if (!response.ok) {
      setTree([]);

      return;
    }

    const body = (await response.json()) as { data: Category[] };
    setTree(body.data);
  }, []);

  useEffect(() => {
    void load();
    void (async () => {
      const response = await apiFetch('/admin/field-types');

      if (response.ok) {
        const body = (await response.json()) as { data: Array<{ key: string; name: Record<string, string> }> };
        setFieldTypes(body.data);
      }
    })();
  }, [load]);

  const loadFields = useCallback(async (categoryId: number) => {
    setSelected(categoryId);
    const response = await apiFetch(`/categories/${categoryId}/form`);

    if (response.ok) {
      const body = (await response.json()) as { data: { fields: CategoryField[] } };
      setFields(body.data.fields);
    }
  }, []);

  const create = async (event: React.FormEvent) => {
    event.preventDefault();
    setError(null);

    try {
      await apiJson('/admin/categories', {
        method: 'POST',
        ...jsonBody({
          name: { ar: nameAr, en: nameEn === '' ? nameAr : nameEn },
          slug,
          parent_id: parentId === '' ? null : Number(parentId),
        }),
      });

      setNameAr('');
      setNameEn('');
      setSlug('');
      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const [renaming, setRenaming] = useState<number | null>(null);
  const [renameValue, setRenameValue] = useState('');

  const rename = async (category: FlatCategory) => {
    setError(null);
    setMessage(null);

    try {
      await apiJson(`/admin/categories/${category.id}`, {
        method: 'PATCH',
        ...jsonBody({ name: { ar: renameValue } }),
      });
      setRenaming(null);
      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const toggleHidden = async (category: FlatCategory) => {
    try {
      await apiJson(`/admin/categories/${category.id}`, {
        method: 'PATCH',
        ...jsonBody({ is_hidden: !category.is_hidden }),
      });
      await load();
    } catch {
      setError(t.error);
    }
  };

  const addField = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;

    if (selected === null) {
      return;
    }

    const data = new FormData(form);

    try {
      await apiJson(`/admin/categories/${selected}/fields`, {
        method: 'POST',
        ...jsonBody({
          field_type: data.get('field_type'),
          key: data.get('key'),
          label: { ar: data.get('label_ar'), en: data.get('label_en') },
          is_required: data.get('is_required') === 'on',
          is_filterable: data.get('is_filterable') === 'on',
          options: String(data.get('options') ?? '')
            .split(/[,،]/)
            .map((item) => item.trim())
            .filter(Boolean)
            .map((name, index) => ({ value: `option-${index + 1}`, name: { ar: name, en: name } })),
        }),
      });

      form.reset();
      await loadFields(selected);
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const deleteField = async (fieldId: number) => {
    if (selected === null) {
      return;
    }

    try {
      await apiJson(`/admin/category-fields/${fieldId}`, { method: 'DELETE' });
      await loadFields(selected);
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
      <SectionTitle>{t.categories}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}
      {message === null ? null : <Alert tone="success">{message}</Alert>}

      {flat.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-1">
          {flat.map((category) => (
            <li key={category.id} className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-card px-3 py-2 text-sm">
              {renaming === category.id ? (
                <div className="flex items-center gap-2">
                  <Input
                    id={`rename-${category.id}`}
                    aria-label={t.name}
                    value={renameValue}
                    onChange={(event) => setRenameValue(event.target.value)}
                    className="w-56"
                  />
                  <Button onClick={() => void rename(category)} disabled={renameValue.trim() === ''}>
                    {t.save}
                  </Button>
                  <Button tone="secondary" onClick={() => setRenaming(null)}>
                    {t.cancel}
                  </Button>
                </div>
              ) : (
                <button type="button" onClick={() => void loadFields(category.id)} className="text-start font-medium text-ink">
                  {category.label}
                </button>
              )}
              <div className="flex items-center gap-2">
                <Button
                  tone="secondary"
                  onClick={() => {
                    setRenaming(category.id);
                    setRenameValue(category.name);
                  }}
                >
                  {t.edit}
                </Button>
                {category.is_hidden ? <Badge>{t.hidden}</Badge> : null}
                <Button tone="secondary" onClick={() => void toggleHidden(category)}>
                  {category.is_hidden ? t.show : t.hide}
                </Button>
              </div>
            </li>
          ))}
        </ul>
      )}

      <Card>
        <form onSubmit={create} className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{t.addCategory}</h2>
          <div className="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <Field label={`${t.name} (عربي)`} htmlFor="name-ar" required>
              <Input id="name-ar" value={nameAr} onChange={(event) => setNameAr(event.target.value)} required />
            </Field>
            <Field label={`${t.name} (English)`} htmlFor="name-en">
              <Input id="name-en" value={nameEn} onChange={(event) => setNameEn(event.target.value)} />
            </Field>
            <Field label={t.slug} htmlFor="slug" required>
              <Input id="slug" value={slug} onChange={(event) => setSlug(event.target.value)} required />
            </Field>
            <Field label={t.parent} htmlFor="parent">
              <Select id="parent" value={parentId} onChange={(event) => setParentId(event.target.value)}>
                <option value="">—</option>
                {flat.map((category) => (
                  <option key={category.id} value={category.id}>
                    {category.label}
                  </option>
                ))}
              </Select>
            </Field>
          </div>
          <div>
            <Button type="submit">{t.create}</Button>
          </div>
        </form>
      </Card>

      {selected === null ? null : (
        <Card className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">
            {t.fields} · {flat.find((category) => category.id === selected)?.label}
          </h2>

          {fields.length === 0 ? <p className="text-sm text-muted">{t.noResults}</p> : (
            <ul className="flex flex-col gap-1 text-sm">
              {fields.map((field) => (
                <li key={field.id} className="flex items-center justify-between gap-2 rounded-xl bg-surface px-3 py-2">
                  <span>
                    {localized(field.label, locale)} <span className="text-xs text-muted">({localized(fieldTypes.find((type) => type.key === field.type)?.name, locale) || field.type})</span>
                    {field.is_required ? ' *' : ''}
                  </span>
                  <Button tone="danger" onClick={() => void deleteField(field.id)}>
                    {t.delete}
                  </Button>
                </li>
              ))}
            </ul>
          )}

          <form onSubmit={addField} className="flex flex-wrap items-end gap-2">
            <Field label={t.fieldType} htmlFor="field-type" required>
              <Select id="field-type" name="field_type" required className="w-40">
                {fieldTypes.map((type) => (
                  <option key={type.key} value={type.key}>
                    {localized(type.name, locale)}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label={t.key} htmlFor="field-key" required>
              <Input id="field-key" name="key" required className="w-40" />
            </Field>
            <Field label={`${t.name} (عربي)`} htmlFor="field-label-ar" required>
              <Input id="field-label-ar" name="label_ar" required className="w-40" />
            </Field>
            <Field label={`${t.name} (English)`} htmlFor="field-label-en">
              <Input id="field-label-en" name="label_en" className="w-40" />
            </Field>
            <Field label={locale === 'ar' ? 'الخيارات (للاختيار، افصل بفاصلة)' : 'Options (for choices, comma separated)'} htmlFor="field-options">
              <Input id="field-options" name="options" className="w-56" />
            </Field>
            <label className="flex items-center gap-2 text-sm">
              <input type="checkbox" name="is_required" />
              {t.required}
            </label>
            <label className="flex items-center gap-2 text-sm">
              <input type="checkbox" name="is_filterable" />
              {t.filters}
            </label>
            <Button type="submit">{t.addField}</Button>
          </form>
        </Card>
      )}
    </div>
  );
}
