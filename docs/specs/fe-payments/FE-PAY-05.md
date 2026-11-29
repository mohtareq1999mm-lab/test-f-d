# FE-PAY-05 — Invoices list and PDF (issue #147)

## اللي اتعمل

الفواتير من الـAPI، الـPDF بينزل بـtoken الجلسة، وفاتورة مفقودة بتعرض رسالة.

**الملفات:** `web/app/[locale]/my/invoices/page.tsx`, `web/lib/auth.ts`

## ليه

الـPDF محمي فمينفعش رابط مباشر.

## البدائل

رابط عام: يكشف الفواتير.

## Acceptance criteria

- [x] Invoices list from the API
- [x] The PDF downloads with the session token
- [x] A missing invoice shows a clear message

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
