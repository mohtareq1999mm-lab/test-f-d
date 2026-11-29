# FE-ADV-02 — Field types in the form and on the ad page (issue #134)

## اللي اتعمل

كل نوع حقل ليه input يناسبه (رقم، اختيار، yes/no، تاريخ، لون)، السعر بيتنسق، ونفس النوع بيتعرض كنص في صفحة الإعلان.

**الملفات:** `web/components/AdForm.tsx`, `web/components/FieldValue.tsx`

## ليه

الأنواع بتيجي من field_types في الـAPI.

## البدائل

input نص لكل حاجة: يسيب التحقق للـAPI بس.

## Acceptance criteria

- [x] Each type renders an input that fits it
- [x] A price field formats as a price
- [x] The same type renders as text on the ad page

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
