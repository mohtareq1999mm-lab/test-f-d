# FE-VIS-09 — Review form and rating box (issue #125)

## اللي اتعمل

التقييم بدرجتين، والصندوق بيعرض المتوسط والعدد، والزائر المجهول بيتطلب منه الدخول.

**الملفات:** `web/components/ReviewForm.tsx`, `web/components/RatingBox.tsx`

## ليه

الـAPI بيحدد مين يقدر يقيّم.

## البدائل

نجوم بدرجة واحدة: أبسط بس مفيش تفصيل.

## Acceptance criteria

- [x] The form posts the two ratings
- [x] The rating box shows the average and count
- [x] A signed-out visitor is asked to sign in first

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
