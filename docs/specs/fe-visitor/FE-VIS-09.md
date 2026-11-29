# FE-VIS-09 — Review form and rating box (issue #125)

## اللي اتعمل

التقييم بدرجتين، والصندوق بيعرض المتوسط والعدد، والزائر المجهول بيتطلب منه الدخول.

**الملفات:** `web/components/ReviewForm.tsx`, `web/components/RatingBox.tsx`

## ليه

الـAPI بيحدد مين يقدر يقيّم.

## البدائل

نجوم بدرجة واحدة: أبسط بس مفيش تفصيل.

## Acceptance criteria

- [ ] The form posts the two ratings
- [ ] The rating box shows the average and count
- [ ] A signed-out visitor is asked to sign in first

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
