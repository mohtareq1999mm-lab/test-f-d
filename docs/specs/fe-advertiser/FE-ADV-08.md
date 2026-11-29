# FE-ADV-08 — Rejection and suspension messages (issue #140)

## اللي اتعمل

سبب الرفض أو الإيقاف من الـAPI، الإعلان المرفوض بيعرض "عدّل"، والموقوف بيشرح الخطوة.

**الملفات:** `web/app/[locale]/my/ads/page.tsx`

## ليه

السبب كتبه الأدمن.

## البدائل

رسالة عامة: مش بتفيد.

## Acceptance criteria

- [x] The reason from the API is shown
- [x] A rejected ad offers the edit action
- [x] A suspended ad explains what to do

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
