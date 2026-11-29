# FE-PAY-04 — Rejected payment request (issue #146)

## اللي اتعمل

السبب بيظهر، طلب جديد بيبدأ من نفس الباقة، والطلب القديم بيحتفظ بحالته.

**الملفات:** `web/app/[locale]/my/payments/page.tsx`

## ليه

الطلب المرفوض بيتقفل ومبيتعدلش.

## البدائل

تعديل الطلب المرفوض: بيضيّع السجل.

## Acceptance criteria

- [ ] The reason is shown
- [ ] A new request starts from the same package
- [ ] The old request keeps its state

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
