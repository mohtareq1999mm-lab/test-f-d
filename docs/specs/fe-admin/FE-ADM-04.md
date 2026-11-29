# FE-ADM-04 — Review moderation queue (issue #151)

## اللي اتعمل

طابور التقييمات، قبول ورفض بيحدّث الصف، والعملية الجماعية بتعرض كام واحد اتغيّر.

**الملفات:** `web/app/[locale]/admin/reviews/page.tsx`

## ليه

الـAPI بيرجّع العدد.

## البدائل

عملية فردية بس: بطيئة.

## Acceptance criteria

- [ ] The queue shows the pending reviews
- [ ] Approve and reject update the row
- [ ] The bulk action reports how many changed

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
