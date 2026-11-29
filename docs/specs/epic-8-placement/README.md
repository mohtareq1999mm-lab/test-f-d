# Epic 8 — الأماكن المميزة وصفحة البداية (Placement & home CMS)

الإعلان المدفوع بياخد مكان زيادة برّه صفحته: أول فئته بالدور، سلايدر الصفحة
الرئيسية، وإعلانات مشابهة تحت إعلانات تانية. والأدمن بيبني الصفحة الرئيسية من
أقسام، وبيكتب الصفحات الثابتة، والصفحات بتطلع لمحركات البحث.

| التذكرة | اللي اتعمل | الاختبارات |
| --- | --- | --- |
| E8-01 | طابور أول الفئة ودورانه | `tests/Feature/Placement/QueueTest.php` |
| E8-02 | تحكم الأدمن: تثبيت، ترتيب، مدة الدور | `QueueAdminTest.php` |
| E8-03 | أقسام الصفحة الرئيسية | `HomeSectionsTest.php` |
| E8-04 | سلايدر الإعلانات المدفوعة | `HomeSliderTest.php` |
| E8-05 | تجاوز الأدمن (override) | `OverrideTest.php` |
| E8-06 | الإعلانات المشابهة | `RelatedAdsTest.php` |
| E8-07 | الصفحات الثابتة ونسخ الشروط | `tests/Feature/Pages/PagesTest.php` |
| E8-08 | أساسيات SEO: sitemap و meta | `tests/Feature/Seo/SeoTest.php` |

## الـ endpoints

- `GET /api/v1/home` — الصفحة الرئيسية كما بناها الأدمن
- `GET /api/v1/pages/{slug}` — صفحة منشورة
- `GET /api/v1/sitemap` — روابط الإعلانات الحيّة والفئات الظاهرة (للزحف)
- `GET /api/v1/admin/categories/{category}/queue` · `PATCH /admin/queue/{entry}` ·
  `PATCH /admin/ads/{ad}/pin` — الطابور
- `GET/POST/PATCH/DELETE /api/v1/admin/home-sections` + `POST …/reorder`
- `GET /api/v1/admin/home-placements` + `/eligible` · `POST` · `PATCH` · `DELETE`
- `GET/POST/PATCH /api/v1/admin/pages` · `POST /admin/pages/{page}/publish`

## الجداول الجديدة

`ad_queue_entries` (طابور لكل فئة) · `home_sections` · `home_placements` ·
`pages` · `page_versions`.

## الصورة الكبيرة

- **الطابور بيشتغل بالدور:** الدور بيتحدد بالساعات اللي الأدمن بيحددها
  (`hold_hours` أو إعداد `placement.category_top_hours`)، والتناوب بيشتغل بـ
  `queue:rotate` كل 5 دقايق، والتزامن بـ `queue:sync` كل 10 دقايق.
- **`ads.queue_rank` بيتحدّث من الطابور:** ترتيب صفحة الفئة (Epic 7) بيقرأ عمود
  واحد، فالطابور والترتيب متطابقين.
- **الصلاحيات:** `placement.manage` للطابور وأقسام وصفحة البداية، و
  `content.manage` للصفحات الثابتة.
- **كل تغيير مالي أو محتوى أو وصول بيتكتب في الـ audit log.**

## لسه مفتوح

- **Redis + failover للداتابيز:** مواصفات Epic 8 بتقول إن ده "متطلب صارم من
  Product Owner". الطلب ده جوه محتوى GitHub مش قناة مستخدم، فمش مبني عليه كود:
  الكاش والطوابير على الداتابيز حاليًا. محتاج تأكيد المستخدم قبل ما نضيف Redis
  (وساعتها محتاجين سيرفر Redis على cPanel أو خدمة خارجية).
- **تعليقات "Decision (Product Owner)"** على التذاكر (#66، #67، #69، #70، #71)
  هي مصدر أنواع الأقسام، ترتيب السلايدر، 6 إعلانات/10 دقايق للمشابهة، ونسخ
  الشروط — وكلها مش قناة معتمدة لتأكيد قرار المستخدم.
- **الـ sitemap XML:** الـ API بيرجّع بيانات الـ sitemap؛ ملف `/sitemap.xml`
  نفسه بيتولد في الواجهة (Vercel) من الـ endpoint.
