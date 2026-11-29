# FE-ADM-03 — Move an ad to another category (issue #150)

## اللي اتعمل

اختيار القسم من الأقسام الظاهرة، النقل بيتأكد، والطابور بيعرض القسم الجديد.

**الملفات:** `web/app/[locale]/admin/ads/page.tsx`

## ليه

النقل بيغيّر الحقول المطلوبة.

## البدائل

نقل بدون تأكيد: خطر.

## Acceptance criteria

- [ ] The category picker lists the visible categories
- [ ] The move is confirmed before it is sent
- [ ] The queue reflects the new category

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
