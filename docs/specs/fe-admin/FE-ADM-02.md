# FE-ADM-02 — Ad review queue (issue #149)

## اللي اتعمل

الطابور بيفلتر بالحالة والتعديلات المعلقة، القبول بيشيل الإعلان منه، والرفض بيطلب سبب.

**الملفات:** `web/app/[locale]/admin/ads/page.tsx`

## ليه

السبب بيوصل لصاحب الإعلان.

## البدائل

رفض بدون سبب: مش مفيد.

## Acceptance criteria

- [x] The queue filters by status and pending edits
- [x] Approving removes the ad from the queue
- [x] Rejecting asks for a reason

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
