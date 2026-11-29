# FE-ADM-03 — Move an ad to another category (issue #150)

## اللي اتعمل

اختيار القسم من الأقسام الظاهرة، النقل بيتأكد، والطابور بيعرض القسم الجديد.

**الملفات:** `web/app/[locale]/admin/ads/page.tsx`

## ليه

النقل بيغيّر الحقول المطلوبة.

## البدائل

نقل بدون تأكيد: خطر.

## Acceptance criteria

- [x] The category picker lists the visible categories
- [x] The move is confirmed before it is sent
- [x] The queue reflects the new category

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
