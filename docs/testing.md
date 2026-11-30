# الاختبارات

## التشغيل

```bash
composer install
vendor/bin/pest                       # كله
vendor/bin/pest --filter=RegistrationTest
vendor/bin/pest app/Modules/Ads       # وحدة واحدة
vendor/bin/pint app tests             # التنسيق
```

مفيش إعداد مطلوب: `phpunit.xml` بيحط كل اللي الاختبارات محتاجاه، وأهمه:

```
DB_CONNECTION=sqlite  DB_DATABASE=:memory:   # داتابيز جديدة لكل اختبار
SCOUT_DRIVER=collection                      # البحث من غير Meilisearch
QUEUE_CONNECTION=sync                        # الشغل المؤجل بيتم في نفس الطلب
CACHE_STORE=array  MAIL_MAILER=array  BCRYPT_ROUNDS=4
```

الحالة دلوقتي: **481 اختبار، 3737 assertion، حوالي 35 ثانية**.

## الشكل

```
tests/
  Pest.php                     الـtest case والـhelpers المشتركة
  TestCase.php
  Snapshots/routes.json        بصمة الـroutes
  Snapshots/schema.sql         بصمة الـschema
  Feature/Architecture/        SnapshotTest
  Feature/Security/            AbuseTest، ReleaseChecklistTest
  Feature/Performance/         QueryCountTest
  Feature/Release/             AcceptanceTest (أربع رحلات بين الوحدات)
  Feature/Resilience/          FailoverStoreTest
  Feature/Time/                UtcStorageTest
  Feature/Frontend/            ApiForWebTest (اللي أي واجهة محتاجاه من الـAPI)
  Feature/DocsTest.php         توثيق الـAPI بيتقدّم ومطابق للـroutes
  Feature/DemoSeederTest.php   البيانات التجريبية بتتحمّل
  Feature/ExampleTest.php
app/Modules/<X>/Tests/Feature/  اختبارات الوحدة، جنب الكود
app/Modules/<X>/Tests/Unit/
```

كل اختبار Feature بيشتغل على التطبيق الحقيقي بداتابيز فاضية (`RefreshDatabase`)،
فكل سيناريو بيبدأ من منصة نضيفة.

## الـhelpers

في `tests/Pest.php`، ومتكررة في ملف واحد عشان الاختبارات تقرا زي بعض:

| الـhelper | بيعمل إيه |
| --- | --- |
| `forgetGuards()` | بينسى الـguards بين طلبين في نفس الاختبار (الطلب الحقيقي بيبدأ من container جديد) |
| `authHeaders(User $user)` | هيدرز بـJWT للمستخدم، من غير ما يسجّل دخول الـguard |
| `withAuth(array $headers)` | بيبعت الطلب بالهيدرز دي |
| `adCategory()`, `adPayload()` | قسم بحقوله وbody إعلان صالح |
| `submitAd()`, `liveSearchAd()`, `paidLiveAd()` | إعلان مستني/حي/مدفوع |
| `adAdmin()`, `adPackage()`, `adSubscription()` | أدمن، باقة، اشتراك |
| `searchCategory()`, `couponPartner()`, `couponBatch()`, `placementAdmin()` | داتا للبحث والكوبونات والـplacement |

الدوال اللي في ملف اختبار واحد (زي `registrationPayload`) مش بتتعرّف في مكان
تاني، عشان مايحصلش redefine بين الملفات.

## البصمات

`SnapshotTest` بيقارن `tests/Snapshots/routes.json` (الـURI، الميثود، الاسم،
الـcontroller، الـmiddleware لكل route تحت `api/`) و`tests/Snapshots/schema.sql`
(جداول SQLite وأعمدةها، وترتيب الـmigrations).

**أي إعادة تنظيم لازم تسيبهم زي ما هما.** لو اتغيّروا، يبقى route أو schema
اتغيّر فعلاً، وده قرار لازم يكون مقصود. التحديث:

```bash
UPDATE_SNAPSHOTS=1 php artisan test --filter=SnapshotTest
```

## الحراسات اللي بتشتغل لوحدها

### SnapshotTest — الشكل ما اتغيّرش
أي refactor بيمر من غير ما يلمس الـroutes ولا الـschema.

### AbuseTest — 29 حالة
حقن SQL في الفلاتر والـids، نص `<script>` في إجابة إعلان وفي صفحة، ملف PHP
مسمّى `.jpg`، امتدادات تنفيذية، وmass assignment على `status` و`is_pinned`
و`funding_source` و`user_id`. كلها بترجع 422 أو 404 أو نص مهرّب، مش تنفيذ.

### QueryCountTest — مفيش N+1 في القوايم العامة
لكل قايمة: عدد الـqueries بـ9 إعلانات لازم يساوي العدد بـ3، وتحت سقف ثابت.
القوايم: `/ads`، `/search?q=`، `/search?category_id=`، `/home`، `/categories`.
الاختبار ده كشف N+1s حقيقية في الكود قبل ما يتصلح (12 query لـ3 إعلانات في
قايمة الإعلانات)، والصلح كان eager loading بس.

### AcceptanceTest — رحلات كاملة بين الوحدات
أربع رحلات: إعلان مجاني من التسجيل لتعديل موافق عليه، شراء باقة بكوبون لحد
اشتراك شغّال وفاتورة، تواصل وتقييم وصندوق التقييمات، والإعلانات بتتوقف لما
الاشتراك يخلص. دي اللي بتكشف أي كسر بين وحدة ووحدة، لأن اختبارات الوحدة
بتشوف وحدة واحدة بس.

### DocsTest — الوثائق مابتكدبش
`/docs/api` بيرد، و`/docs/api.json` فيه الـpaths اللي الـAPI فعلاً بيشحنها
والـsecurity scheme.

## اللي مش متغطّي

- **Meilisearch الحقيقي**: الاختبارات بتستخدم محرك `collection`. نفس الكود
  بيمشي على الاتنين، لكن ترتيب النتائج في محرك حقيقي مش متغطّي.
- **جوجل**: `GoogleTokenVerifier` بيتم عمله mock، فمفيش اتصال بجوجل في الاختبارات.
  (مش محتاج client id عشان تشتغل.)
- **الطابور والكاش الحقيقيين**: `QUEUE_CONNECTION=sync` و`CACHE_STORE=array`.
  السقوط على البديل متغطّي في `FailoverStoreTest` و`CircuitBreakerTest` بـunit tests
  على مستوى الـstore، مش على Redis حقيقي.
- **الإيميل والـSMS**: بيتم عمل fake للإشعارات، فمفيش إرسال حقيقي.
- **شكل الـPDF**: الاختبار بيتأكد إنه PDF سليم وفيه النص العربي والتوقيع، مش
  إن الشكل بصريًا مظبوط.
- **الحمل**: مفيش load testing، بس فيه حراسة عدد الـqueries.
