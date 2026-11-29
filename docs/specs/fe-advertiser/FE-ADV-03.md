# FE-ADV-03 — Media uploader with the package limits (issue #135)

## اللي اتعمل

حدود الصور من الـAPI (عدد وحجم)، وملف زيادة بيترفض قبل الرفع، والغلاف هو أول صورة.

**الملفات:** `web/components/AdForm.tsx`

## ليه

الحدود بتختلف بالباقة والـallowance.

## البدائل

رفض بعد الرفع: بيضيّع نت المعلن.

## Acceptance criteria

- [x] The limits come from the API
- [x] Too many or too large a file is refused before upload
- [x] The chosen cover is the one the card shows

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
