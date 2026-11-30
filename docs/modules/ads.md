# Ads — الإعلانات والمودريشن

`app/Modules/Ads/`

## المسؤولية

الإعلان وإصدارات نصه، إجاباته على حقول القسم، أحداث التواصل عليه، المودريشن،
وحدود الوسائط والعداد المجاني اللي بيخص الإعلان.

## الطبقات

**الـProvider** (1)

- `AdsServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (4)

- `Ad`
- `AdContactEvent`
- `AdContent`
- `AdFieldValue`

**Enums** (3)

- `AdContentStatus`
- `AdFunding`
- `AdStatus`

**الـActions** (13)

- `ApproveAd`
- `CreateAd`
- `DeleteAd`
- `MoveAdCategory`
- `MoveAdToFreeAllowance`
- `MoveAdToPackage`
- `PauseAd`
- `ReinstateAd`
- `RejectAd`
- `ResumeAd`
- `SubmitAdEdit`
- `SuspendAd`
- `WriteContent`

**الخدمات** (3)

- `AdFieldValidator`
- `AdService`
- `FreeAllowance`

**Support** (3)

- `AdSlug`
- `MediaLimits`
- `MediaResponse`

**عقود الـRepositories** (1)

- `AdRepository`

**تنفيذ الـRepositories** (1)

- `EloquentAdRepository`

**Controllers** (4)

- `AdContactController`
- `AdController`
- `Admin/AdController`
- `MyAdController`

**FormRequests** (6)

- `AdContactStoreRequest`
- `AdIndexRequest`
- `Admin/AdIndexRequest`
- `Admin/AdRejectRequest`
- `Admin/AdSuspendRequest`
- `MyAdMediaLimitsRequest`

**Resources** (5)

- `AdCardResource`
- `AdResource`
- `AdminAdResource`
- `MyAdDetailResource`
- `MyAdResource`

**أوامر الكونسول** (2)

- `ExpireAds`
- `PurgeDeletedAds`

**الإشعارات** (5)

- `AdApproved`
- `AdCategoryMoved`
- `AdReinstated`
- `AdRejected`
- `AdSuspended`

**الـmigrations** (7)

- `2026_11_29_010000_create_ads_table`
- `2026_11_29_011000_create_ad_contents_table`
- `2026_11_29_012000_create_ad_field_values_table`
- `2026_11_29_013000_create_ad_contact_events_table`
- `2026_11_29_025000_add_subscription_to_ads_table`
- `2026_11_29_030000_create_free_places`
- `2026_11_29_031000_create_free_grants`

**اختبارات Feature** (10)

- `ContactTest`
- `CreateAdTest`
- `EditFlowTest`
- `FreeAllowanceAdminTest`
- `FreeAllowanceTest`
- `MediaLimitsEndpointTest`
- `ModerationTest`
- `OwnerActionsTest`
- `PublicAdsTest`
- `ReviewQueueTest`

## ملاحظات

- سبعة Actions للتحولات: إيقاف، رجوع، حذف، نقل قسم، تعليق، رفع تعليق، رفض. لكن `create` و`submitEdit` و`approve` و`moveToPackage` و`moveToFreeAllowance` لسه في `AdService` لأنهم بيتشاركوا helpers خاصة (`priceFrom`, `writeContent`)، وتقسيمهم كان هيكرر المنطق.
- الإعلان الحي لازم يتوقف قبل الحذف، والحذف بيحط `deleted_at` والتنضيف في أمر `ads:purge`.
- `FreeAllowance` (العداد) هنا، لكن مصدر المنح في Accounts. الفصل ده مقصود: مين يمنح ≠ مين يستهلك.
- `MediaLimits` و`MediaResponse` بيفصلوا حدود الصور عن الـcontroller.
- الإصدارات: كل تعديل بيعمل `AdContent` جديد بحالته، والمعروض دايمًا أحدث إصدار `approved`.

المجموع: 69 ملف PHP.
