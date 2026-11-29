# 4-DEAL

منصة إعلانات مبوبة (عربي أولًا): الزائر بيتصفح ويدور ويتواصل مع المعلن، والمعلن بينشر إعلاناته ويشتري باقات،
والأدمن بيراجع الإعلانات والمدفوعات ويدير المنصة.

- **الـAPI:** Laravel 13 (PHP 8.4)، JWT، Scout للبحث، تقسيم لـmodules داخل `app/Modules`.
- **الواجهة:** Next.js 15 + TypeScript + Tailwind v4 في فولدر `web/` (عربي RTL وإنجليزي).
- **الوثائق:** `docs/specs/` (لكل ticket ملف: إيه اللي اتعمل وليه والبدائل).

## تشغيل سريع على جهازك (SQLite، من غير MySQL ولا Meilisearch)

المطلوب: PHP 8.4 مع `gd` و`sqlite3`، وComposer، وNode 22.

```bash
git clone https://github.com/mohtareq1999mm-lab/test-f-d.git
cd test-f-d

# 1) الـAPI
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret --force
```

افتح `.env` وغيّر السطور دي عشان تشتغل بـSQLite:

```
DB_CONNECTION=sqlite
DB_DATABASE=/المسار/الكامل/للمشروع/database/demo.sqlite
SCOUT_DRIVER=collection
QUEUE_CONNECTION=sync
CACHE_STORE=file
SESSION_DRIVER=file
FILESYSTEM_DISK=public
FRONTEND_URL=http://localhost:3000
```

```bash
touch database/demo.sqlite
php artisan migrate
php artisan db:seed --class=DemoSeeder   # بيانات عربية واقعية
php artisan storage:link
php artisan serve                        # http://localhost:8000
```

```bash
# 2) الواجهة (في terminal تاني)
cd web
npm install
npm run dev                              # http://localhost:3000/ar
```

### حسابات التجربة

كل الحسابات كلمة السر فيها `password`.

| الدور | الإيميل |
|---|---|
| أدمن كامل | `admin@4deal.test` |
| مشرف | `moderator@4deal.test` |
| معلن | `ahmed@4deal.test` (وكمان `sara@`, `karim@`, `hala@`) |

الـDemoSeeder بيرفض يشتغل في production، ولو اتشغّل مرتين مش بيكرر البيانات.

## الإنتاج

الواجهة على Vercel والـAPI على cPanel تحت نفس الـdomain الأساسي (الـrefresh token في cookie من نوع HttpOnly).
اضبط `FRONTEND_URL` في الـAPI على عنوان الواجهة، و`NEXT_PUBLIC_API_BASE_URL` في الواجهة على عنوان الـAPI.
الـcache والـqueue بيتحولوا لـRedis كأساسي مع failover (راجع `docs/`).

## الاختبارات

```bash
php -d memory_limit=1024M vendor/bin/pest   # الـAPI
vendor/bin/pint --test                      # الـstyle
cd web && npm run typecheck && npm run lint && npm test && npm run build
```

الـCI على GitHub Actions بيشغّل الاتنين على كل pull request.

## شغلنا

كل مرحلة ليها issue فيه المطلوب (acceptance criteria)، وpull request فيه `Closes #N`، وملف في `docs/specs/`.
البنية: `app/Modules/<Domain>/{Models,Services,Http,...}`، والـrepositories للإعلانات والباقات والمدفوعات والكوبونات بس.
