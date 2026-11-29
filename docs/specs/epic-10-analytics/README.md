# Epic 10 — التحليلات والتنبيهات (Analytics & notifications)

المعلن لازم يشوف إعلانه بيشتغل ولا لأ: كام واحد شافه، وكام واحد طلب وسيلة
تواصل واستخدمها. والمستخدم لازم يعرف اللي اتغير من غير ما يفضل يفتح التطبيق.

| التذكرة | اللي اتعمل | الاختبارات |
| --- | --- | --- |
| E10-01 | عدد الزوار لكل إعلان، زائر واحد لكل إعلان مدى الحياة | `tests/Feature/Analytics/VisitsTest.php` |
| E10-02 | عدّاد طلبات التواصل: كشف الرقم بالناس، واتساب واتصال بالكليكات | `VisitsTest.php` |
| E10-03 | لوحة المعلن: إعلاناته وحالتها والأرقام | `tests/Feature/Analytics/DashboardTest.php` |
| E10-04 | تنبيهات في التطبيق وبالإيميل بلغة المستخدم | `tests/Feature/Notifications/NotificationsTest.php` |
| E10-05 | جدول تذكيرات الباقة: أسبوع، يوم، انتهت | `tests/Feature/Notifications/RemindersTest.php` |

## القواعد الثابتة

- **الزائر بيتحسب مرة واحدة لكل إعلان**: المسجّل بهويته (`u:<id>`)، والزائر
  المجهول بـ browser token (`t:<token>`)، والمفتاح الفريد في `ad_visits` هو
  اللي بيخلي عشرة تحديثات زيارة واحدة. صاحب الإعلان والبوتات المعروفة ما
  بيتسجلوش خالص.
- **أرقام التواصل مش محادثات**: كشف الرقم بيتحسب بعدد الناس، وضغط واتساب
  وضغط اتصال بيتحسبوا كليكات منفصلة. المنصة بتسميهم "طلبات تواصل" وخلاص.
- **اللوحة أرقام بس**: مفيش أي بيانات عن مين كلّم المعلن.
- **التنبيه بلغة الحساب** (`users.locale`)، وفي التطبيق مع unread count،
  وبالإيميل كمان لنفس الأحداث.
- **تذكير واحد لكل باقة ولكل مرحلة**: صف في `subscription_reminders` بمفتاح
  فريد، فتشغيل الـ job مرتين ما بيبعتش حاجة مرتين، والمراحل بتتحسب بتاريخ
  القاهرة مش UTC.

## الـ endpoints

- `GET /api/v1/ads/{address}` — تسجيل الزيارة (هيدر `X-Visitor-Token` للمجهول)
- `GET /api/v1/my/dashboard` — الإعلانات والحالة والباقة والطلبات والفواتير والأرقام
- `GET /api/v1/notifications` · `POST /notifications/{id}/read` · `POST /notifications/read-all`
- `php artisan subscriptions:remind` — مجدول يوميًا 9:00 بتوقيت القاهرة

## الجداول الجديدة

- `ad_visits`: `ad_id`, `user_id`, `visitor_key`, `views`, `first_seen_at`,
  `last_seen_at`، وفريد على (`ad_id`, `visitor_key`).
- `subscription_reminders`: `subscription_id`, `milestone`, `sent_at`، وفريد
  على (`subscription_id`, `milestone`).

## ملاحظة على الـ frontend

لوحة المعلن وشاشات التنبيه (E10-03-FE/UI و E10-04-FE/UI) شغل واجهة؛ الـ API
بيرجّع البيانات كاملة والـ unread count جاهز للـ badge.
