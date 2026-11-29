# MOD-ADS-04 — وحدة Ads (issue #164)

## المطلوب

الإعلان نفسه: نصه وإصداراته، إجاباته على حقول القسم، أحداث التواصل عليه،
والمودريشن اللي بيقرر إذا كان ينشر.

## اللي اتعمل بالظبط

22 ملف اتنقلوا لـ`app/Modules/Ads/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `Ad`, `AdContent`, `AdFieldValue`, `AdContactEvent` |
| Services | `AdService`, `AdFieldValidator`, `FreeAllowance` |
| Controllers | `AdController`, `AdContactController`, `MyAdController`، و`Admin/AdController` |
| Resources | `AdCardResource`, `AdResource`, `AdminAdResource`, `MyAdResource` |
| Notifications | `AdApproved`, `AdRejected`, `AdSuspended`, `AdReinstated`, `AdCategoryMoved` |
| Console | `ExpireAds` (`ads:expire`), `PurgeDeletedAds` (`ads:purge`) |

`AdsServiceProvider` اتسجّل في `bootstrap/providers.php`، وبيعمل
`$this->commands([...])` للأمرين، لأن Laravel بيكتشف الأوامر في
`app/Console/Commands` بس.

## القرارات وليه، والبدائل

### 1. إصدارات المحتوى جوه Ads

**القرار:** `AdContent` و`AdFieldValue` في نفس وحدة الإعلان.

**ليه:** الإصدار مش كيان مستقل، هو "نسخة النص اللي بتستنى المراجعة" بينما النسخة
الموافق عليها شغالة. مفيش حاجة في النظام بتستخدم `AdContent` غير الإعلان نفسه
والمودريشن.

**البدائل:** وحدة `Moderation` منفصلة — بتفصل "مين بيراجع" عن "إيه اللي بيتراجع"،
لكن المودريشن هنا مجرد حالات على الإعلان (`pending`, `approved`, `rejected`) مش
نظام مراجعة كامل بحالات وتعليقات.

### 2. `FreeAllowance` مع الإعلانات

**القرار:** `Services/Ads/FreeAllowance` (اختيار مكان مجاني للإعلان) في Ads، بينما
`FreeAllowanceService` (رصيد الحساب) في Accounts.

**ليه:** الرصيد ملك الحساب (Accounts)، لكن استهلاكه بيحصل وقت إنشاء الإعلان.
`FreeAllowance` هنا هو الطرف اللي بيقول "الإعلان ده هياخد مكان مجاني ولا مدفوع".

**البدائل:** كله في Accounts — بس ساعتها Ads هتستدعي Accounts لتعرف نوع الإعلان،
وده اعتماد زيادة في وقت الإنشاء.

### 3. أحداث التواصل مع المعلن

**القرار:** `AdContactEvent` (كل مرة حد يفتح رقم المعلن) في Ads.

**ليه:** الحدث بيخص الإعلان: مين شاف رقمه وامتى. التحليلات بتقرأ منه، لكن مصدره
الإعلان.

### 4. الأوامر المجدولة في الـprovider

**القرار:** `ExpireAds` و`PurgeDeletedAds` بيتسجلوا في `AdsServiceProvider`.

**ليه:** Laravel 11+ بيكتشف الأوامر من `app/Console/Commands`، والوحدة بقت في
`app/Modules/Ads/Console`، فالتسجيل اليدوي هو الطريقة الرسمية.

**البدائل:** `withCommands()` في `bootstrap/app.php` — بيجمع كل أوامر الوحدات في
ملف واحد بره الوحدات، وده عكس الهدف.

## ملاحظة على الـtests

اختبارات المودريشن بتتأكد من نوع الـnotification المخزّن، والنوع هو الـFQCN بتاع
الكلاس. بعد النقل بقى `App\Modules\Ads\Notifications\AdSuspended` بدل
`App\Notifications\AdSuspended`، والاختبارات اتحدّثت معاه.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes، ونفس أسماء الأوامر (`ads:expire`, `ads:purge`).
