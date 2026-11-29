# FE-PAY-03 — Coupon field and price preview (issue #145)

## اللي اتعمل

كوبون صالح بيعرض الخصم والإجمالي، وغير الصالح بيشرح السبب، والخصم هو اللي رجّعه الـAPI.

**الملفات:** `web/components/PurchaseForm.tsx`

## ليه

الحساب عند الـAPI (my/coupons/preview).

## البدائل

حساب الخصم في الواجهة: ممكن يختلف.

## Acceptance criteria

- [ ] A valid coupon shows the discount and total
- [ ] An invalid coupon explains why
- [ ] The discount is the one the API returned

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
