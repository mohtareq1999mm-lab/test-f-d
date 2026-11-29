# تحويل الـbackend لوحدات `app/Modules` (issue #160)

## المطلوب

الـbackend كان مسطّح: `app/Models`, `app/Services`, `app/Support`, `app/Enums`,
`app/Http` كلها مجلدات مشتركة بين كل الحاجات، فمفيش حاجة بتقول مين بيملك إيه.
المطلوب إن كل دومين يبقى في مجلد واحد واضح، من غير أي packages.

## الشكل النهائي

```
app/Modules/Core/
  Models/  Services/  Support/  Enums/
  Http/Controllers/  Http/Requests/  Http/Resources/
  Jobs/  Notifications/
  Providers/CoreServiceProvider.php
```

- `App\` مسجّل PSR-4 على `app/`، فـ`App\Modules\Core\Models\User` بيشتغل من غير أي
  تعديل في `composer.json`.
- لكل وحدة `ServiceProvider` في `bootstrap/providers.php`.
- الـmigrations تفضل في `database/migrations`، وأول تعليق في الملف بيقول الوحدة المالكة.
- الاختبارات تفضل في `tests/Feature/<Area>` زي ما هي.
- الـroutes تفضل زي ما هي: نفس الـURIs ونفس الأسماء ونفس السلوك. التحويل إعادة تنظيم بس.

## الترتيب

Core (تم) → Accounts → Catalog → Ads → Reviews → Packages → Payments → Coupons →
Search → Placement → Content → Analytics.

كل وحدة في PR لوحدها، والاختبارات كلها تمر قبل الدمج.

## القرارات وليه، والبدائل

### 1. وحدات جوه `app/` مش packages

**القرار:** `app/Modules/<Domain>/` جوه نفس الـapp، من غير `nwidart/laravel-modules`
ومن غير أي package جديد.

**ليه:** صاحب المنتج طلب إنه مفيش packages. الوحدات كـpackages بتضيف طبقة composer
و`modules.json` و`composer merge plugin`، وأحدث نسخة من `nwidart/laravel-modules`
(v13.6.0) مش بتحدد إصدار `laravel/framework`، فالتوافق مع Laravel 13 مش مضمون.
ومع مجلدات عادية: كل حاجة بتفضل تحت عين Laravel، والـIDE والـstatic analysis بيلاقوها.

**البدائل:**
- `nwidart/laravel-modules`: معروف ومستخدم، بس بيحتاج package + توافق غير متأكد.
- مجلدات أفقية (`app/Domain/...`): بتفصل الطبقة عن الدومين، فمش بتحقق اللي إحنا عايزينه:
  الوحدة الواحدة في مكان واحد.
- سايبينها زي ما هي: أسهل دلوقتي، بس الملفات بتزيد والحدود بين الدومينات بتضيع.

### 2. الـmigrations تفضل مكانها

**القرار:** `database/migrations` زي ما هي، مع تعليق يذكر الوحدة.

**ليه:** Laravel بيقرأ المجلد ده بالترتيب الزمني للأسماء، ونقلها لمجلدات الوحدات
بيحتاج loader مخصص. الترتيب الزمني هو اللي بيضمن إن الجداول بتتعمل صح.

**البدائل:** migration path لكل وحدة عن طريق `loadMigrationsFrom` في الـprovider —
بيشتغل، بس بيدوّر ترتيب التنفيذ على اسم الملف في أكتر من مجلد، وده مصدر أخطاء
وقت الـdeploy.

### 3. الـtests تفضل `tests/Feature/<Area>`

**القرار:** الاختبارات مكانها زي ما هي.

**ليه:** الاختبارات بتتكلم عن سلوك الـAPI مش عن تنظيم الكود، والمجلدات الحالية
مفهومة (`Admin`, `Ads`, `Payments`, ...). نقلها مع الوحدات هيخلي أي إعادة تنظيم
جديدة تلمس الاختبارات، وده بيزوّد المخاطرة من غير فايدة.

### 4. الـRepository pattern

**القرار:** ما اتكتبش أي repository في التحويل. الموضوع محتاج قرار صاحب المنتج
(هيكلي)، واترفعله اقتراح منفصل. التحويل الحالي ناقل الكود زي ما هو.

## معايير القبول العامة

- [x] كل وحدة لها مجلدها وprovider مسجّل.
- [x] مفيش مراجع متبقية للـnamespaces القديمة في app/tests/database/routes/config/lang.
- [x] `php artisan test` يمر بالكامل بعد كل وحدة.
- [x] Pint نظيف.
- [x] ملف docs لكل وحدة.
- [x] مفيش أي تغيير في عقد الـAPI.

## ملاحظة على الـdocs القديمة

ملفات `docs/specs/epic-*` اتكتبت قبل التحويل، فالمسارات اللي فيها
(زي `app/Services/Auth/...`) بتشير للشكل القديم. دي سجلات قرارات وقتها، ومساراتها
بتتحوّل للشكل الجديد حسب الجدول في ملف الوحدة اللي نقلتها.
