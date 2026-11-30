# الوحدات

الـbackend كله في `app/Modules/`: 12 وحدة، كل واحدة مالكها واضح، وكل ملف في مكانه
اللي بيدل على دوره. مفيش `app/Models` ولا `app/Services` ولا `app/Http/Controllers`
للدومين؛ اللي فاضل في `app/` هو `Providers/AppServiceProvider.php` و`Http/Controllers`
بتاع `Controller.php` الأساسي بس.

## الشكل

```
app/Modules/<Domain>/
  Models/                     الموديلز بتاعة الدومين
  Domain/Enums/               الحالات والقيم الثابتة
  Domain/Exceptions/          استثناءات الدومين
  Actions/                    عملية واحدة في كل class
  Services/                   التنسيق اللي مش عملية واحدة
  Support/                    أدوات صغيرة خاصة بالوحدة
  Repositories/Contracts/     العقود
  Repositories/Eloquent/      التنفيذ
  Http/Controllers/           الـcontrollers (و`Admin/` جواه)
  Http/Requests/              الـFormRequests
  Http/Resources/             شكل الـJSON
  Http/Middleware/            middleware خاص بالوحدة
  Console/                    أوامر artisan
  Jobs/  Notifications/       الشغل المؤجل والإشعارات
  Database/Migrations/        migrations الوحدة
  Database/Seeders/  Database/Factories/
  Routes/api.php              routes الوحدة
  Providers/<X>ServiceProvider.php
  Config/<x>.php              كونفيج الوحدة (لو محتاج)
  Tests/Feature/  Tests/Unit/ اختبارات الوحدة
```

`App\` مسجّل PSR-4 على `app/`، فـ`App\Modules\Ads\Models\Ad` بيشتغل من غير أي تعديل
في `composer.json`.

## الطبقات وكل واحدة بتعمل إيه

| الطبقة | بتعمل إيه | مش بتعمل إيه |
| --- | --- | --- |
| Controller | بيقرأ الـrequest، بينادي Action أو Service، بيرجّع Resource | مفيش فيه قواعد بيزنس ولا query |
| FormRequest | التحقق من الشكل اللي جاي | مش بيتحقق من حالة الداتابيز |
| Action | عملية واحدة، اسمها فعل، `handle()` واحدة | مش بينادي Action تاني من غير داعي |
| Service | تنسيق أكتر من خطوة أو قراءة محسوبة | مش بيعرف حاجة عن الـHTTP |
| Repository (contract) | الأسئلة المتكررة على الداتابيز كعقد واضح | مفيش `DB::` في الـcontroller |
| Resource | شكل الـJSON | مش بيقرأ داتا من نفسه |
| Enum / Exception | القيم والحالات، وأخطاء الدومين | — |

الـbinding كله في `register()` بتاع الـprovider:

```php
$this->app->bind(AdRepository::class, EloquentAdRepository::class);
```

## الـprovider

كل وحدة ليها provider في `bootstrap/providers.php`، وبيعمل تلات حاجات:

```php
public function register(): void
{
    $this->app->bind(AdRepository::class, EloquentAdRepository::class);
}

public function boot(): void
{
    $this->loadModuleRoutes(__DIR__.'/../Routes/api.php');       // api/v1 + مجموعة api
    $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
    $this->commands([ExpireAds::class, PurgeDeletedAds::class]); // لو فيه أوامر
}
```

`LoadsModuleRoutes` (في Core) هو اللي بيحط الـprefix `api/v1` ومجموعة `api`، فالـURIs
وأسماء الـroutes زي ما كانت بالحرف. أوامر الكونسول بتتسجّل بـ`$this->commands()`
لأن Laravel بيكتشف `app/Console/Commands` بس.

## الوحدات

| الوحدة | المسؤولية | ملفات PHP |
| --- | --- | --- |
| [Core](core.md) | الأساس المشترك: المستخدم، الإعدادات، سجل التغييرات، الوسائط | 48 |
| [Accounts](accounts.md) | التسجيل والدخول والجلسات والأدوار والإشعارات ومنح الإعلانات المجانية | 89 |
| [Catalog](catalog.md) | الأقسام والحقول والخيارات وأنواع الحقول والمناطق | 54 |
| [Ads](ads.md) | الإعلان وإصداراته وإجاباته والتواصل والمودريشن | 63 |
| [Reviews](reviews.md) | التقييمات والبلاغات | 44 |
| [Packages](packages.md) | الباقات والاشتراكات والتذكيرات | 45 |
| [Payments](payments.md) | طرق الدفع وطلبات الشراء والفواتير | 38 |
| [Coupons](coupons.md) | الشركاء والدفعات والكوبونات | 46 |
| [Search](search.md) | البحث والفلاتر والترتيب وخريطة الموقع | 20 |
| [Placement](placement.md) | الطابور والصفحة الرئيسية والإعلانات المرتبطة | 29 |
| [Content](content.md) | الصفحات الثابتة وإصداراتها | 19 |
| [Analytics](analytics.md) | الزيارات ولوحة الأدمن | 13 |

المجموع 508 ملف PHP.

## مين بيعتمد على مين

الاعتماديات الفعلية (عدد الـimports بين الوحدات)، والاتجاه دايمًا ناحية Core:

| الوحدة | بتستخدم |
| --- | --- |
| Core | Accounts (في الاختبارات بس، للـseeder) |
| Accounts | Core، Ads، Packages، Catalog، Payments، Analytics، Content |
| Catalog | Core، Accounts، Ads |
| Ads | Core، Catalog، Accounts، Packages، Search، Reviews، Analytics، Placement |
| Reviews | Core، Ads، Accounts، Catalog |
| Packages | Core، Ads، Catalog، Accounts |
| Payments | Core، Packages، Accounts، Catalog، Ads |
| Coupons | Core، Payments، Packages، Accounts، Catalog |
| Search | Core، Catalog، Ads، Accounts |
| Placement | Core، Packages، Ads، Catalog، Accounts |
| Content | Core، Accounts، Catalog |
| Analytics | Core، Ads، Reviews، Packages، Payments، Accounts، Catalog |

قاعدتين متّبعين في الكود:

- مفيش وحدة بتعمل query على جداول وحدة تانية من غير موديلها أو عقدها.
- المدفوعات بتتعامل مع الكوبونات من خلال `Payments\Services\Coupons\CouponGateway`،
  فلو حساب الخصم اتغيّر مكانه Payments مش هتعرف.

## إزاي تضيف وحدة جديدة

1. `app/Modules/<Domain>/` بالمجلدات اللي تحتاجها بس.
2. `<Domain>ServiceProvider` فيه `LoadsModuleRoutes`، وسجّله في `bootstrap/providers.php`
   بعد الوحدة اللي هو بيعتمد عليها.
3. `Routes/api.php` بيعرّف الـroutes بأسمائها زي ما هي.
4. الـmigrations جوه `Database/Migrations`، وأول تعليق في الملف بيقول الوحدة المالكة.
5. الاختبارات في `Tests/Feature` جوه الوحدة.

## اللي لسه ناقص

- **Placement**: مفيش Actions ولا Repositories. منطق الطابور متشابك (`CategoryQueue`
  فيه 13 دالة عامة) وتحويله محتاج قرار هيكلي، فمأجّل.
- **Actions لسه في خدماتها** عن قصد، لأن تقسيمها كان هيكرر منطق مشترك:
  `Ads\Services\AdService::create/submitEdit/approve/moveToPackage/moveToFreeAllowance`،
  `Packages\Services\PackageService::create`، `Packages\Services\SubscriptionService::create`،
  `Catalog\Services\CategoryService::update`، `Catalog\Services\CategoryFieldService::create/update/hide`،
  `Coupons\Services\CouponBatchService::create`، `Reviews\Services\ReviewService::bulkApprove/bulkReject`،
  و`Accounts\Services\TokenService` و`VerificationCodeService` بالكامل (أخطر جزء في المنصة).
- `MyDashboardController` و`RoleController` لسه بيقروا من الموديل مباشرة.
