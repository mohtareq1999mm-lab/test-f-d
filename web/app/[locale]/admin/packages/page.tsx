'use client';

import { useCallback, useEffect, useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input, SectionTitle, Spinner } from '@/components/ui';
import { ApiError } from '@/lib/api';
import { apiFetch, apiJson, jsonBody } from '@/lib/auth';
import { formatPrice } from '@/lib/format';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { FreeAllowance, Package } from '@/lib/types';

export default function AdminPackagesPage({ params }: { params: { locale: Locale } }) {
  const locale = params.locale;
  const t = dictionary(locale);
  const [packages, setPackages] = useState<Package[] | null>(null);
  const [allowance, setAllowance] = useState<FreeAllowance | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);

  const load = useCallback(async () => {
    const [packageResponse, allowanceResponse] = await Promise.all([
      apiFetch('/admin/packages'),
      apiFetch('/admin/free-allowance'),
    ]);

    if (packageResponse.ok) {
      const body = (await packageResponse.json()) as { data: Package[] };
      setPackages(body.data);
    } else {
      setPackages([]);
    }

    if (allowanceResponse.ok) {
      const body = (await allowanceResponse.json()) as { data: FreeAllowance };
      setAllowance(body.data);
    }
  }, []);

  useEffect(() => {
    void load();
  }, [load]);

  const create = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    setError(null);
    setMessage(null);
    const data = new FormData(form);

    try {
      await apiJson('/admin/packages', {
        method: 'POST',
        ...jsonBody({
          name: { ar: data.get('name_ar'), en: data.get('name_en') || data.get('name_ar') },
          slug: data.get('slug') || null,
          price: Number(data.get('price') ?? 0),
          ads_count: Number(data.get('ads_count') ?? 1),
          period_days: Number(data.get('period_days') ?? 30),
          home_ads_count: Number(data.get('home_ads_count') ?? 0),
          top_of_category: data.get('top_of_category') === 'on',
          related_ads: data.get('related_ads') === 'on',
        }),
      });

      form.reset();
      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const [editingId, setEditingId] = useState<number | null>(null);

  const saveEdit = async (event: React.FormEvent<HTMLFormElement>, item: Package) => {
    event.preventDefault();
    setError(null);
    setMessage(null);
    const data = new FormData(event.currentTarget);

    try {
      await apiJson(`/admin/packages/${item.id}`, {
        method: 'PATCH',
        ...jsonBody({
          price: Number(data.get('price') ?? 0),
          ads_count: Number(data.get('ads_count') ?? 1),
          period_days: Number(data.get('period_days') ?? 30),
          home_ads_count: Number(data.get('home_ads_count') ?? 0),
          top_of_category: data.get('top_of_category') === 'on',
          related_ads: data.get('related_ads') === 'on',
          is_active: data.get('is_active') === 'on',
        }),
      });
      setEditingId(null);
      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  const saveAllowance = async (event: React.FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);
    const data = new FormData(event.currentTarget);

    try {
      await apiJson('/admin/free-allowance', {
        method: 'PATCH',
        ...jsonBody({
          ads_count: Number(data.get('ads_count') ?? 1),
          duration_days: Number(data.get('duration_days') ?? 30),
          renews_monthly: data.get('renews_monthly') === 'on',
          auto_grant: data.get('auto_grant') === 'on',
          home_ads_count: Number(data.get('home_ads_count') ?? 0),
          top_of_category: data.get('top_of_category') === 'on',
          related_ads: data.get('related_ads') === 'on',
        }),
      });

      setMessage(t.saved);
      await load();
    } catch (caught) {
      setError(caught instanceof ApiError ? caught.message : t.error);
    }
  };

  if (packages === null) {
    return <Spinner label={t.loading} />;
  }

  return (
    <div className="flex flex-col gap-4">
      <SectionTitle>{t.packages}</SectionTitle>

      {error === null ? null : <Alert tone="error">{error}</Alert>}
      {message === null ? null : <Alert tone="success">{message}</Alert>}

      {packages.length === 0 ? (
        <EmptyState>{t.noResults}</EmptyState>
      ) : (
        <ul className="flex flex-col gap-2">
          {packages.map((item) => (
            <li key={item.id}>
              <Card className="flex flex-col gap-3">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div>
                    <p className="font-semibold text-ink">{localized(item.name, locale)}</p>
                    <p className="text-xs text-muted">
                      {formatPrice(item.price, locale)} · {item.ads_count} {t.adsCount} · {item.period_days} {t.days}
                    </p>
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge tone={item.is_active ? 'green' : 'neutral'}>{item.is_active ? t.active : t.inactive}</Badge>
                    <Button tone="secondary" onClick={() => setEditingId(editingId === item.id ? null : item.id)}>
                      {t.edit}
                    </Button>
                  </div>
                </div>

                {editingId !== item.id ? null : (
                  <form onSubmit={(event) => void saveEdit(event, item)} className="flex flex-wrap items-end gap-2 border-t border-line pt-3">
                    <Field label={t.price} htmlFor={`price-${item.id}`}>
                      <Input id={`price-${item.id}`} name="price" type="number" min="0" defaultValue={item.price} className="w-28" />
                    </Field>
                    <Field label={t.adsCount} htmlFor={`ads-${item.id}`}>
                      <Input id={`ads-${item.id}`} name="ads_count" type="number" min="1" defaultValue={item.ads_count} className="w-24" />
                    </Field>
                    <Field label={t.days} htmlFor={`days-${item.id}`}>
                      <Input id={`days-${item.id}`} name="period_days" type="number" min="1" defaultValue={item.period_days} className="w-24" />
                    </Field>
                    <Field label={t.homeAds} htmlFor={`home-${item.id}`}>
                      <Input id={`home-${item.id}`} name="home_ads_count" type="number" min="0" defaultValue={item.rights.home_ads_count} className="w-24" />
                    </Field>
                    <label className="flex items-center gap-2 text-sm">
                      <input type="checkbox" name="top_of_category" defaultChecked={item.rights.top_of_category} /> {t.topOfCategory}
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                      <input type="checkbox" name="related_ads" defaultChecked={item.rights.related_ads} /> {t.relatedAdsRight}
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                      <input type="checkbox" name="is_active" defaultChecked={item.is_active} /> {t.active}
                    </label>
                    <Button type="submit">{t.save}</Button>
                  </form>
                )}
              </Card>
            </li>
          ))}
        </ul>
      )}

      <Card>
        <form onSubmit={create} className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{t.addPackage}</h2>
          <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <Field label={`${t.name} (عربي)`} htmlFor="name_ar" required>
              <Input id="name_ar" name="name_ar" required />
            </Field>
            <Field label={`${t.name} (English)`} htmlFor="name_en">
              <Input id="name_en" name="name_en" />
            </Field>
            <Field label={t.slug} htmlFor="slug">
              <Input id="slug" name="slug" />
            </Field>
            <Field label={t.price} htmlFor="price" required>
              <Input id="price" name="price" type="number" min="0" defaultValue="0" required />
            </Field>
            <Field label={t.adsCount} htmlFor="ads_count" required>
              <Input id="ads_count" name="ads_count" type="number" min="1" defaultValue="1" required />
            </Field>
            <Field label={t.periodDays} htmlFor="period_days" required>
              <Input id="period_days" name="period_days" type="number" min="1" defaultValue="30" required />
            </Field>
            <Field label={t.homeAds} htmlFor="home_ads_count">
              <Input id="home_ads_count" name="home_ads_count" type="number" min="0" defaultValue="0" />
            </Field>
          </div>
          <div className="flex flex-wrap gap-3 text-sm">
            <label className="flex items-center gap-2">
              <input type="checkbox" name="top_of_category" />
              {t.topOfCategory}
            </label>
            <label className="flex items-center gap-2">
              <input type="checkbox" name="related_ads" />
              {t.relatedAdsRight}
            </label>
          </div>
          <div>
            <Button type="submit">{t.create}</Button>
          </div>
        </form>
      </Card>

      {allowance === null ? null : (
        <Card>
          <form onSubmit={saveAllowance} className="flex flex-col gap-3">
            <h2 className="font-bold text-ink">{t.allowanceSettings}</h2>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
              <Field label={t.adsCount} htmlFor="free_ads_count">
                <Input id="free_ads_count" name="ads_count" type="number" min="1" defaultValue={allowance.ads_count} />
              </Field>
              <Field label={t.periodDays} htmlFor="free_duration">
                <Input id="free_duration" name="duration_days" type="number" min="1" defaultValue={allowance.duration_days} />
              </Field>
              <Field label={t.homeAds} htmlFor="free_home">
                <Input id="free_home" name="home_ads_count" type="number" min="0" defaultValue={allowance.home_ads_count} />
              </Field>
            </div>
            <div className="flex flex-wrap gap-3 text-sm">
              <label className="flex items-center gap-2">
                <input type="checkbox" name="renews_monthly" defaultChecked={allowance.renews_monthly} />
                {t.renewsMonthly}
              </label>
              <label className="flex items-center gap-2">
                <input type="checkbox" name="auto_grant" defaultChecked={allowance.auto_grant} />
                {t.autoGrant}
              </label>
              <label className="flex items-center gap-2">
                <input type="checkbox" name="top_of_category" defaultChecked={allowance.top_of_category} />
                {t.topOfCategory}
              </label>
              <label className="flex items-center gap-2">
                <input type="checkbox" name="related_ads" defaultChecked={allowance.related_ads} />
                {t.relatedAdsRight}
              </label>
            </div>
            <div>
              <Button type="submit" tone="secondary">
                {t.saveChanges}
              </Button>
            </div>
          </form>
        </Card>
      )}
    </div>
  );
}
