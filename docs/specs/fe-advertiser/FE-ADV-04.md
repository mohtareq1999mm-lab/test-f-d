# FE-ADV-04 — Inherited and newly required fields (issue #137)

## اللي اتعمل

الحقل الموروث بيظهر، الحقل الجديد الإجباري بيتطلب عند التعديل، والقيمة القديمة بتفضل.

**الملفات:** `web/components/AdForm.tsx`

## ليه

القسم الفرعي بيورّث حقول الأب.

## البدائل

فورم ثابت: بيفقد الحقول الجديدة.

## Acceptance criteria

- [x] An inherited field appears in the form
- [x] A new required field is asked for at the next edit
- [x] The old value is kept where the field still exists

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
