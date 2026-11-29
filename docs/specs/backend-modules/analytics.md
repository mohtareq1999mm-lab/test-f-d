# MOD-ANL-12 — وحدة Analytics (issue #172)

## المطلوب

الزيارات اللي الإعلان بيستقبلها، والأرقام اللي المعلن أو الأدمن بيقراها منها.

## اللي اتعمل بالظبط

3 ملفات اتنقلوا لـ`app/Modules/Analytics/`:

| المجموعة | الملفات |
| --- | --- |
| Models | `AdVisit` |
| Services | `AdVisitService` (تسجيل الزيارة)، `AdStatsService` (تجميع الأرقام) |

`AnalyticsServiceProvider` اتسجّل في `bootstrap/providers.php`.

## القرارات وليه، والبدائل

### 1. الزيارة مش حدث على الإعلان

**القرار:** `AdVisit` كيان مستقل في Analytics، والإعلان بيسجّل زيارة عن طريق
`AdVisitService`.

**ليه:** الزيارة بيانات تشغيل بتزيد بسرعة وبتتجمّع (مش بتتقري صف صف)، ولو كانت في
Ads كانت هتخلي جدول الإعلانات ووحدة الإعلانات يحملوا حاجة مالهاش علاقة بالنشر.

**البدائل:** في Ads — أبسط، بس بيدوّر بيانات تحليلية جوه الوحدة اللي مسؤولة عن
النشر والمودريشن. أو في جدول أحداث عام (event log) — منطقي لو التحليلات هتكبر
(زيارات، مشاهدات، نقرات، مصادر)، وده تطوير طبيعي بعدين.

### 2. مفيش controller هنا

**القرار:** الأرقام بتتعرض من `MyDashboardController` (Accounts) وشاشة الأدمن.

**ليه:** الوحدة بتملك الحساب والتجميع، والشاشات اللي بتعرضها موجودة في الوحدات اللي
بتعرض اللوحات. ده اتسجل في تصميم Epic 10.

**البدائل:** controller خاص بـ`/my/analytics` — ينفع، بس الشاشة الموجودة أصلًا في
لوحة المعلن بتجيب نفس الأرقام.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس السلوك.

## الحالة النهائية للتحويل

كل الوحدات الاثنتاشر بقت في `app/Modules/`: Core, Accounts, Catalog, Ads, Reviews,
Packages, Payments, Coupons, Search, Placement, Content, Analytics.

اللي فاضي خلاص: `app/Models`, `app/Services`, `app/Notifications`, `app/Exceptions`,
`app/Jobs`, `app/Http/Middleware`. اللي لسه فيه ملفات مشتركة: `app/Support`
(11 ملف)، `app/Enums` (12 enum)، و`app/Http/Resources` و`app/Http/Requests`
و`app/Console/Commands` (ملفات Core سايبينها). دول بيتنقلوا في تذكرة منفصلة
(MOD-SHARED-13) عشان كل PR يفضل وحدة واحدة.
