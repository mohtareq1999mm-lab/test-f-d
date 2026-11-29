# FE-PAY-05 — Invoices list and PDF (issue #147)

## اللي اتعمل

الفواتير من الـAPI، الـPDF بينزل بـtoken الجلسة، وفاتورة مفقودة بتعرض رسالة.

**الملفات:** `web/app/[locale]/my/invoices/page.tsx`, `web/lib/auth.ts`

## ليه

الـPDF محمي فمينفعش رابط مباشر.

## البدائل

رابط عام: يكشف الفواتير.

## Acceptance criteria

- [ ] Invoices list from the API
- [ ] The PDF downloads with the session token
- [ ] A missing invoice shows a clear message

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
