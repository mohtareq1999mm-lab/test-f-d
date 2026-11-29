# FE-PAY-02 — Purchase request flow (issue #144)

## اللي اتعمل

طرق الدفع وتعليماتها من الـAPI، الإثبات إجباري إلا لو الإجمالي صفر، والطلب بيروح لصفحة حالته.

**الملفات:** `web/app/[locale]/packages/[id]/buy/page.tsx`, `web/components/PurchaseForm.tsx`

## ليه

الدفع يدوي (تحويل) ومراجعته عند الأدمن.

## البدائل

بوابة دفع: خارج النطاق المتفق عليه.

## Acceptance criteria

- [x] The methods come from the API with their instructions
- [x] A proof is required unless the total is zero
- [x] The request lands on its status screen

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
