# FE-VIS-11 — Static pages (issue #127)

## اللي اتعمل

الصفحة المنشورة بتعرض النص العربي والإنجليزي، والغير منشورة بترجّع 404.

**الملفات:** `web/app/[locale]/pages/[slug]/page.tsx`, `web/components/Footer.tsx`

## ليه

الـAPI مش بيرجّع غير المنشور أصلًا.

## البدائل

صفحات static في الكود: الأدمن مش هيقدر يعدلها.

## Acceptance criteria

- [x] A published page renders its Arabic and English body
- [x] An unpublished page is not reachable

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
