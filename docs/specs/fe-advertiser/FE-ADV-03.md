# FE-ADV-03 — Media uploader with the package limits (issue #135)

## اللي اتعمل

حدود الصور من الـAPI (عدد وحجم)، وملف زيادة بيترفض قبل الرفع، والغلاف هو أول صورة.

**الملفات:** `web/components/AdForm.tsx`

## ليه

الحدود بتختلف بالباقة والـallowance.

## البدائل

رفض بعد الرفع: بيضيّع نت المعلن.

## Acceptance criteria

- [ ] The limits come from the API
- [ ] Too many or too large a file is refused before upload
- [ ] The chosen cover is the one the card shows

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
