# FE-ADV-06 — Edit a live ad and the waiting label (issue #138)

## اللي اتعمل

التعديل بيبدأ بالقيم الحالية (my/ads/{id})، وبعد الحفظ بيظهر "في انتظار الموافقة"، والنسخة المنشورة تفضل ظاهرة.

**الملفات:** `web/app/[locale]/my/ads/[id]/edit/page.tsx`, `web/components/AdForm.tsx`

## ليه

الـAPI بيحتفظ بنسختين (pending وapproved).

## البدائل

تعديل مباشر: بيلغي المراجعة.

## Acceptance criteria

- [x] The edit form starts from the current values
- [x] After saving the ad shows a waiting-for-approval label
- [x] The live version stays visible until the edit is approved

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
