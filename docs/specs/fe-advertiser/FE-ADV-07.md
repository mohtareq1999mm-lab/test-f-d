# FE-ADV-07 — Pause, resume and delete (issue #139)

## اللي اتعمل

إيقاف وتشغيل بيغيّر الحالة، الحذف بيطلب تأكيد، والإعلان بيختفي بعد الحذف.

**الملفات:** `web/app/[locale]/my/ads/page.tsx`, `web/components/Confirm.tsx`

## ليه

الحذف soft delete عند الـAPI.

## البدائل

confirm() المتصفح: مش RTL ولا متصمم.

## Acceptance criteria

- [ ] Pause and resume change the status the list shows
- [ ] Delete asks for confirmation first
- [ ] The ad leaves the list after delete

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
