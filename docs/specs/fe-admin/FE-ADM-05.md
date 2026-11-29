# FE-ADM-05 — Report queue (issue #152)

## اللي اتعمل

البلاغات بسببها، معالجة البلاغ بتطلب ملاحظة، وإيقاف الإعلان بيشيله من الموقع.

**الملفات:** `web/app/[locale]/admin/reports/page.tsx`

## ليه

الملاحظة بتتسجل في audit.

## البدائل

إغلاق بدون ملاحظة: بيفقد السبب.

## Acceptance criteria

- [ ] Reports list with their reason
- [ ] Handling a report asks for a note
- [ ] Suspending the ad removes it from the live site

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
