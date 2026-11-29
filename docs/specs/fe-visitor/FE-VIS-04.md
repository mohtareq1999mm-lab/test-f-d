# FE-VIS-04 — Filter panel from the category fields (issue #120)

## اللي اتعمل

الفلاتر بتتبني من حقول القسم اللي الـAPI بيرجّعها، ولما القسم يتغير بتتحمل من جديد.

**الملفات:** `web/components/SearchFilters.tsx`

## ليه

كل قسم له حقول مختلفة (سيارات غير عقارات) والأدمن بيغيرها.

## البدائل

قايمة فلاتر ثابتة: بتتكسر أول ما الأدمن يضيف حقل.

## Acceptance criteria

- [x] Filters come from the API, not a fixed list
- [x] Choosing a category reloads its filters
- [x] Filters survive pagination and back navigation

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
