# REPO-PAY — repositories لوحدة المدفوعات (issue #191)

## المطلوب

طلبات الدفع والفواتير كانت بتتقرأ وتتكتب من الخدمات والـcontrollers مباشرة، وكل
واحد بيبني الاستعلام بنفسه. المطلوب إن الاستعلامات دي تبقى ورا contractين.

## اللي اتعمل بالظبط

```
app/Modules/Payments/Repositories/
  Contracts/PaymentRequestRepository.php
  Contracts/InvoiceRepository.php
  Eloquent/EloquentPaymentRequestRepository.php
  Eloquent/EloquentInvoiceRepository.php
```

**PaymentRequestRepository:** `forUser()`، `paginateForAdmin($filters)`،
`hasPending($userId, $packageId)`، `lock($request)`، `create()`.

**InvoiceRepository:** `forUser()`، `create()`.

الـbinding في `PaymentsServiceProvider::register()`.

اللي اتغيّر: `PaymentRequestService`, `InvoiceService`، و`PaymentRequestController`
(My وAdmin) و`My\InvoiceController`.

## القرارات وليه، والبدائل

### 1. contractين مش واحد

**القرار:** طلب الدفع والفاتورة كل واحد له contract.

**ليه:** الطلب له دورة حياة (معلّق، مقبول، مرفوض)، والفاتورة بتتكتب مرة وتتقرأ بس.

**البدائل:** contract واحد للمدفوعات — أقل ملفات، بس بيخلط حاجتين مختلفتين.

### 2. `lock` في الـrepository

**القرار:** القفل (`lockForUpdate`) جوه الـrepository.

**ليه:** القفل تفصيلة تخزين. الخدمة بتقول "اقفل الطلب ده" وبتكمل القرار (قبول/رفض)
جوه الـtransaction بتاعتها.

**البدائل:** الخدمة تنادي `lockForUpdate` على الـModel — بيسرّب Eloquent للخدمة.

### 3. قواعد القبول والرفض فاضلة في الخدمة

**القرار:** الـrepository بيقرأ ويكتب بس.

**ليه:** إيه اللي يحصل لما الطلب يتقبل (تفعيل الاشتراك، الفاتورة) قاعدة عمل، وأي
تغيير فيها ما يلمسش طبقة التخزين.

**البدائل:** نقل القبول للـrepository — بيخلط المنطق بالتخزين.

## التحقق

الـsuite كلها خضرا (426 passed) من غير تغيير في أي test، والـAPI نفسه ما اتغيرش.
