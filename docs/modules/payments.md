# Payments — المدفوعات والفواتير

`app/Modules/Payments/`

## المسؤولية

طرق الدفع، طلبات الشراء مع إثبات التحويل، الموافقة والرفض، والفواتير بملف PDF عربي.

## الطبقات

**الـProvider** (1)

- `PaymentsServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (3)

- `Invoice`
- `PaymentMethod`
- `PaymentRequest`

**Enums** (2)

- `PaymentMethodType`
- `PaymentRequestStatus`

**الـActions** (5)

- `ApprovePaymentRequest`
- `CreatePaymentMethod`
- `LockPendingRequest`
- `RejectPaymentRequest`
- `SubmitPaymentRequest`

**الخدمات** (5)

- `Coupons/CouponGateway`
- `Coupons/CouponReservation`
- `InvoiceService`
- `PaymentMethodService`
- `PaymentRequestService`

**عقود الـRepositories** (3)

- `InvoiceRepository`
- `PaymentMethodRepository`
- `PaymentRequestRepository`

**تنفيذ الـRepositories** (3)

- `EloquentInvoiceRepository`
- `EloquentPaymentMethodRepository`
- `EloquentPaymentRequestRepository`

**Controllers** (5)

- `Admin/PaymentMethodController`
- `Admin/PaymentRequestController`
- `My/InvoiceController`
- `My/PaymentRequestController`
- `PaymentMethodController`

**FormRequests** (3)

- `Admin/PaymentRequestIndexRequest`
- `Admin/PaymentRequestRejectRequest`
- `My/PaymentRequestStoreRequest`

**Resources** (3)

- `InvoiceResource`
- `PaymentMethodResource`
- `PaymentRequestResource`

**الإشعارات** (2)

- `PaymentApproved`
- `PaymentRejected`

**الـmigrations** (3)

- `2026_11_29_040000_create_payment_methods_table`
- `2026_11_29_050000_create_payment_requests_table`
- `2026_11_29_051000_create_invoices_table`

**اختبارات Feature** (5)

- `AdminReviewTest`
- `ApprovalTest`
- `InvoiceTest`
- `PaymentMethodsTest`
- `PurchaseRequestTest`

## ملاحظات

- `CouponGateway` و`CouponReservation` هنا هما الواجهة اللي المدفوعات بتستخدمها عشان تحجز كوبون من غير ما تعرف تفاصيل Coupons. التنفيذ الحقيقي في `Coupons\Services\CouponService`.
- الموافقة على الطلب هي اللي بتنشئ الفاتورة؛ مفيش فاتورة قبل كده.
- `InvoiceService` بيرسم الـPDF العربي والتوقيع من الإعدادات، وأرقام الفواتير متسلسلة ومجمّدة على الفاتورة.
- `CreatePaymentMethod` هو الـAction الوحيد هنا؛ `update` و`submit` و`approve` و`reject` لسه في خدماتهم.

المجموع: 44 ملف PHP.
