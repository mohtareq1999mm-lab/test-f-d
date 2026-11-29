# FE-ADV-05 — Owner ad list and allowance (issue #136)

## اللي اتعمل

القايمة بتعرض حالة كل إعلان، والـallowance بيعرض المتبقي، والإعلان المنتهي بيعرض "مكان مجاني" لو فيه.

**الملفات:** `web/app/[locale]/my/ads/page.tsx`, `web/app/[locale]/my/page.tsx`

## ليه

الحالة هي اللي الـAPI بيحسبها.

## البدائل

حساب الحالة في الواجهة: بيتعارض مع الـAPI.

## Acceptance criteria

- [x] The list shows the status of every ad
- [x] The allowance shows what is left
- [x] An expired ad offers the free place action when one is left

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
