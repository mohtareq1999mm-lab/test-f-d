# FE-PAY-04 — Rejected payment request (issue #146)

## اللي اتعمل

السبب بيظهر، طلب جديد بيبدأ من نفس الباقة، والطلب القديم بيحتفظ بحالته.

**الملفات:** `web/app/[locale]/my/payments/page.tsx`

## ليه

الطلب المرفوض بيتقفل ومبيتعدلش.

## البدائل

تعديل الطلب المرفوض: بيضيّع السجل.

## Acceptance criteria

- [x] The reason is shown
- [x] A new request starts from the same package
- [x] The old request keeps its state

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
