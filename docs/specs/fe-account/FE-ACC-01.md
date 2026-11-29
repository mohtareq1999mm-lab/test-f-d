# FE-ACC-01 — Registration and email code (issue #128)

## اللي اتعمل

رسائل الـvalidation من الـAPI، شاشة الكود فيها إعادة إرسال، والحساب المفعّل بيدخل مباشرة.

**الملفات:** `web/components/RegisterForm.tsx`

## ليه

الرسائل بتتترجم في الـAPI عشان تفضل واحدة في كل الواجهات.

## البدائل

validation على الـclient بس: بيكرر القواعد وبيختلف عن الـAPI.

## Acceptance criteria

- [x] Validation messages come from the API and read naturally in both languages
- [x] The code screen resends the code
- [x] A verified account lands signed in

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
