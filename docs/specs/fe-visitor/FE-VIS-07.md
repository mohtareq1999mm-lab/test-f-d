# FE-VIS-07 — Server-rendered ad page (issue #123)

## اللي اتعمل

صفحة الإعلان بتتعمل render على السيرفر (SEO وOpen Graph)، والحقول بتتعرض حسب نوعها، وإعلان مش موجود بيرجّع 404.

**الملفات:** `web/app/[locale]/ads/[address]/page.tsx`, `web/components/FieldValue.tsx`, `web/components/AdGallery.tsx`

## ليه

محركات البحث والمشاركة على واتساب محتاجة HTML جاهز.

## البدائل

render في الـclient: أخف على السيرفر بس مفيش preview ولا SEO.

## Acceptance criteria

- [x] The page renders on the server with the ad data
- [x] Fields render by their type (text, choice, link, price, media)
- [x] A missing ad returns a 404 page

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
