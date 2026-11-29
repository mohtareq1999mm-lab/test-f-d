# FE-VIS-10 — Report an ad (issue #126)

## اللي اتعمل

الأسباب من الـAPI، والبلاغ بيتأكد للزائر، والبلاغ المكرر بيتعامل معاه برسالة من الـAPI.

**الملفات:** `web/app/[locale]/ads/[address]/report/page.tsx`, `web/components/ReportForm.tsx`

## ليه

الأسباب بيديرها الأدمن.

## البدائل

قايمة أسباب ثابتة: بتتأخر عن الـAPI.

## Acceptance criteria

- [x] The reasons come from the API
- [x] A report is confirmed back to the visitor
- [x] Reporting twice is handled

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
