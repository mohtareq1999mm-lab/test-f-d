# Epic 9 — التقييمات والبلاغات (Reviews & reports)

بعد ما الإعلان ينشر، الزوار اللي كلّموا صاحبه لازم يقدروا يقولوا تجربتهم،
والتقييم ده هو اللي بيبني سمعة المعلن. وفي نفس الوقت أي زائر لازم يقدر يبلّغ
عن إعلان مخالف، والأدمن هو اللي يقرر: يتقفل البلاغ ولا يتوقف الإعلان.

| التذكرة | اللي اتعمل | الاختبارات |
| --- | --- | --- |
| E9-01 | تقييم إعلان ومعلن، والتحقق إن الزائر كلّم الإعلان فعلًا | `tests/Feature/Reviews/ReviewsTest.php` |
| E9-02 | مراجعة التقييمات: موافقة/رفض، وتعديل التقييم يرجّعه للمراجعة، وموافقة/رفض جماعي بقائمة IDs | `ReviewsTest.php` |
| E9-03 | عدّادات التقييمات ومتوسط النجوم للمعلن | `ReviewsTest.php` |
| E9-04 | الإبلاغ عن إعلان بأسباب يديرها الأدمن | `tests/Feature/Reviews/ReportsTest.php` |
| E9-05 | طابور البلاغات: معالجة أو إيقاف الإعلان، وكل قرار متسجل | `ReportsTest.php` |

## قواعد ثابتة

- **التقييم مش حق مكتسب لكل زائر**: لازم يكون فيه `ad_contact_event` على نفس
  الإعلان (كشف الرقم، واتساب، أو اتصال). صاحب الإعلان ما يقدرش يقيّم إعلانه.
- **تقييم واحد لكل مستخدم لكل إعلان** (unique على `ad_id, user_id`).
- **نجوم الإعلان إلزامية (1–5)، نجوم المعلن اختيارية (1–5)**.
- **مفيش نجوم قبل الموافقة**: التقييم بيتسجل `pending`، وأي تعديل من صاحبه
  بيرجّعه `pending` تاني، لأن الكلام اللي قرأه المشرف اتغيّر.
- **الرفض بسبب اختياري**، وفي القرار الجماعي كل تقييم بياخد Audit log لوحده
  حتى لو القرار اتاخد على قائمة IDs مرة واحدة.
- **بلاغ واحد مفتوح لكل مستخدم لكل إعلان**. البلاغ ما بيوقفش الإعلان لوحده
  أبدًا؛ الأدمن بيقفل البلاغ أو يوقف الإعلان، والقرارين متسجلين.
- **أسباب البلاغ يديرها الأدمن** (`report_reasons`)، والزائر بيشوف النشِط فقط
  بترتيب الأدمن.

## الـ endpoints

- `GET /api/v1/ads/{ad}/reviews` — التقييمات المعتمدة فقط (عام)
- `POST /api/v1/ads/{ad}/reviews` — تقديم تقييم (مسجّل الدخول)
- `PATCH /api/v1/reviews/{review}` — تعديل تقييمك (يرجّعه للمراجعة)
- `POST /api/v1/ads/{ad}/reports` — الإبلاغ عن إعلان
- `GET /api/v1/report-reasons` — الأسباب النشطة
- `GET /api/v1/admin/reviews?status=` · `POST /admin/reviews/{review}/approve` ·
  `POST /admin/reviews/{review}/reject` · `POST /admin/reviews/bulk-approve` ·
  `POST /admin/reviews/bulk-reject` (بصلاحية `ads.manage`)
- `GET /api/v1/admin/reports?status=` · `POST /admin/reports/{report}/handle` ·
  `POST /admin/reports/{report}/suspend`
- `GET/POST/PATCH/DELETE /api/v1/admin/report-reasons` (بصلاحية `content.manage`)

## الجداول الجديدة

- `reviews`: `ad_id`, `user_id`, `ad_rating`, `advertiser_rating`, `comment`,
  `status`, `rejection_reason`, `reviewed_by`, `reviewed_at`.
- `report_reasons`: `name` (JSON), `is_active`, `position`.
- `reports`: `ad_id`, `user_id`, `report_reason_id`, `note`, `status`,
  `handled_by`, `handled_at`, `handler_note`.
- `ads.advertiser_rating_avg` — متوسط نجوم المعلن محفوظ على الإعلان عشان
  صندوق التقييم في صفحة الإعلان ما يحتاجش join.
