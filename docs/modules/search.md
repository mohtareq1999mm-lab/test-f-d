# Search — البحث والترتيب

`app/Modules/Search/`

## المسؤولية

البحث بالكلمة، الفلاتر والترتيب، خريطة الموقع، وبناء نسخة البحث.

## الطبقات

**الـProvider** (1)

- `SearchServiceProvider`

**الـRoutes** (1)

- `api`

**الخدمات** (3)

- `AdIndex`
- `AdSearchService`
- `Sitemap`

**Support** (1)

- `ArabicText`

**عقود الـRepositories** (1)

- `SearchRepository`

**تنفيذ الـRepositories** (1)

- `EloquentSearchRepository`

**Controllers** (2)

- `SearchController`
- `SitemapController`

**FormRequests** (2)

- `SearchFiltersRequest`
- `SearchIndexRequest`

**أوامر الكونسول** (1)

- `RebuildSearchIndex`

**الـmigrations** (1)

- `2026_11_29_070000_add_search_columns`

**اختبارات Feature** (6)

- `CategoryOrderTest`
- `FilterTest`
- `IndexTest`
- `KeywordTest`
- `SeoTest`
- `SortTest`

## ملاحظات

- `Ad::search` (Scout) سايب في `AdSearchService` بشكل مقصود: هو محرك البحث نفسه، ولفّه في repository كان هيخفي إن النتائج جاية من محرك مش من قاعدة البيانات.
- المسار: المحرك بيجيب المرشحين، بعدين فلترة وترتيب وصفحات في query واحدة، فالنتيجة واحدة أي كان المحرك.
- `ArabicText` بيوحّد الهمزات والتاء المربوطة قبل البحث، و`matchesTerm` بيمنع إن كلمة جزئية تجيب إعلان تاني.
- `visibleAds` هو المكان اللي بيتحمّل فيه كل اللي الـResource بيقراه، عشان عدد الـqueries ما يكبرش مع عدد الإعلانات (متغطي بـ`QueryCountTest`).

المجموع: 20 ملف PHP.
