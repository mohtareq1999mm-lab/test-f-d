# FE-VIS-05 — Sort control and category page (issue #121)

## اللي اتعمل

الترتيب في الـURL، وصفحة القسم بتعرض إعلاناته وأقسامه الفرعية.

**الملفات:** `web/components/SearchFilters.tsx`, `web/app/[locale]/search/page.tsx`

## ليه

نفس سبب الـURL كحالة.

## البدائل

صفحة منفصلة لكل قسم بكود مكرر.

## Acceptance criteria

- [x] The chosen sort is kept in the URL
- [x] A category page shows its ads and subcategories
- [x] The list updates without a full reload of the page shell

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
