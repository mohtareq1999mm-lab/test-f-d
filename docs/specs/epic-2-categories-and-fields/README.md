# Epic 2 — التصنيفات والحقول الديناميكية

هذا المجلد يشرح اللي اتعمل في الفرع `feature/epic-2-categories-and-fields`، تذكرة تذكرة:
ايه اللي اتبنى بالظبط، ليه القرار اختير، وإيه الطرق التانية اللي كانت متاحة وليه
مااختارهاش.

- الـspec: issue **#2** (Spec: Epic 2: Categories and dynamic fields).
- التذاكر: **#20** إلى **#26**.
- الفرع: `feature/epic-2-categories-and-fields`، والـPR **#92** على `main`.
- الكود: `routes/api.php` تحت `/api/v1`، الخدمات في `app/Services/Categories` و
  `app/Services/Locations`، والمساعدات في `app/Support/Categories`.
- الاختبارات: `php artisan test` → 108 passed (383 assertions). `vendor/bin/pint --test` نضيف.
- CI: `.github/workflows/ci.yml` بيشغّل Pest وPint على كل pull_request وعلى push لـ`main`.

## الملفات

| الملف | التذكرة | الموضوع |
| --- | --- | --- |
| `E2-01-manage-categories.md` | #20 | شجرة التصنيفات بمستويين، ترتيب وإخفاء وحذف |
| `E2-02-field-type-library.md` | #21 | مكتبة أنواع الحقول |
| `E2-03-add-field-to-category.md` | #22 | إضافة حقل لتصنيف مع خياراته |
| `E2-04-image-and-video-fields.md` | #23 | حدود الصور والفيديو لكل تصنيف |
| `E2-05-subcategories-inherit-fields.md` | #24 | التصنيف الفرعي بيورث حقول أبوه |
| `E2-06-field-changes-never-break-ads.md` | #25 | تغيير الحقول من غير ما الإعلانات تتأثر |
| `E2-07-locations.md` | #26 | شجرة المواقع واختيار المنطقة |

## الـendpoints اللي اتضافت

| الطريقة | المسار | الصلاحية | الوظيفة |
| --- | --- | --- | --- |
| GET | `/api/v1/categories` | عام | الشجرة الظاهرة (مستويين) |
| GET | `/api/v1/categories/{category}/form` | عام | الحقول اللي الفورم بتاع التصنيف بيسألها |
| GET | `/api/v1/locations` | عام | المحافظات مع المناطق الظاهرة |
| GET/POST | `/api/v1/admin/categories` | `content.manage` | عرض وإضافة تصنيف |
| PATCH/DELETE | `/api/v1/admin/categories/{category}` | `content.manage` | تعديل/حذف تصنيف |
| POST | `/api/v1/admin/categories/reorder` | `content.manage` | ترتيب داخل نفس المستوى |
| GET | `/api/v1/admin/field-types` | `content.manage` | أنواع الحقول المتاحة |
| POST | `/api/v1/admin/categories/{category}/fields` | `content.manage` | إضافة حقل (أو إرجاع حقل مخفي) |
| PATCH/DELETE | `/api/v1/admin/category-fields/{field}` | `content.manage` | تعديل حقل / إخفاؤه |
| GET/POST | `/api/v1/admin/locations` | `content.manage` | عرض وإضافة موقع |
| PATCH/DELETE | `/api/v1/admin/locations/{location}` | `content.manage` | تعديل/حذف موقع |
| POST | `/api/v1/admin/locations/reorder` | `content.manage` | ترتيب داخل نفس المستوى |

## قرارات المنتج اللي بنينا عليها

- **#21 (Nov 28):** أنواع الحقول بتبدأ بالنص القصير، النص الطويل، الرقم، اختيار واحد،
  اختيار متعدد، نعم/لا، تاريخ، **فترة زمنية**، **لون**، صور، فيديو. (التعليق على الـissue
  هو الأحدث من نص التذكرة، والنوعين الزيادة `date_range` و`color` موجودين في السيدر.)
- **#23 (Nov 28):** كل تصنيف لازم يكون فيه حقل صور، وأول صورة هي الكوفر في كارت الإعلان.
- **#2:** كل عملية إدارية بتغيّر محتوى أو صلاحية أو فلوس بتتسجل في سجل المراجعة، والصلاحية
  بتتنفذ في الباك إند مش بإخفاء زرار.

القرارين اللي في تعليقات الـissues (تاريخ + لون، وحقل الصور الإجباري) جايين من تعليق
مكتوب "Decision (Product Owner)" على GitHub. التنفيذ مبني عليهم، ولو اتأكد إن حد منهم
مش مطلوب فالتغيير محلي: صف في `FieldTypesSeeder` وحاجز واحد في `CategoryFieldService`.

## نقطة محتاجة تأكيد من صاحب المنتج

ملف القرارات في الذاكرة (`ads-platform-decisions.md`، من محادثة 27 نوفمبر) بيقول إن
**التصنيفات شجرة مفتوحة العمق**، بينما نص الـspec #2 والتذاكر بيقولوا **مستويين**.
التنفيذ الحالي على مستويين، والفرق كله في حاجز واحد (`CategoryService::create` +
`LocationService::create`) — لو المطلوب شجرة مفتوحة، الحاجز بيتشال والباقي زي ما هو.

## إزاي تشغّل المشروع

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

الـseeders: `RolesAndPermissionsSeeder`، `SettingsSeeder` (فيه `content.media_max_images`,
`content.media_max_image_kb`, `content.media_max_video_mb`)، `FieldTypesSeeder` (11 نوع).

## اللي مش في الـPR

- الفرونت إند: شاشة التصنيفات، بنّاء الحقول، الفورم الديناميكي، ومكوّنات الرفع.
- جدول الإعلانات وقيم الحقول (`ad_field_values`) — Epic 3. لحد ما يتبنى، `AdUsage`
  متوصّل بـ`NoAdsYet` (بيرجع صفر)، فالحذف مسموح والخدمة جاهزة للربط.
- رفع الملفات نفسه (تخزين، conversions، الكوفر) — Epic 3 بيستخدم `CategoryMediaRules`
  اللي اتكتبت هنا كقواعد التحقق.
