# MOD-CPN-08 — وحدة Coupons (issue #168)

## المطلوب

الكوبونات اللي بيوزعها الشركاء، الباتشات اللي بتتطبع فيها، الاستخدامات اللي بتثبت
إن كل كوبون اتصرف مرة واحدة، والشركاء نفسهم.

## اللي اتعمل بالظبط

15 ملف اتنقلوا لـ`app/Modules/Coupons/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `Coupon`, `CouponBatch`, `CouponUsage`, `Partner` |
| Services | `CouponService`, `CouponBatchService`, `CouponReport`, `PartnerService` |
| Controllers | `My/CouponPreviewController`، و`Admin/{Coupon,CouponBatch,Partner}Controller` |
| Resources | `CouponResource`, `CouponBatchResource`, `PartnerResource` |

`CouponsServiceProvider` اتسجّل في `bootstrap/providers.php`، والـ`CouponGateway`
binding في `AppServiceProvider` بقى بيشاور على `App\Modules\Coupons\Services\CouponService`.

## القرارات وليه، والبدائل

### 1. الشركاء جوه Coupons

**القرار:** `Partner` مع الكوبونات.

**ليه:** الشريك موجود في النظام عشان يوزّع كوبونات وياخد نسبة. مفيش شاشة للشركاء
غير شاشة الكوبونات وتقاريرها.

**البدائل:** في Accounts (كـ"حساب من نوع تاني") — بيبقى منطقي لو الشركاء هيدخلوا
النظام بحساب ويشوفوا تقاريرهم بنفسهم. دلوقتي الأدمن هو اللي بيدخل البيانات.

### 2. الاستخدام (`CouponUsage`) هنا

**القرار:** سجل الاستخدام في نفس الوحدة.

**ليه:** ده إثبات إن الكوبون اتصرف مرة واحدة، وهو اللي بيمنع الاستخدام المزدوج
وقت الدفع. الملكية للكوبون، والدفع بيحجزه من خلال الواجهة.

### 3. التقرير (`CouponReport`) خدمة هنا

**القرار:** تجميع أرقام الكوبونات والباتشات في `CouponReport`.

**ليه:** التقارير بتقرأ جداول الكوبونات مباشرة، ومفيش وحدة تحليلات محتاجة تشاركها.

**البدائل:** في Analytics — بس ساعتها Analytics هتقرأ جداول وحدة تانية، وده يكسر
حدود الوحدات.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس السلوك.
