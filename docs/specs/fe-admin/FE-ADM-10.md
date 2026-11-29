# FE-ADM-10 — Partners, coupon batches and the coupon dashboard (issue #157)

## اللي اتعمل

إنشاء شريك، دفعة بتولّد أكوادها، ولوحة بحالات الكوبونات.

**الملفات:** `web/app/[locale]/admin/partners`, `web/app/[locale]/admin/coupons`

## ليه

الأكواد بتتولد عند الـAPI.

## البدائل

توليد في الواجهة: غير آمن.

## Acceptance criteria

- [ ] A partner can be created
- [ ] A batch generates its codes
- [ ] The dashboard shows the coupon states

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
