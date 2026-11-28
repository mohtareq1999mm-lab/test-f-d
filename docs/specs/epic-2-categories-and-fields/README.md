# Epic 2 — التصنيفات والحقول الديناميكية

هذا المجلد يشرح اللي اتعمل في الفرع `feature/epic-2-open-depth-and-ad-media-settings`،
تذكرة تذكرة: ايه اللي اتبنى بالظبط، ليه القرار اختير، وإيه الطرق التانية اللي كانت متاحة
وليه مااختارهاش.

- الـspec: issue **#2** (Spec: Epic 2: Categories and dynamic fields).
- التذاكر: **#20** إلى **#26**.
- الفرع: `feature/epic-2-open-depth-and-ad-media-settings`، والـPR على `main`.
- الكود: `routes/api.php` تحت `/api/v1`، الخدمات في `app/Services/Categories` و
  `app/Services/Locations`، والمساعدات في `app/Support/Categories` و`app/Support/Tree`
  و`app/Support/Media`.
- الاختبارات: `php artisan test` → 112 passed (415 assertions). `vendor/bin/pint --test` نضيف.
- CI: `.github/workflows/ci.yml` بيشغّل Pest وPint على كل pull_request وعلى push لـ`main`.

## الملفات

| الملف | التذكرة | الموضوع |
| --- | --- | --- |
| `E2-01-manage-categories.md` | #20 | شجرة تصنيفات بعمق مفتوح: ترتيب، نقل، إخفاء وحذف |
| `E2-02-field-type-library.md` | #21 | مكتبة أنواع الحقول |
| `E2-03-add-field-to-category.md` | #22 | إضافة حقل لتصنيف مع خياراته |
| `E2-04-image-and-video-fields.md` | #23 | الصور والفيديو: الحقل للقسم، والحدود من خانة الإعلان في الباقة |
| `E2-05-subcategories-inherit-fields.md` | #24 | التصنيف الفرعي بيورث حقول أبوه |
| `E2-06-field-changes-never-break-ads.md` | #25 | تغيير الحقول من غير ما الإعلانات تتأثر |
| `E2-07-locations.md` | #26 | شجرة المواقع بعمق مفتوح واختيار المنطقة |

## الـendpoints

| الطريقة | المسار | الصلاحية | الوظيفة |
| --- | --- | --- | --- |
| GET | `/api/v1/categories` | عام | الشجرة الظاهرة بكل مستوياتها |
| GET | `/api/v1/categories/{category}/form` | عام | الحقول اللي فورم التصنيف بيسألها |
| GET | `/api/v1/locations` | عام | شجرة المواقع الظاهرة |
| GET/POST | `/api/v1/admin/categories` | `content.manage` | عرض وإضافة تصنيف |
| PATCH/DELETE | `/api/v1/admin/categories/{category}` | `content.manage` | تعديل/نقل/حذف تصنيف |
| POST | `/api/v1/admin/categories/reorder` | `content.manage` | ترتيب داخل نفس المستوى |
| GET | `/api/v1/admin/field-types` | `content.manage` | أنواع الحقول المتاحة |
| POST | `/api/v1/admin/categories/{category}/fields` | `content.manage` | إضافة حقل (أو إرجاع حقل مخفي) |
| PATCH/DELETE | `/api/v1/admin/category-fields/{field}` | `content.manage` | تعديل حقل / إخفاؤه |
| GET/POST | `/api/v1/admin/locations` | `content.manage` | عرض وإضافة موقع |
| PATCH/DELETE | `/api/v1/admin/locations/{location}` | `content.manage` | تعديل/نقل/حذف موقع |
| POST | `/api/v1/admin/locations/reorder` | `content.manage` | ترتيب داخل نفس المستوى |

## قرارات المنتج اللي بنينا عليها

- **#21 (Nov 28، من محادثة واتساب 9:11 م):** أنواع الحقول بتبدأ بالنص القصير، النص الطويل،
  الرقم، اختيار واحد، اختيار متعدد، نعم/لا، تاريخ، **فترة زمنية**، **لون**، صور، فيديو.
- **#23 (Nov 28، من محادثة واتساب 9:52 م):** كل تصنيف لازم يكون فيه حقل صور، وأول صورة هي
  الكوفر في كارت الإعلان.
- **Nov 29، 12:35 ص — الأقسام والمواقع:** **عمق مفتوح**، أي عدد مستويات. مثال: عقارات ←
  شقق ← شقق للإيجار ← شقق للإيجار في القاهرة. المستويين اللي كانوا في الـspec اتلغوا.
- **Nov 29، 12:35 ص — حدود الصور:** مش من التصنيف، ومش من الباقة ككل. الحدود من **إعدادات
  كل خانة إعلان جوه الباقة**، وكل إعلان ليه إعداداته. مثال: باقة برو فيها 3 إعلانات، كل
  واحد فيهم ليه عدد الصور والحجم بتاعه.
- **#2:** كل عملية إدارية بتغيّر محتوى أو صلاحية أو فلوس بتتسجل في سجل المراجعة، والصلاحية
  بتتنفذ في الباك إند مش بإخفاء زرار.

## إزاي تشغّل المشروع

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

الـseeders: `RolesAndPermissionsSeeder`، `SettingsSeeder` (فيه `content.media_max_images`,
`content.media_max_image_kb`, `content.media_max_video_mb` كقيم بداية لخانة الإعلان)،
و`FieldTypesSeeder` (11 نوع).

## اللي مش في الـPR

- الفرونت إند: شاشة التصنيفات، بنّاء الحقول، الفورم الديناميكي، ومكوّنات الرفع.
- جدول الإعلانات وقيم الحقول وخانات الباقات — Epic 3 وEpic 4. `CategoryMediaRules` بياخد
  `MediaLimits` من اللي بيعرف الإعلان، و`AdUsage` متوصّلة بـ`NoAdsYet` لحد ما جدول
  الإعلانات يتبنى.
- رفع الملفات نفسه (تخزين، conversions، الكوفر) — Epic 3.
