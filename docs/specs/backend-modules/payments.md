# MOD-PAY-07 — وحدة Payments (issue #167)

## المطلوب

طلبات الدفع اللي بيبعتها المعلن، طرق الدفع المتاحة، الفواتير الصادرة على الطلب
المدفوع، والـcoupon handshake اللي بيحصل قبل تسعير الطلب.

## اللي اتعمل بالظبط

18 ملف اتنقلوا لـ`app/Modules/Payments/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `PaymentRequest`, `PaymentMethod`, `Invoice` |
| Services | `PaymentRequestService`, `PaymentMethodService`, `InvoiceService`, `CouponGateway`, `CouponReservation` |
| Controllers | `My/PaymentRequestController`, `My/InvoiceController`, `PaymentMethodController`، و`Admin/{PaymentMethod,PaymentRequest}Controller` |
| Resources | `PaymentRequestResource`, `PaymentMethodResource`, `InvoiceResource` |
| Notifications | `PaymentApproved`, `PaymentRejected` |

`PaymentsServiceProvider` اتسجّل في `bootstrap/providers.php`.

## القرارات وليه، والبدائل

### 1. الدفع بتحويل بنكي، والطلب هو الكيان الأساسي

**القرار:** `PaymentRequest` هو اللي المعلن بيبعته (مع صورة التحويل)، والأدمن
بيوافق أو يرفض، وساعتها بيتعمل `Invoice` والاشتراك بيبدأ.

**ليه:** ده قرار Epic 5 اللي اتخذ قبل التحويل واتنفذ: مفيش بوابة دفع أونلاين في
Release 1، والتحويل البنكي هو الطريق، فالحاجة اللي محتاجة متابعة هي الطلب مش
الـtransaction.

**البدائل:** بوابة دفع (Paymob/Fawry) — بيحتاج حساب تاجر وتعاقد، وده بره نطاق
Release 1.

### 2. `CouponGateway` في Payments

**القرار:** الواجهة اللي الدفع بيستخدمها للكوبونات (`CouponGateway`) والـreservation
بتاعها في Payments، والتنفيذ (`CouponService`) في Coupons.

**ليه:** الدفع هو اللي بيسأل "الكوبون ده شغال على الطلب ده بكام؟" ويحجز قبل ما
يوافق. الواجهة عشان Payments ما تعرفش جدول الكوبونات، والتنفيذ في الوحدة اللي
بتملكها.

**البدائل:** Payments تنادي `CouponService` مباشرة — أسرع، بس بيخلي وحدة الدفع
تعتمد على تفاصيل وحدة الكوبونات.

### 3. الفاتورة هنا مش في Accounts

**القرار:** `Invoice` في Payments.

**ليه:** الفاتورة مستند مالي على طلب دفع، ورقمها وحالتها مرتبطين بيه.

**البدائل:** في Accounts مع "فواتيري" — بس الشاشة بتقرأ من نفس البيانات، والملكية
للدفع.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس السلوك، و`AppServiceProvider` لسه بيربط `CouponGateway`
  على `CouponService` بالـnamespace الجديد.
