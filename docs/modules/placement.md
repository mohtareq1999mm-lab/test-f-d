# Placement — الطابور والصفحة الرئيسية

`app/Modules/Placement/`

## المسؤولية

طابور كل قسم، أماكن الصفحة الرئيسية وأقسامها، والإعلانات المرتبطة.

## الطبقات

**الـProvider** (1)

- `PlacementServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (3)

- `AdQueueEntry`
- `HomePlacement`
- `HomeSection`

**الـActions** (9)

- `JoinCategoryQueue`
- `MoveQueueEntry`
- `PinAd`
- `PlaceHomePlacement`
- `RemoveHomePlacement`
- `RenumberQueue`
- `RotateCategoryQueues`
- `SetQueueHoldHours`
- `UpdateHomePlacement`

**الخدمات** (4)

- `CategoryQueue`
- `HomePage`
- `HomePlacements`
- `RelatedAds`

**عقود الـRepositories** (4)

- `CategoryQueueRepository`
- `HomePlacementRepository`
- `HomeSectionRepository`
- `PlacementAdRepository`

**تنفيذ الـRepositories** (4)

- `EloquentCategoryQueueRepository`
- `EloquentHomePlacementRepository`
- `EloquentHomeSectionRepository`
- `EloquentPlacementAdRepository`

**Controllers** (4)

- `Admin/HomePlacementController`
- `Admin/HomeSectionController`
- `Admin/QueueController`
- `HomeController`

**FormRequests** (4)

- `Admin/HomePlacementStoreRequest`
- `Admin/HomePlacementUpdateRequest`
- `Admin/QueuePinRequest`
- `Admin/QueueUpdateRequest`

**Resources** (3)

- `HomePlacementResource`
- `HomeSectionResource`
- `QueueEntryResource`

**أوامر الكونسول** (2)

- `RotateCategoryQueue`
- `SyncCategoryQueue`

**الـmigrations** (1)

- `2026_11_29_080000_create_placement_and_page_tables`

**اختبارات Feature** (6)

- `HomeSectionsTest`
- `HomeSliderTest`
- `OverrideTest`
- `QueueAdminTest`
- `QueueTest`
- `RelatedAdsTest`

## ملاحظات

- لسه مفيش Actions ولا Repositories هنا: منطق الطابور متشابك (`CategoryQueue` بيمسك 13 دالة) وتحويله محتاج قرار هيكلي، فمأجّل.
- `CategoryQueue` بيملك الأهلية والانضمام والدوران والتثبيت وساعات الإيقاف.
- `HomePlacements` بيقرر مين يتعرض في مكان إيه، و`HomePage` بيرتّب الأقسام.
- `RelatedAds` بيجاوب على «إعلانات مشابهة» من نفس القسم.
- أوامر `placement:sync-queue` و`placement:rotate-queue` بتشغّل الطابور.

المجموع: 46 ملف PHP.
