# FE-ACC-04 — Profile, area and location (issue #131)

## اللي اتعمل

اختيار المنطقة من locations الـAPI، حفظ البيانات بيعرض الجديد، وتغيير الباسورد بيطلب الحالي.

**الملفات:** `web/app/[locale]/my/profile/page.tsx`

## ليه

الـAPI بيشترط الباسورد الحالي.

## البدائل

تغيير بدون الحالي: أضعف أمنيًا.

## Acceptance criteria

- [x] The location picker uses the API locations
- [x] Saving shows the updated profile
- [x] Changing the password asks for the current one

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
