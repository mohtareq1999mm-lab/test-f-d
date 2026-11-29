# FE-VIS-10 — Report an ad (issue #126)

## اللي اتعمل

الأسباب من الـAPI، والبلاغ بيتأكد للزائر، والبلاغ المكرر بيتعامل معاه برسالة من الـAPI.

**الملفات:** `web/app/[locale]/ads/[address]/report/page.tsx`, `web/components/ReportForm.tsx`

## ليه

الأسباب بيديرها الأدمن.

## البدائل

قايمة أسباب ثابتة: بتتأخر عن الـAPI.

## Acceptance criteria

- [ ] The reasons come from the API
- [ ] A report is confirmed back to the visitor
- [ ] Reporting twice is handled

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
