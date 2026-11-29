# FE-ACC-02 — Sign in, sign out and password recovery (issue #129)

## اللي اتعمل

الدخول بإيميل أو موبايل، رسالة واضحة للباسورد الغلط، وإعادة التعيين بتخلّص بباسورد جديد.

**الملفات:** `web/components/LoginForm.tsx`, `web/components/PasswordForms.tsx`, `web/app/[locale]/forgot`, `web/reset`

## ليه

الـAPI بيقبل الاتنين في حقل identifier.

## البدائل

حقلين منفصلين: يعقّد الشاشة.

## Acceptance criteria

- [x] Sign in accepts an email or a mobile number
- [x] A wrong password shows a clear message
- [x] Reset finishes with the new password accepted

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
