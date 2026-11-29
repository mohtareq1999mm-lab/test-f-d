# FE-VIS-05 — Sort control and category page (issue #121)

## اللي اتعمل

الترتيب في الـURL، وصفحة القسم بتعرض إعلاناته وأقسامه الفرعية.

**الملفات:** `web/components/SearchFilters.tsx`, `web/app/[locale]/search/page.tsx`

## ليه

نفس سبب الـURL كحالة.

## البدائل

صفحة منفصلة لكل قسم بكود مكرر.

## Acceptance criteria

- [ ] The chosen sort is kept in the URL
- [ ] A category page shows its ads and subcategories
- [ ] The list updates without a full reload of the page shell

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
