import type { Locale } from '@/lib/i18n';

type Pair = { ar: string; en: string };

const labels: Record<string, Pair> = {
  'placement.category_top_hours': { ar: 'مدة التثبيت أعلى القسم (ساعات)', en: 'Top-of-category duration (hours)' },
  'content.media_max_images': { ar: 'أقصى عدد صور للإعلان', en: 'Max images per ad' },
  'content.media_max_video_mb': { ar: 'أقصى حجم للفيديو (MB)', en: 'Max video size (MB)' },
  'content.media_max_image_kb': { ar: 'أقصى حجم للصورة (KB)', en: 'Max image size (KB)' },
  'payments.invoice_signature_path': { ar: 'مسار توقيع الفاتورة', en: 'Invoice signature path' },
  'free.ads_count': { ar: 'عدد الإعلانات المجانية', en: 'Free ads count' },
  'free.duration_days': { ar: 'مدة الإعلان المجاني (أيام)', en: 'Free ad duration (days)' },
  'free.renews_monthly': { ar: 'الرصيد المجاني بيتجدد كل شهر', en: 'Free allowance renews monthly' },
  'free.auto_grant': { ar: 'منح الرصيد المجاني تلقائيًا', en: 'Grant free allowance automatically' },
  'free.home_ads_count': { ar: 'إعلانات مجانية في الرئيسية', en: 'Free home-page ads' },
  'free.top_of_category': { ar: 'تثبيت مجاني أعلى القسم', en: 'Free top of category' },
  'free.related_ads': { ar: 'ظهور مجاني في الإعلانات المشابهة', en: 'Free related-ads placement' },
  'general.currency': { ar: 'العملة', en: 'Currency' },
};

const groups: Record<string, Pair> = {
  placement: { ar: 'الترتيب', en: 'Placement' },
  content: { ar: 'المحتوى', en: 'Content' },
  payments: { ar: 'المدفوعات', en: 'Payments' },
  free: { ar: 'الإعلانات المجانية', en: 'Free ads' },
  general: { ar: 'عام', en: 'General' },
};

const types: Record<string, Pair> = {
  integer: { ar: 'رقم صحيح', en: 'integer' },
  string: { ar: 'نص', en: 'text' },
  boolean: { ar: 'نعم / لا', en: 'yes / no' },
  json: { ar: 'JSON', en: 'JSON' },
};

export const settingLabel = (key: string, locale: Locale): string => labels[key]?.[locale] ?? key;
export const settingGroup = (key: string, locale: Locale): string => groups[key]?.[locale] ?? key;
export const settingType = (key: string, locale: Locale): string => types[key]?.[locale] ?? key;
