# FE-ACC-04 — Profile, area and location (issue #131)

## اللي اتعمل

اختيار المنطقة من locations الـAPI، حفظ البيانات بيعرض الجديد، وتغيير الباسورد بيطلب الحالي.

**الملفات:** `web/app/[locale]/my/profile/page.tsx`

## ليه

الـAPI بيشترط الباسورد الحالي.

## البدائل

تغيير بدون الحالي: أضعف أمنيًا.

## Acceptance criteria

- [ ] The location picker uses the API locations
- [ ] Saving shows the updated profile
- [ ] Changing the password asks for the current one

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
