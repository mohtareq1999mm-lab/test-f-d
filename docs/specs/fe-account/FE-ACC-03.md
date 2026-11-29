# FE-ACC-03 — Google sign-in (issue #130)

## اللي اتعمل

زر جوجل الرسمي بيظهر لما NEXT_PUBLIC_GOOGLE_CLIENT_ID يتحدد وبيبعت id_token لـ/auth/google. المستخدم الجديد بيروح لصفحة البيانات يكمل الموبايل والمنطقة (needs_profile_details). قفل النافذة مبيعملش حاجة.

**الملفات:** `web/components/GoogleButton.tsx`, `web/lib/auth.ts (signInWithGoogle)`

## ليه

الـAPI بيتحقق من التوكن وبيعمل الحساب، فالواجهة مبتحتاش سر.

## البدائل

OAuth redirect كامل: محتاج routes في الـAPI والـpopup أبسط.

## Acceptance criteria

- [ ] The button signs in when the API is configured for it
- [ ] A first-time Google user is asked for mobile and area
- [ ] A cancelled popup leaves the page usable

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
