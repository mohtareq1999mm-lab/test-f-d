# REPO-ADS — repositories لوحدة الإعلانات (issue #187)

## المطلوب

الإعلانات بتتقرأ من أماكن كتير: صفحة الزائر، لوحة المعلن، طابور المراجعة، الأمرين
المجدولين. قبل كده كل مكان كان بيبني الشروط بنفسه (`Ad::query()->visible()...`)،
فأي تغيير في معنى "إعلان ظاهر" كان لازم يتعمل في كل مكان. المطلوب إن الاستعلامات
دي تبقى ورا contract واحد.

## اللي اتعمل بالظبط

```
app/Modules/Ads/Repositories/
  Contracts/AdRepository.php          (interface)
  Eloquent/EloquentAdRepository.php   (التنفيذ)
```

الـinterface:

| Method | الوظيفة |
| --- | --- |
| `visible()` | live + مش منتهي، الأساس اللي أي قايمة تانية بتتبني عليه |
| `findVisibleByAddress($address)` | الإعلان من عنوانه العام، أو 404 |
| `paginateOwned($userId)` | إعلانات المعلن |
| `paginateForAdmin($filters)` | طابور المراجعة (status, pending_edits, category_ids, q) |
| `create($attributes)` | إنشاء إعلان |
| `dueToExpire()` | إعلانات انتهى وقتها ولسه حالتها live |
| `deletedBefore($moment)` | المحذوفة القديمة الكفاية للتنظيف النهائي |

الـbinding في `AdsServiceProvider::register()`:
```php
$this->app->bind(AdRepository::class, EloquentAdRepository::class);
```

اللي اتغيّر: `AdController@show`، `MyAdController@index`، `Admin\AdController@index`،
و`AdService` (`create`, `expireDue`, `purgeDeleted`).

## القرارات وليه، والبدائل

### 1. الأربع aggregates بس

**القرار:** repositories لـAds, Packages, Payments, Coupons بس، والباقي بيكمل على
Eloquent مباشرة.

**ليه:** ده قرار صاحب المنتج (10:29). الأربعة دول فيهم استعلامات متكررة بمنطق حقيقي
(ظاهر/منتهي، مكان متاح، غير مدفوع، كوبون صالح). أي model تاني queries بتاعته
بسيطة (`find`, `where id`)، والـrepository عليه هيبقى pass-through بيزوّد ملف من
غير ما يغيّر حاجة.

**البدائل:** repositories لكل الـ36 model — 36 interface و36 تنفيذ لأربع حالات
حقيقية. أو مفيش repositories خالص — ده اللي كان موجود، والاستعلامات متكررة.

### 2. الـinterface بيرجّع `Builder` من `visible()`

**القرار:** `visible()` بترجّع `Builder` مش collection.

**ليه:** وحدات تانية (Search, Placement, Sitemap) بتبني على نفس الشرط وبتضيف
ترتيب وفلاتر مختلفة. لو رجّعنا collection كنا هنحتاج method لكل تركيبة.

**البدائل:** methods جاهزة لكل حالة (`visibleByCategory`, `visibleForHome`, ...) —
بيكبر بسرعة وبيمنع الاستخدام المرن. أو نرجع Eloquent scope بس ونستغنى عن
الـrepository — بس ساعتها مفيش مكان واحد للاستعلامات المركّبة (زي طابور المراجعة).

### 3. فلترة الأقسام بتتحسب في الـcontroller

**القرار:** `Admin\AdController` بيحوّل القسم لأبنائه وبيبعت `category_ids` للـrepository.

**ليه:** شجرة الأقسام ملك وحدة Catalog. لو الـrepository بتاع Ads استخدم
`descendantIds()` كان هيبقى فيه اعتماد على تفاصيل Catalog جوه طبقة التخزين.

**البدائل:** الـrepository ينادي Catalog — أسهل في القراءة، بس بيكسر الحدود.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس الاستجابات (مفيش تغيير في أي resource أو status code).
