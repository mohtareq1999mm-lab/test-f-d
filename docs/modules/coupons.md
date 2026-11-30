# Coupons — الكوبونات والشركاء

`app/Modules/Coupons/`

## المسؤولية

الشركاء، دفعات الكوبونات وتوليدها، الكوبون نفسه وحساب الخصم واستهلاكه.

## الطبقات

**الـProvider** (1)

- `CouponsServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (4)

- `Coupon`
- `CouponBatch`
- `CouponUsage`
- `Partner`

**Enums** (2)

- `CouponUsageStatus`
- `DiscountType`

**الـActions** (7)

- `CreatePartner`
- `Draw`
- `EndOfDay`
- `GenerateCoupons`
- `Slug`
- `StartOfDay`
- `UpdatePartner`

**الخدمات** (4)

- `CouponBatchService`
- `CouponReport`
- `CouponService`
- `PartnerService`

**عقود الـRepositories** (4)

- `CouponBatchRepository`
- `CouponRepository`
- `CouponUsageRepository`
- `PartnerRepository`

**تنفيذ الـRepositories** (4)

- `EloquentCouponBatchRepository`
- `EloquentCouponRepository`
- `EloquentCouponUsageRepository`
- `EloquentPartnerRepository`

**Controllers** (4)

- `Admin/CouponBatchController`
- `Admin/CouponController`
- `Admin/PartnerController`
- `My/CouponPreviewController`

**FormRequests** (5)

- `Admin/CouponBatchIndexRequest`
- `Admin/CouponBatchStoreRequest`
- `Admin/CouponIndexRequest`
- `Admin/PartnerIndexRequest`
- `My/CouponPreviewStoreRequest`

**Resources** (3)

- `CouponBatchResource`
- `CouponResource`
- `PartnerResource`

**الـmigrations** (3)

- `2026_11_29_060000_create_partners_table`
- `2026_11_29_061000_create_coupon_batches_table`
- `2026_11_29_062000_create_coupon_usages_table`

**اختبارات Feature** (6)

- `CouponBatchTest`
- `CouponDashboardTest`
- `CouponReservationTest`
- `CouponUseTest`
- `FullDiscountTest`
- `PartnersTest`

## ملاحظات

- `CouponBatchService::create` لسه في الخدمة؛ التوليد والسحب والبداية والنهاية بقوا Actions.
- `StartOfDay` و`EndOfDay` بيفصلوا حساب «النهارده» عن الخدمة عشان الساعة تتست لوحدها.
- الخصم بيتحسب في `CouponService::preview` وبيتحجز في `reserve`، والاستهلاك النهائي `confirm` بعد الموافقة على الدفع.
- حدود الدفعة (إجمالي الاستخدام) بتتحسب على مستوى `CouponBatch` مش الكوبون.

المجموع: 48 ملف PHP.
