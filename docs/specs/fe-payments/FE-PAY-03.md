# FE-PAY-03 — Coupon field and price preview (issue #145)

## اللي اتعمل

كوبون صالح بيعرض الخصم والإجمالي، وغير الصالح بيشرح السبب، والخصم هو اللي رجّعه الـAPI.

**الملفات:** `web/components/PurchaseForm.tsx`

## ليه

الحساب عند الـAPI (my/coupons/preview).

## البدائل

حساب الخصم في الواجهة: ممكن يختلف.

## Acceptance criteria

- [x] A valid coupon shows the discount and total
- [x] An invalid coupon explains why
- [x] The discount is the one the API returned

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
