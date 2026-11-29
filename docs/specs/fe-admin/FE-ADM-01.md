# FE-ADM-01 — Admin shell and dashboard (issue #148)

## اللي اتعمل

القايمة بتعرض المسموح بس (permissions من /me)، الأرقام من /admin/dashboard، والمنطقة بدون صلاحية بتتحول.

**الملفات:** `web/app/[locale]/admin/layout.tsx`, `web/app/[locale]/admin/page.tsx`

## ليه

الـAPI بيفحص كل طلب، والواجهة بتخفي بس.

## البدائل

إخفاء بالـrole: صلاحيات الأدمن مرنة.

## Acceptance criteria

- [x] The menu shows only permitted areas
- [x] The dashboard counts come from the API
- [x] An area without permission is not reachable

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
