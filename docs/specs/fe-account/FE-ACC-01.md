# FE-ACC-01 — Registration and email code (issue #128)

## اللي اتعمل

رسائل الـvalidation من الـAPI، شاشة الكود فيها إعادة إرسال، والحساب المفعّل بيدخل مباشرة.

**الملفات:** `web/components/RegisterForm.tsx`

## ليه

الرسائل بتتترجم في الـAPI عشان تفضل واحدة في كل الواجهات.

## البدائل

validation على الـclient بس: بيكرر القواعد وبيختلف عن الـAPI.

## Acceptance criteria

- [ ] Validation messages come from the API and read naturally in both languages
- [ ] The code screen resends the code
- [ ] A verified account lands signed in

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
