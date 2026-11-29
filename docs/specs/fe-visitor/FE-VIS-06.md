# FE-VIS-06 — Ad card in both languages (issue #122)

## اللي اتعمل

الكارت بيعرض شارة "مميز" و"جديد" والسعر، ولو مفيش صورة بيعرض placeholder نضيف، ومظبوط RTL وLTR.

**الملفات:** `web/components/AdCardTile.tsx`

## ليه

نفس الكارت في الهوم والبحث، فلازم يشتغل من غير صورة.

## البدائل

الاعتماد على صورة افتراضية من السيرفر: طلب زيادة لكل كارت.

## Acceptance criteria

- [ ] The card shows the featured badge and the price
- [ ] A missing image leaves a clean placeholder
- [ ] The card reads correctly in RTL and LTR

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
