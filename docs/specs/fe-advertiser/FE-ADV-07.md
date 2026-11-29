# FE-ADV-07 — Pause, resume and delete (issue #139)

## اللي اتعمل

إيقاف وتشغيل بيغيّر الحالة، الحذف بيطلب تأكيد، والإعلان بيختفي بعد الحذف.

**الملفات:** `web/app/[locale]/my/ads/page.tsx`, `web/components/Confirm.tsx`

## ليه

الحذف soft delete عند الـAPI.

## البدائل

confirm() المتصفح: مش RTL ولا متصمم.

## Acceptance criteria

- [x] Pause and resume change the status the list shows
- [x] Delete asks for confirmation first
- [x] The ad leaves the list after delete

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
