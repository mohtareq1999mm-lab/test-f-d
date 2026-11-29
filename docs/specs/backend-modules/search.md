# MOD-SRC-09 — وحدة Search (issue #169)

## المطلوب

الفهرس اللي الإعلان بيتكتب فيه، الاستعلام اللي بحث الزائر بيتحوّل له، الـsitemap
اللي محركات البحث بتقراه، والأمر اللي بيعيد بناء الفهرس من الداتابيز.

## اللي اتعمل بالظبط

6 ملفات اتنقلوا لـ`app/Modules/Search/`:

| المجموعة | الملفات |
| --- | --- |
| Services | `AdIndex` (كتابة الإعلان في الفهرس)، `AdSearchService` (الاستعلام)، `Sitemap` |
| Controllers | `SearchController`, `SitemapController` |
| Console | `RebuildSearchIndex` (`search:rebuild`) |

`SearchServiceProvider` اتسجّل في `bootstrap/providers.php` وبيسجّل الأمر.

## القرارات وليه، والبدائل

### 1. الـSitemap جوه Search

**القرار:** `Sitemap` و`SitemapController` في وحدة البحث.

**ليه:** الـsitemap هو نفس السؤال اللي البحث بيسأله ("إيه الإعلانات الحية؟") بس
بمخرَج مختلف: XML لمحركات البحث بدل نتايج للزائر. نفس الفلاتر (منشور، مش موقوف،
مش منتهي).

**البدائل:** وحدة `Seo` منفصلة — بتفصل ملفين اتنين عن المصدر اللي بيحدد إيه اللي
يظهر. أو في Content مع الصفحات الثابتة — بس الصفحات مالهاش علاقة بفهرسة الإعلانات.

### 2. `AdIndex` في Search مش في Ads

**القرار:** كتابة الإعلان في Meilisearch في `Search/Services/AdIndex`، والـAds
بتنادي عليها.

**ليه:** البحث هو اللي بيملك شكل الفهرس والـindex settings. لو كانت في Ads، كل
تغيير في البحث كان هيلزمه تعديل في وحدة تانية.

**البدائل:** `Searchable` trait على الـmodel يكتب مباشرة — Laravel Scout بيعمل كده
افتراضيًا، بس إحنا محتاجين تحكم في الـindex (حقول عربية، ranking، إعادة بناء) وده
مكانه الطبيعي في وحدة البحث.

### 3. Meilisearch مش Elasticsearch

**القرار:** Scout + Meilisearch.

**ليه:** ده قرار Epic 7 اللي اتخذ قبل التحويل: بحث عربي خفيف، Docker image واحدة،
وبيدعم typo tolerance. Elasticsearch أقوى بس بيحتاج موارد أكتر.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس اسم الأمر `search:rebuild`.
