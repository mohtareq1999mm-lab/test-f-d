# 4-DEAL

منصة إعلانات مبوبة (عربي أولًا): الزائر بيتصفح ويدور ويتواصل مع المعلن، والمعلن بينشر إعلاناته ويشتري باقات،
والأدمن بيراجع الإعلانات والمدفوعات ويدير المنصة.

- **الـAPI:** Laravel 13 (PHP 8.4)، JWT، Scout للبحث، تقسيم لـmodules داخل `app/Modules`.
- **الوثائق:** `docs/specs/` (لكل ticket ملف: إيه اللي اتعمل وليه والبدائل)،
  و`docs/modules/` (كل وحدة وطبقاتها)، و`docs/decisions/` (القرارات وليه)،
  و`docs/testing.md`، و`docs/api-walkthrough.md` (جولة على الـAPI).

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
php artisan migrate --seed               # أمر واحد: البيانات الأساسية + بيانات تجريبية كاملة (راجع docs/seeding.md)
php artisan storage:link
php artisan serve                        # http://localhost:8000
```

### حسابات التجربة

كل الحسابات كلمة السر فيها `password`.

| الدور | الإيميل |
|---|---|
| أدمن كامل | `admin@4deal.test` |
| مشرف | `moderator@4deal.test` |
| معلن | `ahmed@4deal.test` (وكمان `sara@`, `karim@`, `hala@`) |

الـDemoSeeder بيرفض يشتغل في production، ولو اتشغّل مرتين مش بيكرر البيانات.
في production الأمر `migrate --seed` بيحمّل البيانات الأساسية بس (أدوار، إعدادات، أنواع الحقول، المحافظات، أسباب البلاغ، الصفحات القانونية، الهوم، وأول أدمن من `SEED_ADMIN_EMAIL` و`SEED_ADMIN_PASSWORD`). للبيانات الأساسية بس في أي بيئة: `SEED_DEMO=false`.

## الإنتاج

الـAPI على cPanel. الواجهة اتشالت من الـrepo (موجودة في تاريخ git قبل PR الحذف). `FRONTEND_URL` لسه إعداد في الـAPI لو واجهة خارجية استخدمته.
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
