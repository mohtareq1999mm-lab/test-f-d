# FE-ADV-01 — Ad form built from the category fields (issue #132)

## اللي اتعمل

الفورم بيتبني من /categories/{id}/form، الحقل الإجباري بيتفحص قبل الإرسال، والإعلان بيظهر في قايمة صاحبه.

**الملفات:** `web/components/AdForm.tsx`, `web/app/[locale]/my/ads/new/page.tsx`

## ليه

الحقول بتختلف حسب القسم.

## البدائل

فورم لكل قسم: مش هيتحمل أقسام الأدمن.

## Acceptance criteria

- [x] The form is built from `/categories/{id}/form`
- [x] A required field is enforced before sending
- [x] Saving shows the ad in the owner list

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
