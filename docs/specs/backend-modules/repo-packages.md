# REPO-PKG — repositories لوحدة الباقات (issue #189)

## المطلوب

الباقات والاشتراكات بتتقرأ من الخدمات والـcontrollers ومن أمر التذكيرات، وكل واحد
كان بيبني الاستعلام بنفسه. المطلوب إن الاستعلامات دي تبقى ورا contractين.

## اللي اتعمل بالظبط

```
app/Modules/Packages/Repositories/
  Contracts/PackageRepository.php
  Contracts/SubscriptionRepository.php
  Eloquent/EloquentPackageRepository.php
  Eloquent/EloquentSubscriptionRepository.php
```

**PackageRepository:** `onSale()` (اللي بيتعرض للزائر)، `allOrdered()` (شاشة
الأدمن)، `nextPosition()`، `slugExists()`، `create()`.

**SubscriptionRepository:** `dueToExpire()` (الأمر اليومي)، `usableFor($user)`
(اشتراكات ممكن إعلان مدفوع يستخدمها)، `forUser($user)`، `remindable()` (أمر
التذكيرات)، `paginateForAdmin()`، `create()`.

الـbinding في `PackagesServiceProvider::register()`.

اللي اتغيّر: `PackageService`, `SubscriptionService`, `ReminderService`،
`PackageController`, `Admin\PackageController`, `Admin\SubscriptionController`.

## القرارات وليه، والبدائل

### 1. contractين مش واحد

**القرار:** `PackageRepository` و`SubscriptionRepository` منفصلين.

**ليه:** الباقة والاشتراك حاجتين مختلفتين: الباقة تعريف بيتغير نادرًا، والاشتراك
بيتحرك كل يوم (يبدأ، ينتهي، يستهلك إعلانات). فصلهم بيخلي كل واحد يتحط في مكان
يستخدمه فعلًا.

**البدائل:** contract واحد `PackagesRepository` — أقل ملفات، بس بيجمع استعلامات
مالهاش علاقة ببعض.

### 2. `usableFor` بيرجّع المرشحين مش اشتراك واحد

**القرار:** الـrepository بيرجّع الاشتراكات المرشحة (شغالة، بدأت، ومعاها الباقة)،
والخدمة بتختار اللي لسه فيه إعلانات ويفتح القسم.

**ليه:** "هل الاشتراك ده لسه فيه إعلانات؟" و"هل الباقة بتفتح القسم؟" قواعد عمل
(domain)، مكانها الخدمة. الـrepository بيعرف يقرأ، مش بيقرر.

**البدائل:** الـrepository يرجّع اشتراك واحد جاهز — بيحط قواعد الباقات جوه طبقة
التخزين، وأي تغيير في السياسة هيلمس الـrepository.

### 3. `nextPosition` و`slugExists` في الـrepository

**القرار:** الاتنين موجودين مع إنهم استعلامين صغيرين.

**ليه:** الاتنين بيتنادوا وقت الإنشاء بس، وبيعتمدوا على شكل الجدول (max position،
عمود slug). وجودهم في الـrepository بيخلي `PackageService` ما يعرفش حاجة عن
الأعمدة.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس الاستجابات.
