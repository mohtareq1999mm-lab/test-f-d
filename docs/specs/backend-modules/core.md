# MOD-CORE-01 — وحدة Core (issue #161)

## المطلوب

نقل الحاجات الأساسية اللي كل دومين بيعتمد عليها لمجلد واحد: الحساب نفسه، أكواد
التحقق وrefresh tokens اللي ورا الجلسة، جدول الإعدادات، سجل التدقيق، والدعم
المشترك (الوقت، الترجمة، إخفاء الأسرار، الـresilience).

## اللي اتعمل بالظبط

الملفات اللي اتنقلت لـ`app/Modules/Core/`:

| من | إلى |
| --- | --- |
| `app/Models/{User,RefreshToken,VerificationCode,Setting,AuditLog}.php` | `app/Modules/Core/Models/` |
| `app/Services/Settings/SettingService.php`, `app/Services/Audit/AuditLogger.php` | `app/Modules/Core/Services/` |
| `app/Support/{AdminPermissions,CriticalSettings,RedactSecrets,BusinessClock,HasTranslations,CachePlan,CircuitBreaker,FailoverRepository}.php` | `app/Modules/Core/Support/` |
| `app/Enums/{UserStatus,VerificationPurpose}.php` | `app/Modules/Core/Enums/` |
| `app/Http/Controllers/Api/V1/Admin/{SettingController,AuditLogController}.php` | `app/Modules/Core/Http/Controllers/` |

كمان:

- `App\Modules\Core\Providers\CoreServiceProvider` اتسجّل في `bootstrap/providers.php`.
- الـnamespaces اتغيرت في كل المشروع: app, tests, database, routes, config,
  bootstrap, lang (حوالي 160 ملف).
- الـmodels التانية (`Ad`, `Review`, `Invoice`, ...) بتستخدم
  `App\Modules\Core\Models\User` صريح، عشان `User::class` جوه namespace
  `App\Models` مكانش هيلاقيها.

## القرارات وليه، والبدائل

### 1. الـfactories تفضل في `database/factories`

**القرار:** `UserFactory` فضل مكانه، و`CoreServiceProvider` بيقول لـEloquent إن
اسم الـfactory هو اسم الكلاس بس (`Database\Factories\UserFactory`).

**ليه:** Laravel بيخمّن مسار الـfactory من الـnamespace بتاع الـmodel، فبعد النقل
بقى بيدوّر على `Database\Factories\Modules\Core\Models\UserFactory` ومش بيلاقيه.
بدل ما ننقل الـfactories ونعمل شجرة مجلدات موازية، سطر واحد في الـprovider بيحل
المشكلة لكل الوحدات الجاية.

**البدائل:**
- `newFactory()` في كل model: بيتكرر في كل model جديد، وسهل يتنسى.
- factories جوه الوحدات (`app/Modules/Core/Database/Factories`): بيتطلب تعديل
  `composer.json` (autoload جديد لـ`Database\Factories`) أو `loadFactoriesFrom`.
- `$model` property في كل factory: حل تاني شغال، بس لسه بيتكرر في كل factory.

### 2. `User` في Core مش في وحدة Accounts

**القرار:** جدول الحساب (`users`) وكل اللي بيدور حوليه (كود التحقق، refresh token)
في Core.

**ليه:** كل الدومينات التانية بتشاور على `users`، فلو `User` كان في Accounts يبقى
كل وحدة هتعتمد على Accounts، والـCore هيبقى فاضي من أهم حاجة فيه.

**البدائل:** `User` في Accounts مع ربط مباشر من الـCore — بيعكس الاعتماد غلط
وهيعمل cycle بين الوحدتين.

### 3. `Support` المشترك في Core

**القرار:** `BusinessClock`, `HasTranslations`, `RedactSecrets`, `CachePlan`,
`CircuitBreaker`, `FailoverRepository`, `CriticalSettings`, `AdminPermissions` في
`Core/Support`.

**ليه:** دي حاجات مالهاش دومين، كل الدومينات بتستخدمها. Core هو المكان الوحيد
اللي كل الوحدات مسموح لها تعتمد عليه.

**البدائل:** `app/Support` يفضل زي ما هو بره الوحدات — بس ساعتها يبقى فيه مكان
تالت للحاجات المشتركة، والهدف إن كل ملف يبقى له مالك واضح.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- `php artisan route:list` بيرجع نفس الـroutes، والـcontrollers بتتحل من
  `App\Modules\Core\Http\Controllers`.
- Pint نظيف.
