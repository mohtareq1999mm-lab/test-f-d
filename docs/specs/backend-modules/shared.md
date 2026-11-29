# MOD-SHARED-13 — نقل الملفات المشتركة الباقية (issue #185)

## المطلوب

بعد ما الوحدات الاثنتاشر اتنقلت، فضل في `app/Support` و`app/Enums` ملفات، وكام ملف
Core سايب في `app/Http` و`app/Console`. التذكرة دي بتنقلهم عشان كل ملف يبقى له وحدة.

## اللي اتعمل بالظبط

| الوحدة | الملفات اللي دخلتها |
| --- | --- |
| Ads | `Support/AdSlug`, `Support/MediaLimits`, `Support/MediaResponse`, `Enums/AdStatus`, `Enums/AdContentStatus`, `Enums/AdFunding` |
| Accounts | `Support/SessionTokens`, `Support/GoogleIdentity`, `Enums/GrantStatus` |
| Catalog | `Support/AdUsage`, `Support/CategoryFieldResolver`, `Support/NoAdsYet`, `Support/HasTree` |
| Search | `Support/ArabicText` |
| Coupons | `Enums/CouponUsageStatus`, `Enums/DiscountType` |
| Payments | `Enums/PaymentMethodType`, `Enums/PaymentRequestStatus` |
| Reviews | `Enums/ReportStatus`, `Enums/ReviewStatus` |
| Packages | `Enums/SubscriptionSource`, `Enums/SubscriptionStatus` |
| Core | `Http/Resources/AuditLogResource`, `Http/Resources/SettingResource`, `Http/Requests/Admin/UpdateSettingRequest`, `Console/CheckConfiguration` |

`CheckConfiguration` (`app:check-config`) بقى بيتسجّل في `CoreServiceProvider`،
لأن Laravel بيكتشف الأوامر في `app/Console/Commands` بس.

## القرارات وليه، والبدائل

### 1. الـEnum بيروح للوحدة اللي بتستخدمه

**القرار:** `AdStatus` في Ads، `PaymentRequestStatus` في Payments، وهكذا.

**ليه:** الـenum بيعرّف حالات كيان، والكيان له وحدة. لما يبقى `AdStatus` في
`app/Enums` المشترك، مفيش حاجة بتقول مين بيغيّره ولا مين بيقراه.

**البدائل:** سايبين `app/Enums` كمجمع مشترك — أسهل في الـimport، بس بيرجّع نفس
مشكلة البداية: مجلد مشترك بيكبر من غير مالك.

### 2. `HasTree` في Catalog مش Core

**القرار:** `Support/Tree/HasTree` في Catalog.

**ليه:** هو trait بيستخدمه `Category` (شجرة الأقسام) بس. لو ظهر كيان تاني شجري
(مواقع متداخلة مثلًا) وقتها يتنقل لـCore، لكن دلوقتي مستخدم واحد.

**البدائل:** Core من الأول — منطقي كـ"أداة عامة"، بس بيدخل في الـCore حاجات
مستعملة في مكان واحد.

### 3. `AdUsage` و`NoAdsYet` في Catalog

**القرار:** الواجهة `AdUsage` وتنفيذها الافتراضي `NoAdsYet` في Catalog، والـbinding
فضل في `AppServiceProvider`.

**ليه:** دي واجهة بتستخدمها الأقسام عشان تعرف "هل فيه إعلانات على القسم ده؟" وقت
الحذف. القسم ملك Catalog، فالمفهوم ملكها.

**البدائل:** في Core مع باقي الدعم — بس ساعتها Core هيبقى عنده واجهة بتتكلم عن
الإعلانات والأقسام، وده شغل الدومينات.

## النتيجة

`app/Models`, `app/Services`, `app/Support`, `app/Enums`, `app/Notifications`,
`app/Exceptions`, `app/Jobs`, `app/Http/Resources`, `app/Http/Requests`,
`app/Http/Middleware`, `app/Console/Commands` كلهم فاضيين. الباقي في `app/`:
`app/Modules`، `app/Providers/AppServiceProvider.php`، و`app/Http/Controllers/Controller.php`
(الـbase controller بتاع Laravel).

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes، ونفس اسم الأمر `app:check-config`.
