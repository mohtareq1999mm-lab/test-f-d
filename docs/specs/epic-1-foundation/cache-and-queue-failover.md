# تحويل الكاش والطابور عند وقوع Redis (متطلب في spec #1)

## المطلوب

في issue #1 مكتوب صراحة إن الكاش والطابور لازم يعملوا failover بنمط circuit breaker
(متطلب من صاحب المنتج، Nov 28). يعني لو Redis وقع، المنصة تفضل شغالة على أبطأ مش تقع.

## اللي اتعمل بالظبط

**الكاش** (`config/cache.php` ← store اسمه `failover`):

```php
'failover' => [
    'driver' => 'failover',
    'primary' => 'redis',
    'fallback' => 'database',
],
```

- `app/Providers/AppServiceProvider.php` بيسجّل الـdriver بـ`Cache::extend('failover', ...)`.
- `app/Support/Resilience/FailoverRepository.php`: كل عملية بتتنفذ على الـprimary؛ لو رمى
  استثناء بيتحول للـfallback، والـbreaker بيتسجل فشل.
- `app/Support/Resilience/CircuitBreaker.php`: بعد 5 فشل متتالي بيفتح، وبعد 30 ثانية
  بيسمح بمحاولة واحدة (half-open) تقرر إذا Redis رجع.
- الـstores بتتحل lazily، فحتى لو الـprimary نفسه مش قابل للإنشاء (امتداد ناقص أو عنوان
  غلط) بيتعامل معاملة الفشل بدل ما يوقع الطلب.

**الطابور** (`config/queue.php` ← connection اسمه `failover`): بيستخدم driver `failover`
اللي في Laravel مع `connections => ['redis', 'database']`.

**الافتراضيات في `.env.example`:** `CACHE_STORE=failover` و`QUEUE_CONNECTION=failover`.

## القرارات وليه، والبدائل

### 1. failover بتاع Laravel + breaker فوقه
**القرار:** غلّفنا الـstore بتاع Laravel في repository فيه breaker.
**ليه:** failover بتاع Laravel بيجرّب الـprimary في كل نداء، فكل طلب بيدفع مهلة الاتصال
بـRedis وهو واقع (ممكن ثواني لكل طلب = الموقع واقع عمليًا). الـbreaker بيقفل الباب 30
ثانية وبيخلّي الطلبات تروح للداتابيز على طول.
**البدائل:**
- failover الجاهز بس — أبسط، لكن من غير breaker المشكلة اللي فوق.
- Sentinel/Cluster لـRedis — بيعالج تعطل سيرفر واحد، بس مفيش fallback لستور تاني وبيحتاج
  بنية تحتية.
- `try/catch` في كل مكان بيستخدم الكاش — بيتكرر في كل ملف وبيتنسى.

### 2. الداتابيز كـfallback
**ليه:** موجودة أصلًا (جدول `cache` و`jobs` في migration الأساسية)، فمفيش خدمة جديدة،
وسرعتها كافية لحالة الطوارئ.
**البدائل:** الملفات (`file` store) — أسرع من الداتابيز بس مش مشتركة بين السيرفرات.
`array` — بيضيع مع العملية.

### 3. الطابور بـfailover الجاهز
**ليه:** `FailoverQueue` بتاع Laravel بيغطي الاحتياج (push على أول اتصال شغال)، ومكتوب
ومختبَر في الفريمورك.
**البدائل:** كتابة failover queue بنفسنا — نفس فكرة الكاش، بس الطابور أخطر (job بيضيع لو
المنطق غلط) والفريمورك بيعملها كفاية.

### 4. 5 فشل / 30 ثانية
**ليه:** رقمين بيتظبطوا في الكلاس. 5 فشل بيقلل الإنذارات الكاذبة (نتشة شبكة واحدة مش
بتفتح الـbreaker)، و30 ثانية بتدي Redis فرصة يرجع من غير ما نستنى طويل.
**البدائل:** breaker بيعدّ بنسبة أخطاء (أدق، ومحتاج نافذة زمنية وحساب)، أو بدون cooldown
(بيفضل يجرّب كل مرة = نفس مشكلة Laravel).

## الاختبارات

- `tests/Unit/CircuitBreakerTest.php`: بيفتح بعد فشل متكرر، بيقفل بعد الـcooldown، والنجاح
  بيصفّر العدّاد.
- `tests/Feature/Resilience/CacheFailoverTest.php`: repository بـprimary بيفشل دايمًا —
  القراءة والكتابة بينجحوا من الـfallback والـbreaker بيفتح.
- `tests/Feature/Resilience/FailoverStoreTest.php`: Redis مش شغال فعلًا في بيئة الاختبار
  (الاتصال بيترفض)، والكاش بيكتب ويقرأ من الداتابيز، والـjob بيتحفظ في جدول `jobs`.

## حاجات لازمة في التشغيل

- جدول `cache` وجدول `jobs` لازم يكونوا موجودين في الداتابيز (موجودين في migrations).
- لو الداتابيز نفسها وقعت، مفيش fallback تالت؛ ده قرار تشغيلي (replica/backup) مش كود.
