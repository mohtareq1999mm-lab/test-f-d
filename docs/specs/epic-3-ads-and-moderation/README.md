# Epic 3 — الإعلانات والمراجعة (issue #3)

الإعلان هو قلب المنصة: صاحب الإعلان بيملأ نموذج التصنيف، الأدمن بيراجعه، والمشتري
بيتصفح من غير حساب. الإيبك ده بيبني دورة حياة الإعلان كاملة: الإنشاء، المراجعة،
السماح المجاني، التعديل، الإيقاف والحذف، إعادة الإرسال، نقل التصنيف، الحجب،
إظهار بيانات التواصل، والعنوان المقروء.

## التذاكر

| التذكرة | issue | الملف |
| --- | --- | --- |
| E3-01 إنشاء إعلان | #27 | [E3-01-create-an-ad.md](E3-01-create-an-ad.md) |
| E3-02 طابور المراجعة | #28 | [E3-02-review-queue.md](E3-02-review-queue.md) |
| E3-03 السماح المجاني | #29 | [E3-03-free-allowance.md](E3-03-free-allowance.md) |
| E3-04 تعديل إعلان شغّال | #30 | [E3-04-edit-a-live-ad.md](E3-04-edit-a-live-ad.md) |
| E3-05 إيقاف مؤقت، استئناف، وحذف | #31 | [E3-05-pause-resume-delete.md](E3-05-pause-resume-delete.md) |
| E3-06 إعادة إرسال إعلان مرفوض | #32 | [E3-06-resubmit-a-rejected-ad.md](E3-06-resubmit-a-rejected-ad.md) |
| E3-07 الأدمن ينقل الإعلان لتصنيف تاني | #33 | [E3-07-admin-moves-category.md](E3-07-admin-moves-category.md) |
| E3-08 الأدمن يحجب إعلان | #34 | [E3-08-admin-suspends-an-ad.md](E3-08-admin-suspends-an-ad.md) |
| E3-09 إظهار بيانات التواصل | #35 | [E3-09-reveal-contact-details.md](E3-09-reveal-contact-details.md) |
| E3-10 عنوان الإعلان | #36 | [E3-10-ad-address.md](E3-10-ad-address.md) |

## الحالة الواحدة للإعلان

`AdStatus`: `pending` → `live` → (`paused` | `expired` | `suspended` | `rejected`)،
وبعدها `deleted` (soft delete).

- `pending`: اتسلّم وبينتظر المراجعة، مش ظاهر للناس.
- `live`: موافق عليه ووقته لسه ما خلصش، وده الوحيد اللي بيظهر.
- `paused`: صاحبه وقفه مؤقتًا؛ الوقت بيكمل عادي.
- `rejected`: اترفض من غير نسخة موافق عليها قبل كده، وبياخد مكانه في السماح تاني.
- `expired`: الوقت خلص (`ads:expire` أو الفحص عند القراءة).
- `suspended`: الأدمن حجبه، وصاحبه مش قادر يعدّل ولا يستأنف.

النسخ (`ad_contents`) هي اللي بتشيل الكلام: كل إعلان عنده نسخة واحدة أو أكتر،
والمشاهد بيشوف أحدث نسخة `approved` بس. النسخة المنتظرة (`pending`) بتتحفظ لوحدها
عشان التعديل ما يلمسش اللي الناس شايفاه.

## الجداول

- `ads`: صاحب الإعلان، التصنيف والموقع، الحالة، مصدر التمويل، بداية دورة السماح،
  الـslug، أعلام التواصل وأرقامه، `published_at`، `expires_at`، سبب الرفض وسبب الحجب،
  `softDeletes`.
- `ad_contents`: `ad_id` + `version` (unique مع بعض)، الحالة، `title`/`description`
  (JSON عربي/إنجليزي)، `slug`، `video_link`، سبب الرفض، مين راجع وامتى.
- `ad_field_values`: إجابة كل حقل من حقول التصنيف على نسخة معينة.
- `ad_contact_events`: كل مرة حد يطلب الرقم أو يدوس واتساب أو اتصال.
- `notifications`: قناة `database` (Laravel notifications) — موافقة، رفض، حجب،
  رجوع، نقل تصنيف.

الصور والفيديو عن طريق `spatie/laravel-medialibrary`، كولكشنين على `AdContent`:
`images` (متعدد) و`video` (ملف واحد). حدود الميديا بتيجي من `MediaLimits`، ودي
بتتغذى من إعدادات السلوت جوه الباقة في Epic 4؛ لحد ساعتها الافتراضيات العامة.

## المسارات

| Method | Path | Auth |
| --- | --- | --- |
| GET | `/api/v1/ads` | عام |
| GET | `/api/v1/ads/{id}-{slug}` | عام |
| GET | `/api/v1/ads/{ad}/contact` | مستخدم مسجل |
| POST | `/api/v1/ads/{ad}/contact-events` | مستخدم مسجل |
| GET/POST | `/api/v1/my/ads` | مالك |
| PATCH/DELETE | `/api/v1/my/ads/{ad}` | مالك |
| POST | `/api/v1/my/ads/{ad}/pause` · `/resume` | مالك |
| GET | `/api/v1/my/ads/allowance` | مستخدم مسجل |
| GET | `/api/v1/admin/ads` | `ads.manage` |
| POST | `/api/v1/admin/ads/{ad}/approve` · `/reject` · `/suspend` · `/reinstate` | `ads.manage` |
| PATCH | `/api/v1/admin/ads/{ad}/category` | `ads.manage` |

## المهام المجدولة

- `ads:expire` كل عشر دقايق: بيحوّل الإعلانات اللي وقتها خلص من `live` لـ`expired`.
  نفس الفحص موجود في `visible()`، فلو المهمة اتأخرت الإعلان مش بيظهر برضه.
- `ads:purge` يوميًا 03:30: بيمسح نهائيًا الإعلانات المحذوفة اللي عدّى عليها شهر، مع
  نسخها وإجاباتها وميديها.

## الاختبارات

`tests/Feature/Ads/` — 64 اختبار: `CreateAdTest`, `ReviewQueueTest`,
`FreeAllowanceTest`, `EditFlowTest`, `OwnerActionsTest`, `ContactTest`,
`PublicAdsTest`, `ModerationTest`.

## حاجات محتاجة تأكيد صاحب المنتج

1. **مدة الإعلان المجاني وقيمة التجديد**: الإعدادات `packages.free_ad_days = 30`
   و`packages.free_ads_renew_monthly = true` و`packages.free_ad_quota = 5` هي
   افتراضيات مننا (التذكرة قالت "الأدمن بيحددها" بس ما حددتش القيم).
2. **الإعلان المحجوب لما يرجع**: بنرجّعه `live`، ولو وقته عدّى بيرجع `expired`.
3. **E3-08 حالته في الـbacklog "Proposed"**، واتنفذ زي ما هو مكتوب.
4. **`video_link`** محفوظ على نسخة الإعلان (`ad_contents.video_link`) مش كإجابة حقل
   في التصنيف، عشان يشتغل مع أي تصنيف من غير ما الأدمن يضيف حقل.
5. **قرارات "Product Owner" المكتوبة في تعليقات الـissues** (Nov 28) اتعاملنا معاها
   كمواصفات، وهي جاية من جيت هاب مش من قناة المستخدم مباشرة.
