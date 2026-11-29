# MOD-CAT-03 — وحدة Catalog (issue #163)

## المطلوب

كل اللي بيوصف الإعلان قبل ما يتكتب: الأقسام، الحقول الإضافية لكل قسم، أنواع الحقول،
والمواقع.

## اللي اتعمل بالظبط

18 ملف اتنقلوا لـ`app/Modules/Catalog/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `Category`, `CategoryField`, `CategoryFieldOption`, `FieldType`, `Location` |
| Services | `CategoryService`, `CategoryFieldService`, `CategoryMediaRules`, `LocationService` |
| Controllers | `CategoryController`, `LocationController`، و`Admin/{Category,CategoryField,FieldType,Location}Controller` |
| Resources | `CategoryResource`, `CategoryFieldResource`, `LocationResource` |

`CatalogServiceProvider` اتسجّل في `bootstrap/providers.php`.

## القرارات وليه، والبدائل

### 1. الحقول وأنواعها جوه Catalog مش وحدة Forms

**القرار:** `CategoryField`, `CategoryFieldOption`, `FieldType` مع الأقسام في نفس الوحدة.

**ليه:** الحقل مش موجود لوحده، هو تابع لقسم. لما الأدمن يضيف قسم بيسأل: إيه الحقول
المطلوبة فيه؟ الفصل بينهم كان هيخلي `Category` في وحدة و`CategoryField` في وحدة
تانية، وكل واحد فيهم بيعتمد على التاني.

**البدائل:** وحدة `Forms` للحقول — منطقي لو الحقول هتتستخدم في حاجة غير الإعلانات
(مثلًا نماذج تسجيل الموردين)، وده مش موجود.

### 2. المواقع في Catalog

**القرار:** `Location` و`LocationService` في Catalog.

**ليه:** الموقع بُعد من أبعاد التصنيف: الزائر بيفلتر بالقسم والموقع. الإعلان بيشاور
على `location_id` زي ما بيشاور على `category_id`.

**البدائل:** في Ads (لأن الإعلان هو اللي ليه موقع) — بس ساعتها البحث والتصفية، اللي
بيشتغل على الأقسام والمواقع، كان هيعتمد على Ads. أو وحدة `Geo` لو المواقع هتكبر
(مدن، أحياء، إحداثيات، خرائط) — وده احتمال حقيقي لاحقًا، والملف سهل ينفصل بعدين
لأن مفيش حاجة تانية بتعتمد عليه غير الإعلانات.

### 3. `CategoryMediaRules` مع الخدمات

**القرار:** `CategoryMediaRules` (حدود الصور والفيديو لكل قسم) فضلت في `Catalog/Services`.

**ليه:** هي قاعدة بتخص القسم، بتتقرأ وقت رفع الوسائط على الإعلان. مكانها الطبيعي
مع القسم، والـAds بتنادي عليها.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس السلوك.
