# FE-ADM-05 — Report queue (issue #152)

## اللي اتعمل

البلاغات بسببها، معالجة البلاغ بتطلب ملاحظة، وإيقاف الإعلان بيشيله من الموقع.

**الملفات:** `web/app/[locale]/admin/reports/page.tsx`

## ليه

الملاحظة بتتسجل في audit.

## البدائل

إغلاق بدون ملاحظة: بيفقد السبب.

## Acceptance criteria

- [x] Reports list with their reason
- [x] Handling a report asks for a note
- [x] Suspending the ad removes it from the live site

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
