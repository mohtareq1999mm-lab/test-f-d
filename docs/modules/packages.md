# Packages — الباقات والاشتراكات

`app/Modules/Packages/`

## المسؤولية

الباقات وسعاتها، الاشتراكات ودورتها، وتذكيرات الانتهاء.

## الطبقات

**الـProvider** (1)

- `PackagesServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (4)

- `Package`
- `PackageSlot`
- `Subscription`
- `SubscriptionReminder`

**Enums** (2)

- `SubscriptionSource`
- `SubscriptionStatus`

**الـActions** (5)

- `ActivateSubscription`
- `EndSubscription`
- `PeriodEnd`
- `SyncSlots`
- `UpdatePackage`

**الخدمات** (3)

- `PackageService`
- `ReminderService`
- `SubscriptionService`

**عقود الـRepositories** (2)

- `PackageRepository`
- `SubscriptionRepository`

**تنفيذ الـRepositories** (2)

- `EloquentPackageRepository`
- `EloquentSubscriptionRepository`

**Controllers** (4)

- `Admin/PackageController`
- `Admin/SubscriptionController`
- `PackageController`
- `SubscriptionController`

**FormRequests** (2)

- `Admin/SubscriptionIndexRequest`
- `Admin/SubscriptionStoreRequest`

**Resources** (2)

- `PackageResource`
- `SubscriptionResource`

**أوامر الكونسول** (2)

- `ExpireSubscriptions`
- `SendSubscriptionReminders`

**الإشعارات** (3)

- `SubscriptionEnded`
- `SubscriptionEndingSoon`
- `SubscriptionGifted`

**الـmigrations** (4)

- `2026_11_29_020000_create_packages_table`
- `2026_11_29_021000_create_package_slots_table`
- `2026_11_29_022000_create_package_category_table`
- `2026_11_29_024000_create_subscriptions_table`

**اختبارات Feature** (8)

- `AdminGiftTest`
- `ExpiredAdToFreeAllowanceTest`
- `MoveFreeAdTest`
- `PackageRightsTest`
- `PackagesTest`
- `ScheduledExpiryTest`
- `SubscriptionCountingTest`
- `SubscriptionLifecycleTest`

## ملاحظات

- `PackageService::create` و`SubscriptionService::create` لسه في الخدمة لأن توقيعهم مش زي باقي التحولات.
- `SyncSlots` بيولّد صفوف السعة (`PackageSlot`) اللي الطابور بيعتمد عليها في Placement.
- `PeriodEnd` و`EndSubscription` بيفصلوا «خلصت الفترة» عن «اتقفلت».
- التذكيرات في `ReminderService` وأمر `packages:remind`.

المجموع: 45 ملف PHP.
