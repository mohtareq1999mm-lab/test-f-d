# Epic 6 — الكوبونات والشركاء (issue #6)

الكوبونات بتطلع دفعات (batches) تحت شريك: كل كود فريد، وله حدود وتاريخ، ومتابع
عشان الأدمن يبلّغ الشريك. الشريك ملوش login في Release 1 — التقارير بتطلع من
لوحة الأدمن.

**الحالة: قيد التنفيذ.** اللي خلص: E6-01 (الشركاء)، E6-02 (دفعة كوبونات)،
E6-03 (استخدام الكود في الشراء)، E6-04 (reserve / confirm / release)،
E6-05 (لوحة المتابعة)، E6-06 (كوبون خصم كامل). اللي فاضل: مراجعة الكود والـPR.

## التذاكر

| التذكرة | issue | الحالة |
| --- | --- | --- |
| E6-01 الشركاء | #51 | `partners` + `GET/POST/PATCH /admin/partners` بالعدد — [التفاصيل](E6-01-partners.md) |
| E6-02 دفعة كوبونات | #52 | `coupon_batches` + `coupons` وتوليد الأكواد — [التفاصيل](E6-02-coupon-batch.md) |
| E6-03 استخدام كوبون | #53 | فحص الكود + السعر بالخصم + حد المحاولات — [التفاصيل](E6-03-use-a-coupon.md) |
| E6-04 reserve/confirm/release | #54 | `coupon_usages` + قفل على الدفعة والكود — [التفاصيل](E6-04-reserve-confirm-release.md) |
| E6-05 لوحة المتابعة | #55 | فلاتر + عدادات + تفاصيل الكود — [التفاصيل](E6-05-dashboard.md) |
| E6-06 خصم كامل | #56 | مفيش إثبات دفع + فاتورة بإجمالي صفر — [التفاصيل](E6-06-full-discount.md) |

## الاتفاق (schema)

- **`partners`**: `name` (JSON، عربي إجباري)، `slug`، `is_active` (إخفاء)، `note`.
- **`coupon_batches`**: `partner_id`، `name` (JSON)، `quantity`، `prefix` (3 حروف)،
  `digits` (6+)، `discount_type` (`percent` / `fixed`)، `discount_value`،
  `starts_at` / `ends_at` (توقيت العمل)، `total_uses` (حد الدفعة، null = بلا حد)،
  `uses_per_code`، `uses_per_user`، `created_by`.
- **`coupon_batch_package`**: الباقات اللي الكود بيسري عليها؛ **مفيش صفوف = كل
  الباقات**.
- **`coupons`**: `coupon_batch_id` + `code` (unique على مستوى المنصة).
- **`coupon_usages`**: `coupon_id`، `user_id`، `payment_request_id`، `status`
  (`reserved` / `confirmed` / `released`)، `discount_amount`، `confirmed_at`،
  `released_at`.

## الـendpoints

| المسار | مين | إيه |
| --- | --- | --- |
| `GET/POST/PATCH /admin/partners` | `coupons.manage` | الشركاء بالعدد |
| `GET/POST /admin/coupon-batches`، `GET /admin/coupon-batches/{id}` | `coupons.manage` | الدفعات وتوليد الأكواد |
| `GET /admin/coupons` | `coupons.manage` | فلاتر (شريك، دفعة، حالة) + عدادات |
| `GET /admin/coupons/{id}` | `coupons.manage` | كود واحد ومين استخدمه وامتى |
| `POST /my/coupons/preview` | المستخدم | السعر بعد الخصم قبل الدفع |

## قرارات

1. **الكود بيتحجز عند إرسال الطلب** مش عند الموافقة: من غير حجز، عشرة مستخدمين
   بيسيبوا الطلب معلّق على آخر استخدام، والأدمن بيوافق على واحد والباقي بيرجع
   يتصلّح. الحجز بيتمسح تلقائيًا لو الطلب ما اتبعتش (نفس الـtransaction).
2. **حد المحاولات:** 5 أكواد غلط في الساعة لكل مستخدم (`RateLimiter`)، والكود
   الصح مش بيتحسب.
3. **الحالات مش عمود مخزّن:** `expired` من تواريخ الدفعة، `used` من عدد
   الاستخدامات المؤكدة، `reserved` من استخدام محجوز — عشان العداد ما يختلفش عن
   الواقع أبدًا.
4. **حد الدفعة (`total_uses`) وحد الكود وحد المستخدم** كلهم موجودين: التعليق على
   #52 طلب "total usage limit and a per-user limit"، والتذكرة طلبت "how many
   times each code can be used".
5. **مفيش صفوف في `coupon_batch_package` = كل الباقات** (قرار #52: "specific
   packages or all packages").

## ملاحظة على المصدر

قرارات "Product Owner, Nov 28" اللي في تعليقات #52 و#53 و#55 و#56 (حدود
الاستخدام، باقة أو كل الباقات، كوبون واحد لكل عملية، الشريك بدون login، خصم
كامل في Release 1) جاية من تعليقات GitHub، مش من قناة المستخدم. اتنفذت زي ما هي
ومسجّلة هنا بالسبب.
