# MOD-PKG-06 — وحدة Packages (issue #166)

## المطلوب

الباقات اللي بيشتريها المعلن، الأماكن (slots) اللي جواها، الاشتراك اللي بيبدأ لما
الباقة تتشرى، والتذكيرات اللي بتسبق تاريخ انتهائه.

## اللي اتعمل بالظبط

18 ملف اتنقلوا لـ`app/Modules/Packages/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `Package`, `PackageSlot`, `Subscription`, `SubscriptionReminder` |
| Services | `PackageService`, `SubscriptionService`, `ReminderService` |
| Controllers | `PackageController`, `SubscriptionController`، و`Admin/{Package,Subscription}Controller` |
| Resources | `PackageResource`, `SubscriptionResource` |
| Notifications | `SubscriptionEnded`, `SubscriptionEndingSoon`, `SubscriptionGifted` |
| Console | `ExpireSubscriptions`, `SendSubscriptionReminders` |

`PackagesServiceProvider` بيسجّل الأمرين بـ`$this->commands([...])`.

## القرارات وليه، والبدائل

### 1. الاشتراك جوه Packages

**القرار:** `Subscription` مع `Package` في نفس الوحدة، مش في Payments.

**ليه:** الاشتراك هو "الباقة بقت فعّالة على الحساب": عدد إعلانات، مدة، تاريخ انتهاء.
الفلوس اللي اتدفعت بقت في Payments، والاشتراك هو أثرها. لما الدفع يتراجع (رفض أو
استرجاع) الخدمة بتلغي الاشتراك، لكن الملكية للباقة.

**البدائل:** في Payments — بس ساعتها الإعلانات (اللي بتقرأ الاشتراك عشان تعرف إذا
كانت مدفوعة) هتعتمد على Payments، وده اتجاه اعتماد مش مطلوب.

### 2. `ReminderService` مع الباقات

**القرار:** خدمة التذكيرات في `Packages/Services`.

**ليه:** التذكير بيخص تاريخ انتهاء اشتراك. مكانها الطبيعي مع الاشتراك، حتى لو
الـnotification نفسها بتتبعت للحساب.

**البدائل:** في Accounts مع الإشعارات — بس ساعتها منطق "امتى نذكّر" هيسكن بعيد عن
البيانات اللي بيقراها.

### 3. الأوامر في الـprovider

**القرار:** `subscriptions:expire` و`subscriptions:remind` بيتسجلوا في
`PackagesServiceProvider`، زي ما عملنا في Ads.

**ليه:** نفس السبب: Laravel بيكتشف الأوامر في `app/Console/Commands` بس.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس أسماء الأوامر.
