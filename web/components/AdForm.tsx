'use client';

import { useRouter } from 'next/navigation';
import { useEffect, useMemo, useState } from 'react';
import { apiFetch, apiJson } from '@/lib/auth';
import { dictionary, localized, type Locale } from '@/lib/i18n';
import type { Category, CategoryField, CategoryForm, Location, MyAdDetail, Subscription } from '@/lib/types';
import { formatPrice } from '@/lib/format';
import { Alert, Button, Card, Field, Input, Select, Textarea } from './ui';

type Values = Record<string, unknown>;

function flattenCategories(categories: Category[], depth = 0, rootSlug = ''): Array<{ id: number; label: string; restricted: boolean; slug: string }> {
  return categories.flatMap((category) => [
    {
      id: category.id,
      label: `${'— '.repeat(depth)}${localized(category.name, 'ar')}`,
      restricted: category.is_restricted,
      slug: rootSlug || category.slug,
    },
    ...flattenCategories(category.children ?? [], depth + 1, rootSlug || category.slug),
  ]);
}

function flattenLocations(locations: Location[], depth = 0): Array<{ id: number; label: string }> {
  return locations.flatMap((location) => [
    { id: location.id, label: `${'— '.repeat(depth)}${localized(location.name, 'ar')}` },
    ...flattenLocations(location.children ?? [], depth + 1),
  ]);
}

/**
 * One form for a new ad and for editing one. The category decides which
 * fields appear, so changing it reloads the form from the API; an edit starts
 * from the values the detail endpoint returns.
 */
export default function AdForm({
  locale,
  ad,
}: {
  locale: Locale;
  ad?: MyAdDetail;
}) {
  const t = dictionary(locale);
  const router = useRouter();

  const [categories, setCategories] = useState<Category[]>([]);
  const [locations, setLocations] = useState<Location[]>([]);
  const [subscriptions, setSubscriptions] = useState<Subscription[]>([]);
  const [form, setForm] = useState<CategoryForm | null>(null);

  const [categoryId, setCategoryId] = useState(ad === undefined ? '' : String(ad.category_id));
  const [locationId, setLocationId] = useState(ad === undefined || ad.location_id === null ? '' : String(ad.location_id));
  const [titleAr, setTitleAr] = useState(ad === undefined ? '' : localized(ad.title, 'ar'));
  const [titleEn, setTitleEn] = useState(ad === undefined ? '' : localized(ad.title, 'en'));
  const [descriptionAr, setDescriptionAr] = useState(ad === undefined ? '' : localized(ad.description, 'ar'));
  const [descriptionEn, setDescriptionEn] = useState(ad === undefined ? '' : localized(ad.description, 'en'));
  const [funding, setFunding] = useState(ad === undefined ? 'free' : ad.funding);
  const [contactWhatsapp, setContactWhatsapp] = useState(ad === undefined ? true : ad.contact_whatsapp);
  const [contactPhone, setContactPhone] = useState(ad === undefined ? false : ad.contact_phone);
  const [whatsappNumber, setWhatsappNumber] = useState(ad === undefined ? '' : (ad.whatsapp_number ?? ''));
  const [phoneNumber, setPhoneNumber] = useState(ad === undefined ? '' : (ad.phone_number ?? ''));
  const [videoLink, setVideoLink] = useState(ad === undefined ? '' : (ad.media.video_link ?? ''));
  const [values, setValues] = useState<Values>(ad === undefined ? {} : ad.values);
  const [images, setImages] = useState<File[]>([]);
  const [video, setVideo] = useState<File | null>(null);
  const [limits, setLimits] = useState<{ max_images: number; max_image_kb: number } | null>(null);
  const [mediaError, setMediaError] = useState<string | null>(null);

  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [message, setMessage] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);

  const flatCategories = useMemo(() => flattenCategories(categories), [categories]);
  const flatLocations = useMemo(() => flattenLocations(locations), [locations]);
  const previewImage = useMemo(() => (images.length > 0 ? URL.createObjectURL(images[0]) : null), [images]);
  useEffect(() => () => (previewImage === null ? undefined : URL.revokeObjectURL(previewImage)), [previewImage]);
  useEffect(() => {
    if (categoryId === '') {
      return;
    }

    void (async () => {
      try {
        const body = await apiJson<{ data: { max_images: number; max_image_kb: number } }>(
          `/my/media-limits?category_id=${categoryId}&funding=${funding}`,
        );
        setLimits(body.data);
      } catch {
        setLimits(null);
      }
    })();
  }, [categoryId, funding]);

  const chooseImages = (files: File[]) => {
    setMediaError(null);

    if (limits !== null) {
      const maxBytes = limits.max_image_kb * 1024;
      const mb = String(Math.round((limits.max_image_kb / 1024) * 10) / 10);

      if (files.length > limits.max_images) {
        setMediaError(t.mediaTooMany.replace('{count}', String(limits.max_images)));
        setImages([]);

        return false;
      }

      const big = files.find((file) => file.size > maxBytes);

      if (big !== undefined) {
        setMediaError(t.mediaTooBig.replace('{name}', big.name).replace('{mb}', mb));
        setImages([]);

        return false;
      }
    }

    setImages(files);

    return true;
  };

  const selectedCategory = flatCategories.find((category) => String(category.id) === categoryId);

  useEffect(() => {
    void (async () => {
      const [categoryResponse, locationResponse, subscriptionResponse] = await Promise.all([
        apiFetch('/categories'),
        apiFetch('/locations'),
        apiFetch('/my/subscriptions'),
      ]);

      if (categoryResponse.ok) {
        const body = (await categoryResponse.json()) as { data: Category[] };
        setCategories(body.data);
      }

      if (locationResponse.ok) {
        const body = (await locationResponse.json()) as { data: Location[] };
        setLocations(body.data);
      }

      if (subscriptionResponse.ok) {
        const body = (await subscriptionResponse.json()) as { data: Subscription[] };
        setSubscriptions(body.data.filter((subscription) => subscription.status === 'active'));
      }
    })();
  }, []);

  useEffect(() => {
    if (categoryId === '') {
      setForm(null);

      return;
    }

    let alive = true;

    void (async () => {
      const response = await apiFetch(`/categories/${categoryId}/form`);

      if (!alive || !response.ok) {
        return;
      }

      const body = (await response.json()) as { data: CategoryForm };
      setForm(body.data);
    })();

    return () => {
      alive = false;
    };
  }, [categoryId]);

  const setValue = (fieldId: number, value: unknown) => {
    setValues((current) => ({ ...current, [String(fieldId)]: value }));
  };

  const submit = async (event: React.FormEvent) => {
    event.preventDefault();
    setBusy(true);
    setErrors({});
    setMessage(null);

    const body = new FormData();

    // The API wants the category on an edit too, even though it cannot change.
    body.set('category_id', categoryId);

    if (locationId !== '') {
      body.set('location_id', locationId);
    }

    body.set('title[ar]', titleAr);
    body.set('title[en]', titleEn);
    body.set('description[ar]', descriptionAr);
    body.set('description[en]', descriptionEn);
    body.set('funding', funding);
    body.set('contact_whatsapp', contactWhatsapp ? '1' : '0');
    body.set('contact_phone', contactPhone ? '1' : '0');

    if (contactWhatsapp && whatsappNumber !== '') {
      body.set('whatsapp_number', whatsappNumber);
    }

    if (contactPhone && phoneNumber !== '') {
      body.set('phone_number', phoneNumber);
    }

    if (videoLink !== '') {
      body.set('video_link', videoLink);
    }

    (form?.fields ?? []).forEach((field) => {
      if (field.type === 'images' || field.type === 'video') {
        return;
      }

      const value = values[String(field.id)];

      if (field.type === 'multiple_choice') {
        (Array.isArray(value) ? value : []).forEach((item, index) => {
          body.append(`fields[${field.id}][${index}]`, String(item));
        });

        return;
      }

      if (value !== undefined && value !== null && String(value) !== '') {
        body.set(`fields[${field.id}]`, String(value));
      }
    });

    images.forEach((image) => body.append('images[]', image));

    if (video !== null) {
      body.set('video', video);
    }

    try {
      const response = await apiFetch(ad === undefined ? '/my/ads' : `/my/ads/${ad.id}`, {
        method: ad === undefined ? 'POST' : 'PATCH',
        body,
      });

      if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        setErrors((error as { errors?: Record<string, string[]> }).errors ?? {});
        setMessage((error as { message?: string }).message ?? t.error);

        return;
      }

      router.push(`/${locale}/my/ads`);
      router.refresh();
    } catch {
      setMessage(t.error);
    } finally {
      setBusy(false);
    }
  };

  return (
    <form onSubmit={submit} className="mx-auto flex w-full max-w-3xl flex-col gap-5">
      {message === null ? null : <Alert tone="error">{message}</Alert>}

      <Card className="flex flex-col gap-3">
        <Field label={t.category} htmlFor="category" error={errors.category_id} required>
          <Select
            id="category"
            value={categoryId}
            onChange={(event) => setCategoryId(event.target.value)}
            disabled={ad !== undefined}
            required
          >
            <option value="">{t.selectCategory}</option>
            {flatCategories.map((category) => (
              <option key={category.id} value={category.id}>
                {category.label}
              </option>
            ))}
          </Select>
        </Field>

        {selectedCategory?.restricted === true && funding === 'free' ? (
          <Alert tone="info">{t.restrictedCategory}</Alert>
        ) : null}

        <Field label={t.location} htmlFor="location" error={errors.location_id}>
          <Select id="location" value={locationId} onChange={(event) => setLocationId(event.target.value)}>
            <option value="">{t.selectLocation}</option>
            {flatLocations.map((location) => (
              <option key={location.id} value={location.id}>
                {location.label}
              </option>
            ))}
          </Select>
        </Field>

        {subscriptions.length === 0 ? null : (
          <Field label={t.funding} htmlFor="funding">
            <Select id="funding" value={funding} onChange={(event) => setFunding(event.target.value)}>
              <option value="free">{t.free}</option>
              <option value="package">{t.package}</option>
            </Select>
          </Field>
        )}

        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <Field label={`${t.title} (عربي)`} htmlFor="title-ar" error={errors['title.ar']} required>
            <Input id="title-ar" value={titleAr} onChange={(event) => setTitleAr(event.target.value)} required />
          </Field>
          <Field label={`${t.title} (English)`} htmlFor="title-en" error={errors['title.en']}>
            <Input id="title-en" value={titleEn} onChange={(event) => setTitleEn(event.target.value)} />
          </Field>
        </div>

        <Field label={`${t.description} (عربي)`} htmlFor="description-ar" error={errors['description.ar']}>
          <Textarea id="description-ar" value={descriptionAr} onChange={(event) => setDescriptionAr(event.target.value)} />
        </Field>
        <Field label={`${t.description} (English)`} htmlFor="description-en" error={errors['description.en']}>
          <Textarea id="description-en" value={descriptionEn} onChange={(event) => setDescriptionEn(event.target.value)} />
        </Field>
      </Card>

      {form === null ? null : (
        <Card className="flex flex-col gap-3">
          <h2 className="font-bold text-ink">{localized(form.category.name, locale)}</h2>

          {form.fields.map((field: CategoryField) => {
            const key = `fields.${field.id}`;
            const value = values[String(field.id)];

            if (field.type === 'images') {
              return (
                <Field key={field.id} label={localized(field.label, locale)} htmlFor={`field-${field.id}`} error={errors[key]} required={field.is_required}>
                  <Input
                    id={`field-${field.id}`}
                    type="file"
                    accept="image/*"
                    multiple
                    onChange={(event) => {
                      if (!chooseImages(Array.from(event.target.files ?? []))) {
                        event.target.value = '';
                      }
                    }}
                  />
                  {limits === null ? null : (
                    <p className="text-xs text-muted">
                      {t.mediaHint.replace('{count}', String(limits.max_images)).replace('{mb}', String(Math.round((limits.max_image_kb / 1024) * 10) / 10))}
                    </p>
                  )}
                  {mediaError === null ? null : <p role="alert" className="text-xs font-medium text-red-600">{mediaError}</p>}
                  {images.length === 0 ? null : (
                    <ul className="flex flex-wrap gap-2" aria-label={t.cover}>
                      {images.map((image, index) => (
                        <li key={`${image.name}-${index}`} className="flex w-24 flex-col items-center gap-1 text-xs">
                          {/* eslint-disable-next-line @next/next/no-img-element */}
                          <img src={URL.createObjectURL(image)} alt={image.name} className="h-16 w-24 rounded-xl object-cover ring-2 ring-line" />
                          {index === 0 ? (
                            <span className="rounded-full bg-accent px-2 py-0.5 font-bold text-white">{t.cover}</span>
                          ) : (
                            <button
                              type="button"
                              className="text-accent underline"
                              onClick={() => setImages((current) => [image, ...current.filter((item) => item !== image)])}
                            >
                              {t.makeCover}
                            </button>
                          )}
                        </li>
                      ))}
                    </ul>
                  )}
                </Field>
              );
            }

            if (field.type === 'video') {
              return (
                <Field key={field.id} label={localized(field.label, locale)} htmlFor={`field-${field.id}`} error={errors[key]} required={field.is_required}>
                  <Input
                    id={`field-${field.id}`}
                    type="file"
                    accept="video/*"
                    onChange={(event) => setVideo(event.target.files?.[0] ?? null)}
                  />
                </Field>
              );
            }

            if (field.type === 'single_choice') {
              return (
                <Field key={field.id} label={localized(field.label, locale)} htmlFor={`field-${field.id}`} error={errors[key]} required={field.is_required}>
                  <Select
                    id={`field-${field.id}`}
                    value={value === undefined ? '' : String(value)}
                    onChange={(event) => setValue(field.id, event.target.value)}
                    required={field.is_required}
                  >
                    <option value="">—</option>
                    {field.options.map((option) => (
                      <option key={option.value} value={option.value}>
                        {localized(option.name, locale)}
                      </option>
                    ))}
                  </Select>
                </Field>
              );
            }

            if (field.type === 'multiple_choice') {
              const selected = Array.isArray(value) ? value.map(String) : [];

              return (
                <Field key={field.id} label={localized(field.label, locale)} error={errors[key]} required={field.is_required}>
                  <div className="flex flex-wrap gap-2">
                    {field.options.map((option) => (
                      <label key={option.value} className="flex cursor-pointer items-center gap-2 rounded-full border border-line px-4 py-2 text-sm transition hover:border-accent hover:bg-accent-soft">
                        <input
                          type="checkbox"
                          checked={selected.includes(option.value)}
                          onChange={(event) =>
                            setValue(
                              field.id,
                              event.target.checked
                                ? [...selected, option.value]
                                : selected.filter((item) => item !== option.value),
                            )
                          }
                        />
                        {localized(option.name, locale)}
                      </label>
                    ))}
                  </div>
                </Field>
              );
            }

            if (field.type === 'yes_no') {
              return (
                <Field key={field.id} label={localized(field.label, locale)} error={errors[key]} required={field.is_required}>
                  <div className="flex gap-2">
                    {[
                      ['1', t.yesLabel],
                      ['0', t.noLabel],
                    ].map(([optionValue, label]) => (
                      <label key={optionValue} className="flex cursor-pointer items-center gap-2 rounded-full border border-line px-4 py-2 text-sm transition hover:border-accent hover:bg-accent-soft">
                        <input
                          type="radio"
                          name={`field-${field.id}`}
                          checked={String(value ?? '') === optionValue}
                          onChange={() => setValue(field.id, optionValue)}
                        />
                        {label}
                      </label>
                    ))}
                  </div>
                </Field>
              );
            }

            if (field.type === 'long_text') {
              return (
                <Field key={field.id} label={localized(field.label, locale)} htmlFor={`field-${field.id}`} error={errors[key]} required={field.is_required}>
                  <Textarea
                    id={`field-${field.id}`}
                    value={value === undefined ? '' : String(value)}
                    onChange={(event) => setValue(field.id, event.target.value)}
                    required={field.is_required}
                  />
                </Field>
              );
            }

            const inputType =
              field.type === 'number' ? 'number' : field.type === 'date' ? 'date' : field.type === 'color' ? 'color' : 'text';

            return (
              <Field key={field.id} label={localized(field.label, locale)} htmlFor={`field-${field.id}`} error={errors[key]} required={field.is_required}>
                <Input
                  id={`field-${field.id}`}
                  type={inputType}
                  value={value === undefined ? '' : String(value)}
                  onChange={(event) => setValue(field.id, event.target.value)}
                  required={field.is_required}
                  placeholder={localized(field.placeholder, locale)}
                />
              </Field>
            );
          })}
        </Card>
      )}

      <Card className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{t.contact}</h2>

        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={contactWhatsapp} onChange={(event) => setContactWhatsapp(event.target.checked)} />
          {t.contactWhatsapp}
        </label>

        {contactWhatsapp ? (
          <Field label={t.whatsappNumber} htmlFor="whatsapp" error={errors.whatsapp_number} required>
            <Input id="whatsapp" value={whatsappNumber} onChange={(event) => setWhatsappNumber(event.target.value)} placeholder="+201000000000" />
          </Field>
        ) : null}

        <label className="flex items-center gap-2 text-sm">
          <input type="checkbox" checked={contactPhone} onChange={(event) => setContactPhone(event.target.checked)} />
          {t.contactPhone}
        </label>

        {contactPhone ? (
          <Field label={t.phoneNumber} htmlFor="phone" error={errors.phone_number} required>
            <Input id="phone" value={phoneNumber} onChange={(event) => setPhoneNumber(event.target.value)} placeholder="+201000000000" />
          </Field>
        ) : null}

        <Field label={t.videoLink} htmlFor="video-link" error={errors.video_link}>
          <Input id="video-link" value={videoLink} onChange={(event) => setVideoLink(event.target.value)} placeholder="https://" />
        </Field>
      </Card>

      <Card className="flex flex-col gap-3">
        <h2 className="font-bold text-ink">{t.previewTitle}</h2>
        <p className="text-xs text-muted">{t.previewHint}</p>
        <div className="w-full max-w-xs overflow-hidden rounded-3xl border border-line/70 bg-card shadow-(--shadow-soft)">
          <div className="relative aspect-4/3 bg-surface">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img
              src={previewImage ?? (selectedCategory ? `/categories/${selectedCategory.slug}.jpg` : '/categories/default.svg')}
              alt=""
              className="h-full w-full object-cover"
              onError={(event) => {
                event.currentTarget.src = '/categories/default.svg';
              }}
            />
            <span className="absolute bottom-3 start-3 rounded-xl bg-white px-3 py-1 font-display text-base font-bold text-ink shadow-md">
              {formatPrice(values[String(form?.fields.find((field) => field.key === 'price')?.id ?? '')] as string | number | undefined, locale) ?? t.negotiable}
            </span>
          </div>
          <div className="flex flex-col gap-1 p-4">
            <p className="line-clamp-2 min-h-[3.2em] font-bold leading-snug text-ink">
              {(locale === 'ar' ? titleAr : titleEn) || titleAr || titleEn || t.previewTitlePlaceholder}
            </p>
            <p className="text-xs text-muted">{flatLocations.find((location) => String(location.id) === locationId)?.label ?? ''}</p>
          </div>
        </div>
      </Card>

      <div className="sticky bottom-20 z-10 flex gap-2 rounded-full border border-line/70 bg-card/95 p-2 shadow-(--shadow-lift) backdrop-blur md:bottom-4">
        <Button type="submit" disabled={busy} className="w-full">
          {busy ? t.saving : ad === undefined ? t.submitForReview : t.save}
        </Button>
      </div>
    </form>
  );
}
