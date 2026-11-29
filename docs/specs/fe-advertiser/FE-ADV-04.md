# FE-ADV-04 — Inherited and newly required fields (issue #137)

## اللي اتعمل

الحقل الموروث بيظهر، الحقل الجديد الإجباري بيتطلب عند التعديل، والقيمة القديمة بتفضل.

**الملفات:** `web/components/AdForm.tsx`

## ليه

القسم الفرعي بيورّث حقول الأب.

## البدائل

فورم ثابت: بيفقد الحقول الجديدة.

## Acceptance criteria

- [ ] An inherited field appears in the form
- [ ] A new required field is asked for at the next edit
- [ ] The old value is kept where the field still exists

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
