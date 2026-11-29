# FE-VIS-03 — Search box and results page (issue #119)

## اللي اتعمل

البحث بيحفظ الـquery والفلاتر في الـURL والـpagination بيحافظ عليهم، والنتيجة الفاضية بتوضح.

**الملفات:** `web/app/[locale]/search/page.tsx`, `web/components/SearchFilters.tsx`

## ليه

الـURL هو الحالة، فالرابط يتشارك والـback بيشتغل.

## البدائل

state في الـclient بس: بيضيع بعد refresh.

## Acceptance criteria

- [x] Searching keeps the query in the URL
- [x] Results paginate without losing the filters
- [x] An empty result shows a clear message

## التحقق

اتجرّب على التطبيق الشغّال بالـseed data (screenshots في الـPR)، والكود اتراجع.
