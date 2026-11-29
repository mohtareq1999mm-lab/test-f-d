# Epic 5 — المدفوعات والفواتير (issue #5)

الدفع يدوي: المستخدم بيدفع برّه المنصة (فودافون كاش / إنستاباي / تحويل)، بيرفع
إثبات الدفع، والأدمن بيراجع. موافقة الأدمن بتعمل كل حاجة مرة واحدة: الاشتراك،
الكوبون، الفاتورة، الإشعار، والـaudit — أو مفيش حاجة خالص.

**الحالة: قيد التنفيذ.** اللي خلص: E5-01 (وسائل الدفع)، E5-02 (طلب الشراء)،
E5-03 (مراجعة الأدمن)، E5-04 (الموافقة في transaction واحدة)، E5-05 (الرفض
بالسبب)، E5-06 (الفاتورة والـPDF العربي). اللي فاضل: مراجعة الكود والـPR.

**قاعدة مؤقتة (provisional):** الكوبونات لسه مش موجودة (Epic 6). الدفع بيكلّم
`CouponGateway` — النهاردة `NoCoupons` بيرفض أي كود بدل ما يقبله من غير خصم.
لما Epic 6 يجي بيتغيّر الـbinding وبس، والطلب والفاتورة والموافقة مش بيتلمسوا.

## التذاكر

| التذكرة | issue | الحالة |
| --- | --- | --- |
| E5-01 وسائل الدفع | #45 | `payment_methods` + `GET /payment-methods` + `GET/POST/PATCH /admin/payment-methods` — [التفاصيل](E5-01-payment-methods.md) |
| E5-02 طلب الشراء | #46 | `payment_requests` + رفع الإثبات + طلب واحد معلّق لكل باقة — [التفاصيل](E5-02-purchase-request.md) |
| E5-03 مراجعة الأدمن | #47 | قائمة معلّقة بفلاتر + approve/reject + الإثبات خلف `payments.manage` — [التفاصيل](E5-03-admin-review.md) |
| E5-04 اللي الموافقة بتعمله | #48 | transaction واحدة: اشتراك + كوبون + فاتورة + إشعار + audit — [التفاصيل](E5-04-approval-transaction.md) |
| E5-05 الدفع المرفوض | #49 | رفض بسبب + تحرير الكوبون + طلب جديد — [التفاصيل](E5-05-rejection.md) |
| E5-06 الفاتورة | #50 | نسخة مجمّدة + رقم متسلسل + PDF عربي بتوقيع — [التفاصيل](E5-06-invoice.md) |

## الاتفاق (schema)

- **`payment_methods`**: `name` (JSON، عربي إجباري)، `instructions` (JSON)،
  `account_number`، `type` (`manual`، والـenum مستعد لـ`online` بعدين)،
  `is_enabled`، `position`.
- **`payment_requests`**: `user_id`، `package_id`، `payment_method_id`،
  `package_name` (نسخة وقت الطلب)، `price` / `discount_amount` / `total_amount`،
  `coupon_code` + `coupon_reference`، `status` (pending/approved/rejected)،
  `note`، `rejection_reason`، `reviewed_by` / `reviewed_at`، `subscription_id`،
  `invoice_id`. الإثبات على medialibrary collection `proof` على الـ`local` disk.
- **`invoices`**: `number` (unique)، `user_id`، `payment_request_id`،
  `subscription_id`، `package_name` (نسخة)، `user_name` / `user_email` (نسخة)،
  `price` / `discount_amount` / `total_amount`، `currency`، `coupon_code`،
  `issued_at`. الـPDF على collection `pdf` على الـ`local` disk.
- **`invoice_counters`**: صف لكل سنة (`year` + `last_number`) بيتقفل وقت أخذ
  الرقم، فالموافقتين في نفس الثانية ما ياخدوش نفس الرقم.

## الـendpoints

| المسار | مين | إيه |
| --- | --- | --- |
| `GET /payment-methods` | عام | الوسائل المفعّلة بس، بترتيب الأدمن |
| `GET/POST/PATCH /admin/payment-methods` | `payments.manage` | إدارة الوسائل |
| `GET/POST /my/payment-requests` | المستخدم | طلباته وإرسال طلب |
| `GET /my/payment-requests/{id}` + `/proof` | صاحب الطلب | تفاصيله وإثباته |
| `GET /admin/payment-requests` | `payments.manage` | المعلّقة بفلاتر |
| `GET /admin/payment-requests/{id}/proof` | `payments.manage` | الإثبات |
| `POST /admin/payment-requests/{id}/approve` | `payments.manage` | الموافقة |
| `POST /admin/payment-requests/{id}/reject` | `payments.manage` | الرفض بسبب |
| `GET /my/invoices` + `/{id}` + `/{id}/pdf` | صاحب الفاتورة | الفواتير والـPDF |

## قرارات محتاجة تأكيد صاحب المنتج

1. **الكوبونات (E5-02/04/05/06):** اتنفذت كـseam (`CouponGateway`) والكوبون
   الحقيقي في Epic 6؛ أي كود دلوقتي بيترفض برسالة واضحة.
2. **رقم الفاتورة:** `INV-2026-000123` (سنة العمل + 6 أرقام). الرقم اللي في
   التذكرة "مقترح" (INV-2026-000001)، والقرار في تعليق GitHub جاي من غير
   تأكيد على قناة المستخدم.
3. **مكتبة الـPDF:** `mpdf/mpdf` (Arabic shaping + RTL + خط XB Riyaz المرفق)،
   بدل dompdf اللي بيفصل الحروف العربية.
