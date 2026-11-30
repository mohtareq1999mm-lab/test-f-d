# جولة على الـAPI

كل الـendpoints تحت `/api/v1`. التوثيق التفاعلي على `/docs/api` ومواصفة OpenAPI
على `/docs/api.json`، والملف ده بيمشي على رحلة كاملة: زائر بيتصفح، مستخدم بيسجّل
وبينشر إعلان ويشتري باقة، وأدمن بيراجع.

## قبل ما تبدأ

```bash
composer install
cp .env.example .env && php artisan key:generate && php artisan jwt:secret --force
# في .env: DB_CONNECTION=sqlite و DB_DATABASE=<المسار الكامل>/database/demo.sqlite
touch database/demo.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder
php artisan serve
```

> **متعملش `migrate:fresh` على داتابيز عايز تحتفظ بيها.** الأمر بيمسح كل حاجة.
> للجولة استخدم داتابيز منفصلة زي `database/demo.sqlite`، ومتغيّرش `DB_DATABASE`
> على داتابيز فيها شغل حقيقي.

بيانات الـdemo: `admin@4deal.test`, `moderator@4deal.test`, `ahmed@4deal.test`,
`sara@4deal.test` - كلهم بكلمة السر `password`.

كل الردود JSON. أي طلب محتاج توثيق بياخد `Authorization: Bearer <token>`.
اللغة بتتحدد بـ`Accept-Language: ar` أو `en`، والافتراضي عربي.

## 1. الزائر

```bash
curl localhost:8000/api/v1/config                       # الإعدادات والصفحات اللي الواجهة بتحتاجها
curl localhost:8000/api/v1/categories                   # شجرة الأقسام
curl localhost:8000/api/v1/categories/1/form            # الحقول اللي القسم بيسألها
curl localhost:8000/api/v1/locations
curl 'localhost:8000/api/v1/search?q=كورولا&category_id=1&sort=newest'
curl 'localhost:8000/api/v1/search/filters?category_id=1'
curl localhost:8000/api/v1/ads                          # كل الإعلانات الحية
curl localhost:8000/api/v1/ads/<address>                # إعلان واحد بالـslug
curl localhost:8000/api/v1/home                         # الصفحة الرئيسية: الأقسام والأماكن
curl localhost:8000/api/v1/packages
curl localhost:8000/api/v1/payment-methods
curl localhost:8000/api/v1/pages/about
curl localhost:8000/api/v1/sitemap
```

`/ads` و`/search` بيقبلوا `per_page` و`page`. `/search` بيقبل كمان `location_id`،
`filters[...]` (مفاتيحها من `/search/filters`)، و`sort` من: `top`, `newest`,
`price_asc`, `price_desc`, `featured`. لو الكلمة ملهاش نتيجة بيرجع قايمة فاضية،
مش 404.

## 2. التسجيل والدخول

```bash
curl -X POST localhost:8000/api/v1/auth/register -H 'Content-Type: application/json' -d '{
  "email": "sara@example.com",
  "mobile": "+201001234567",
  "password": "Correct-Horse-9",
  "area": "Giza",
  "terms_version": "2026-11-01"
}'
```

الحساب بيتعمل `pending` وبيتبعتله كود على الإيميل. مفيش دخول قبل التأكيد.

```bash
curl -X POST localhost:8000/api/v1/auth/register/verify -H 'Content-Type: application/json' \
  -d '{"email":"sara@example.com","code":"123456"}'
```

الكود صلاحيته 10 دقايق، وبيتقفل بعد 5 محاولات غلط. كود جديد مش قبل دقيقة
(`/auth/register/resend`)، و5 أكواد كتير في الساعة.

```bash
curl -X POST localhost:8000/api/v1/auth/login -H 'Content-Type: application/json' \
  -d '{"identifier":"sara@example.com","password":"Correct-Horse-9"}'
```

الرد: `access_token`، `token_type: bearer`، `expires_in: 900` (ربع ساعة)،
و`data` للمستخدم. وكوكي `refresh_token` (httpOnly) عشان `/auth/refresh`،
وصلاحيته 30 يوم. `/auth/logout` بيقفل الجلسة الحالية، و`/auth/password/forgot`
و`/auth/password/reset` لنسيان الباسورد. دخول جوجل على `/auth/google`.

## 3. نشر إعلان

```bash
curl localhost:8000/api/v1/my/media-limits -H "Authorization: Bearer $TOKEN"
curl -X POST localhost:8000/api/v1/my/ads -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{
  "category_id": 1,
  "title": {"ar": "شقة للإيجار", "en": "Apartment for rent"},
  "description": {"ar": "وصف الإعلان"},
  "fields": {"3": "كورولا"},
  "contact_whatsapp": true,
  "whatsapp_number": "+201000000003"
}'
```

- `fields` مفاتيحها ids الحقول اللي `/categories/{id}/form` بيرجعها.
- الصور بتترفع multipart مع نفس الطلب (`images[]`)، والحدود من `/my/media-limits`
  (عدد، حجم، امتدادات). الصور بتتحفظ على `public`.
- الإعلان بيتعمل `pending`، ومش بيظهر للزوار غير بعد موافقة الأدمن.
- `GET /my/ads` و`GET /my/ads/{id}` و`PATCH /my/ads/{id}` (تعديل بيعمل إصدار جديد
  ويرجّعه للمراجعة) و`DELETE /my/ads/{id}` (الإعلان الحي لازم يتوقف قبل الحذف).
- `POST /my/ads/{id}/pause` و`/resume`، و`/package` و`/free` لنقل الإعلان بين
  الباقة والسماح المجاني.
- `GET /my/ads/allowance` بيقول العداد المجاني فاضل منه كام.

## 4. شراء باقة

```bash
curl -X POST localhost:8000/api/v1/my/coupons/preview -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{"package_id": 1, "coupon_code": "EID25"}'

curl -X POST localhost:8000/api/v1/my/payment-requests -H "Authorization: Bearer $TOKEN" \
  -F package_id=1 -F payment_method_id=1 -F proof=@receipt.jpg
```

الدفع بره المنصة (فودافون كاش/تحويل)، والطلب بيفضل `pending` لحد ما الأدمن
يوافق. طلب واحد منتظر لكل باقة، والسعر بيتجمّد على الطلب وقت الإرسال.

بعد الموافقة: `GET /my/subscriptions`، و`GET /my/invoices`،
و`GET /my/invoices/{id}/pdf` للـPDF العربي.

## 5. تقييم

```bash
curl -X POST localhost:8000/api/v1/ads/12/reviews -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' -d '{
  "ad_rating": 4, "advertiser_rating": 5, "comment": "تعامل ممتاز"
}'
```

لازم يكون فيه تواصل مسجّل على الإعلان (`POST /ads/{id}/contact-events`)، ومش
صاحب الإعلان، وتقييم واحد لكل مستخدم لكل إعلان. التقييم بيروح للمراجعة
(`pending`) ومش بيظهر في القايمة العامة غير بعد الموافقة.

## 6. الأدمن

```bash
curl localhost:8000/api/v1/admin/dashboard -H "Authorization: Bearer $ADMIN"
curl 'localhost:8000/api/v1/admin/ads?status=pending'
curl -X POST localhost:8000/api/v1/admin/ads/12/approve -H "Authorization: Bearer $ADMIN"
curl 'localhost:8000/api/v1/admin/payment-requests?status=pending'
curl -X POST localhost:8000/api/v1/admin/payment-requests/3/approve -H "Authorization: Bearer $ADMIN"
```

وكمان: `/admin/reviews` (وموافقة جماعية)، `/admin/reports`، `/admin/categories`
وحقولها، `/admin/locations`، `/admin/packages`، `/admin/subscriptions`،
`/admin/coupon-batches`، `/admin/partners`، `/admin/home-sections`،
`/admin/home-placements`، `/admin/queue/{entry}`، `/admin/pages`،
`/admin/settings`، `/admin/users`، `/admin/roles`، `/admin/audit-logs`.

## الأخطاء

| الحالة | المعنى |
| --- | --- |
| 401 | مفيش توكن، أو توكن منتهي/غيّر رأيه |
| 403 | الحساب لسه مش مفعّل، أو مش معاه الصلاحية |
| 404 | الحاجة مش موجودة أو مش بتاعتك (الإعلان، الطلب، الفاتورة) |
| 422 | خطأ تحقق، والرد فيه `errors` بمفتاح كل حقل |
| 429 | عدّيت حد المحاولات (أكواد، كلمات سر، كوبونات) |

## اللي مش موجود

مفيش بوابة دفع إلكتروني: كل شراء بيمشي بإثبات تحويل وموافقة أدمن. مفيش
endpoint لتعديل إعلان حد تاني، ولا لحذف حساب. مفيش webhooks.
