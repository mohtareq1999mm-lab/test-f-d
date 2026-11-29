# MOD-PLC-10 — وحدة Placement (issue #170)

## المطلوب

مكان ظهور الإعلان من غير ما الزائر يبحث: سكاشن الصفحة الرئيسية، الأماكن المدفوعة
عليها، الترتيب (rotation) جوه القسم، والطابور اللي بيحدد الترتيب.

## اللي اتعمل بالظبط

16 ملف اتنقلوا لـ`app/Modules/Placement/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `HomePlacement`, `HomeSection`, `AdQueueEntry` |
| Services | `CategoryQueue`, `HomePlacements`, `RelatedAds`, `HomePage` |
| Controllers | `HomeController`، و`Admin/{HomePlacement,HomeSection,Queue}Controller` |
| Resources | `HomePlacementResource`, `HomeSectionResource`, `QueueEntryResource` |
| Console | `RotateCategoryQueue`, `SyncCategoryQueue` |

`PlacementServiceProvider` بيسجّل الأمرين بـ`$this->commands([...])`.

## القرارات وليه، والبدائل

### 1. `RelatedAds` و`HomePage` هنا

**القرار:** خدمة "إعلانات مشابهة" وخدمة بناء الصفحة الرئيسية في Placement.

**ليه:** الاتنين بيجيبوا إعلانات بترتيب معيّن مش ببحث الزائر. `RelatedAds` بتستخدم
نفس منطق "إيه اللي يستاهل يظهر" اللي الطابور بيستخدمه.

**البدائل:** `RelatedAds` في Ads — أقرب للإعلان، بس ساعتها منطق الترتيب هيتقسم بين
وحدتين.

### 2. الطابور (`AdQueueEntry`) مش في Ads

**القرار:** طابور القسم في Placement.

**ليه:** الطابور مش خاصية من خصائص الإعلان، هو حساب "مين دوره النهاردة" في قسم
معيّن. الأمر `queue:rotate` بيحرّكه كل يوم، والإعلان بيقرأ منه موقعه.

**البدائل:** في Ads — بس ساعتها أمر الترتيب هيبقى في وحدة الإعلانات، والـPlacement
هيقرأ من Ads عشان يعرض. الحدود أوضح كده.

### 3. السكاشن (`HomeSection`) في نفس الوحدة

**القرار:** سكاشن الصفحة الرئيسية وأماكنها المدفوعة مع بعض.

**ليه:** السكشن هو الحاوية، والمكان المدفوع هو المحتوى. الأدمن بيدير الاتنين من نفس
الشاشات.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس أسماء الأوامر (`queue:rotate`, `queue:sync`).
