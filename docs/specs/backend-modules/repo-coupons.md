# REPO-CPN — repositories لوحدة الكوبونات (issue #193)

## المطلوب

استعلامات الكوبونات كانت موزعة بين `CouponService` و`CouponBatchService` و`CouponReport`
وcontrollers الأدمن. المطلوب إنها تبقى ورا contracts.

## اللي اتعمل بالظبط

```
app/Modules/Coupons/Repositories/
  Contracts/{CouponRepository,CouponBatchRepository,CouponUsageRepository}.php
  Eloquent/Eloquent{Coupon,CouponBatch,CouponUsage}Repository.php
```

**CouponRepository:** `findByCode`, `lock`, `existingCodes`, `insertCodes`,
`paginateForAdmin`, `counts`.
**CouponBatchRepository:** `create`, `lock`, `forAdmin`.
**CouponUsageRepository:** `create`, `find`, `heldInBatch`.

الـbinding في `CouponsServiceProvider::register()`.
اللي اتغيّر: `CouponService`, `CouponBatchService`, `CouponReport`, و`Admin\CouponController`
و`Admin\CouponBatchController`.

## القرارات وليه، والبدائل

### 1. تلات contracts

**القرار:** كوبون، دفعة، استخدام، كل واحد له contract.

**ليه:** التلاتة جداول مختلفة بمسؤوليات مختلفة (الكود، الدفعة اللي بتحدد الخصم، السجل اللي
بيثبت إن الكود اتصرف).

**البدائل:** contract واحد `CouponsRepository` — أقل ملفات بس بيكبر ويخلط.

### 2. ترتيب القفل فاضل في الخدمة

**القرار:** `lock` في الـrepository، بس الخدمة هي اللي بتنادي الدفعة الأول وبعدين الكود.

**ليه:** ترتيب القفل بيمنع deadlock بين حجزين، وده قرار تزامن بتاع الخدمة مش تفصيلة تخزين.

**البدائل:** الـrepository يقفل الاتنين مع بعض — بيخفي الترتيب ويصعّب تغييره.

### 3. `CouponReport` بقى غلاف رفيع

**القرار:** الحسابات اتنقلت لـ`CouponRepository::counts` و`CouponReport` بينادي عليه.

**ليه:** الأرقام بتتقرأ من الكوبونات نفسها (قاعدة موجودة)، ومكان الاستعلام الطبيعي هو الـrepository.

**البدائل:** مسح `CouponReport` — بيكسر أي كود بينادي عليه.

## التحقق

426 passed من غير تغيير في أي test.
