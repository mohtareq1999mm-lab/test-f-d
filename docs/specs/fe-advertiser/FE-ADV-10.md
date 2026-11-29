# FE-ADV-10 — Move a free ad into a package (issue #143)

## اللي اتعمل

نقل إعلان مجاني لباقة بتأكيد، وقسم مقيّد بيشرح للمستخدم المجاني ليه مقفول، والإعلان بيعرض حالته بعد النقل.

**الملفات:** `web/app/[locale]/my/ads/page.tsx`

## ليه

النقل بيستهلك مكان من الباقة.

## البدائل

نقل بدون تأكيد: مكلف.

## Acceptance criteria

- [ ] The move asks for confirmation first
- [ ] A restricted category tells a free user why it is locked
- [ ] The ad shows the package state after the move

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
