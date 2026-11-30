# 00 — الـbackend مقسّم لوحدات جوه `app/Modules`

**التاريخ:** 30 نوفمبر 2026
**الحالة:** مطبّق
**المرجع:** issue #160، والـPRs من #228 لـ#256

## المشكلة

الـbackend كان مسطّح: `app/Models`, `app/Services`, `app/Support`, `app/Enums`,
`app/Http` كلها مجلدات مشتركة بين كل الحاجات. النتيجة:

- مفيش حاجة بتقول مين بيملك `AdContent` ومين بيقراه.
- `app/Services` فيه 20 خدمة من دومينات مختلفة جنب بعض.
- أي حد بيلمس حاجة بيلمس كل حاجة: `git log` على `app/Services` بيوري تعديلات
  من كل الدومينات متداخلة.

## القرار

كل دومين في مجلد واحد تحت `app/Modules/<Domain>/`، وجواه الطبقات:

```
app/Modules/Ads/
  Models/  Domain/Enums/  Domain/Exceptions/
  Actions/  Services/  Support/
  Repositories/Contracts/  Repositories/Eloquent/
  Http/Controllers/  Http/Requests/  Http/Resources/
  Console/  Notifications/
  Database/Migrations/  Database/Seeders/
  Routes/api.php
  Providers/AdsServiceProvider.php
  Tests/Feature/
```

و12 وحدة بالترتيب ده: Core، Accounts، Catalog، Ads، Reviews، Packages، Payments،
Coupons، Search، Placement، Content، Analytics.

## ليه

- **الملكية واضحة:** ملف الإعلان جوه `Ads`، وحدوده معروفه من مكانه.
- **الاعتماديات مقروءة:** الـ`use` في أول الملف بيقول الوحدة دي بتعتمد على مين.
  الجدول الكامل في [`docs/modules/README.md`](../modules/README.md).
- **مفيش packages:** الوحدات مجلدات عادية تحت نفس الـPSR-4 (`App\` على `app/`)،
  فمفيش `composer.json` جديد ولا autoload جديد ولا نسخة PHP تتغيّر.
- **الاختبارات جنب الكود:** `app/Modules/Ads/Tests/Feature/CreateAdTest.php`
  بيمشي مع `Ads`، ومحدش بيدوّر على اختبار الإعلان في `tests/Feature/Ads`.

## البدائل اللي اترفضت

### 1. `nwidart/laravel-modules`

**لما اتفرض:** كل وحدة بتبقى package كامل بـ`module.json` وأوامر `php artisan module:*`.

**اترفض:** صاحب المنتج طلب مفيش packages جديدة. وكمان الـpackage بيضيف طبقة
تسمية (`Modules\Ads\...`) على كل `use` من غير أي مكسب، وأوامره بتعمل scaffolding
مش محتاجينه.

### 2. packages composer منفصلة لكل دومين

**لما اتفرض:** عزل حقيقي: `4deal/ads` بـ`composer.json` خاص.

**اترفض:** 12 package معناه 12 نسخة و12 `composer update` و12 CI job، والمنصة
كلها بتتشحن مع بعض. العزل الحقيقي محتاج حدود API بين الوحدات، وإحنا لسه في
monolith بيتشحن مرة واحدة. التكلفة أعلى من المكسب بكتير.

### 3. نسيبها مسطّحة

**لما اتفرض:** أقل شغل، صفر مخاطرة.

**اترفض:** المشكلة مش تنظيم بس: كانت كل خدمة بتقدر تقرا أي موديل، والـcontrollers
بتلمس `DB::` مباشرة في بعض الأماكن. الفصل هو اللي خلّى الـRepositories والـActions
ممكنين أصلاً.

### 4. DDD كامل (Aggregates وDomain Events وCQRS)

**لما اتفرض:** حدود دومين صريحة من أول يوم.

**اترفض:** المشروع مش محتاجها، والالتزام بيها بيبطّئ كل ticket. اللي اتاخد منها
هو اللي بيفرق فعلاً: Enums وExceptions للدومين، وActions للعمليات.

## العواقب

- **الـroutes متغيّرتش:** نفس الـ149 route، نفس الـURIs، نفس الأسماء. التحويل
  إعادة تنظيم بس، والدليل `tests/Snapshots/routes.json` اللي بيتقارن في كل تشغيل.
- **الـschema متغيّرش:** `tests/Snapshots/schema.sql`، والـmigrations اتنقلت
  بأسماء ملفاتها وتواريخها زي ما هي.
- **الـmigrations جوه الوحدات:** `database/migrations` مابقاش موجود؛ كل provider
  بيعمل `loadMigrationsFrom` لمجلده. الأمر `php artisan migrate` زي ما هو.
- **الـprovider لكل وحدة:** التسجيل في `bootstrap/providers.php` بالترتيب.
- **الاعتماديات لسه موجودة:** الفصل مجلدات مش حدود API. `Ads` لسه بيستخدم
  `Catalog\Models\Category` و`Search\Services\AdSearchService`. القاعدة اللي
  اتّتبعت: مفيش query على جداول وحدة تانية من غير موديلها أو عقدها، والمدفوعات
  بتكلّم الكوبونات من خلال `CouponGateway` بس.
- **اللي لسه ناقص:** Placement (مفيش Actions ولا Repositories)، وبعض الـActions
  اللي سايبينها في خدماتها عن قصد. القائمة في [`docs/modules/README.md`](../modules/README.md).
