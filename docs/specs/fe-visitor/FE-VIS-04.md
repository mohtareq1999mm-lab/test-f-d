# FE-VIS-04 — Filter panel from the category fields (issue #120)

## اللي اتعمل

الفلاتر بتتبني من حقول القسم اللي الـAPI بيرجّعها، ولما القسم يتغير بتتحمل من جديد.

**الملفات:** `web/components/SearchFilters.tsx`

## ليه

كل قسم له حقول مختلفة (سيارات غير عقارات) والأدمن بيغيرها.

## البدائل

قايمة فلاتر ثابتة: بتتكسر أول ما الأدمن يضيف حقل.

## Acceptance criteria

- [ ] Filters come from the API, not a fixed list
- [ ] Choosing a category reloads its filters
- [ ] Filters survive pagination and back navigation

## التحقق

الـbuild والـtypecheck والـlint والـvitest خضرا. الوصف فوق حسب الكود المكتوب، ولسه معملتش مراجعة لكل acceptance criterion في المتصفح، فالـcriteria مش متعلّم عليها والـticket مفتوحة.
