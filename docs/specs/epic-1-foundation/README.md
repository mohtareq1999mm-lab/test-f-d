# Epic 1 — الأساس

هذا المجلد يشرح اللي اتعمل في الفرع `feature/epic-1-foundation`، تذكرة تذكرة: ايه اللي اتبنى
بالظبط، ليه القرار اختير، وإيه الطرق التانية اللي كانت متاحة وليه مااختارهاش.

- الـspec: issue **#1** (Spec for Epic 1).
- التذاكر: **#12** إلى **#19**.
- الكود: `routes/api.php` تحت `/api/v1`، والخدمات في `app/Services` و`app/Support`.
- الاختبارات: `php artisan test` → 66 passed (218 assertions). `vendor/bin/pint --test` نضيف.

## الملفات

| الملف | التذكرة | الموضوع |
| --- | --- | --- |
| `E1-01-register-and-verify.md` | #12 | تسجيل حساب وتأكيد الإيميل بكود |
| `E1-02-google-sign-in.md` | #13 | الدخول بـGoogle وربط الحساب |
| `E1-03-sessions-and-password.md` | #14 | الدخول والخروج والـrefresh واستعادة كلمة السر |
| `E1-04-roles-and-permissions.md` | #15 | الأدوار والصلاحيات |
| `E1-05-audit-log.md` | #16 | سجل المراجعة |
| `E1-06-settings.md` | #17 | الإعدادات من الداشبورد |
| `E1-07-arabic-and-english.md` | #18 | العربي والإنجليزي والاتجاه |
| `E1-08-time.md` | #19 | قاعدة واحدة للوقت |
| `cache-and-queue-failover.md` | #1 (متطلب في الـspec) | تحويل الكاش والطابور لRedis/Database |

## قرارات المنتج اللي بنينا عليها

نصوص التذاكر قديمة في بعض النقاط، والتعليقات على الـissues هي الأحدث:

- **#14 (Nov 28):** access JWT عمره 15 دقيقة، refresh token عمره 30 يوم وقابل للإلغاء،
  تغيير كلمة السر أو تعليق الحساب يلغي كل الجلسات فورًا.
- **#12 (Nov 28):** إعادة إرسال الكود مرة في الدقيقة وخمس مرات في الساعة.

## إزاي تشغّل المشروع

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

الـseeders: `RolesAndPermissionsSeeder` (صلاحيات وأدوار البداية) و`SettingsSeeder`
(قيم الإعدادات الافتراضية).

## إعداد النشر (فرونت على Vercel + API على cPanel)

الفرونت والـAPI لازم يكونوا تحت **نفس الدومين الأساسي**: الفرونت على `site.com` أو
`www.site.com`، والـAPI على `api.site.com`. السبب إن الـrefresh token في HttpOnly cookie،
والمتصفح بيبعتها مع طلبات الـAPI لأن الاتنين نفس الـsite، بس بشرط إن الأصل مسموح في CORS.

في `.env` على السيرفر:

```dotenv
APP_ENV=production
APP_URL=https://api.site.com
FRONTEND_URL=https://site.com
REFRESH_COOKIE_DOMAIN=.site.com
REFRESH_COOKIE_SECURE=true
REFRESH_COOKIE_SAMESITE=lax
REFRESH_COOKIE_PATH=/api/v1/auth
```

- `FRONTEND_URL` هو الأصل الوحيد المسموح في CORS (أكتر من واحد بيتفصل بفاصلة)،
  والـcredentials مفعّلة، فممنوع `*`.
- الكوكي `HttpOnly` + `Secure` + `SameSite=Lax`، ومسارها `/api/v1/auth` بس.
- على cPanel: لازم HTTPS (AutoSSL أو شهادة) وتوجيه كل الطلبات لـ`public/index.php`،
  و`APP_DEBUG=false`.
- في التطوير المحلي على `http://localhost`: خلي `REFRESH_COOKIE_SECURE=false` و
  `REFRESH_COOKIE_DOMAIN` فاضي، وإلا المتصفح مش هيحفظ الكوكي.

تفاصيل القرار والبدائل في `E1-03-sessions-and-password.md`، والاختبارات في
`tests/Feature/Auth/RefreshCookieAndCorsTest.php`.

## اللي مش في الـPR

- الفرونت إند: الفورمز والشاشات ومكوّنات RTL. الـPR ده الـAPI اللي بيستدعوه.
- عمليات الدفع والإعلانات والباقات والكوبونات والـplacement: لسه في الـepics بتاعتها،
  لكن سجل المراجعة والصلاحيات جاهزين لها.
