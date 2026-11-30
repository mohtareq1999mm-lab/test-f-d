# Analytics — الزيارات واللوحة

`app/Modules/Analytics/`

## المسؤولية

زيارات الإعلان، عدّاد التواصل، ولوحة الأدمن.

## الطبقات

**الـProvider** (1)

- `AnalyticsServiceProvider`

**الـRoutes** (1)

- `api`

**الموديلز** (1)

- `AdVisit`

**الخدمات** (2)

- `AdStatsService`
- `AdVisitService`

**عقود الـRepositories** (2)

- `AdVisitRepository`
- `DashboardRepository`

**تنفيذ الـRepositories** (2)

- `EloquentAdVisitRepository`
- `EloquentDashboardRepository`

**Controllers** (1)

- `Admin/DashboardController`

**الـmigrations** (1)

- `2026_11_29_100000_create_analytics_and_reminder_tables`

**اختبارات Feature** (2)

- `DashboardTest`
- `VisitsTest`

## ملاحظات

- `AdVisitService` بيسجّل الزيارة ويستبعد البوتات.
- `AdStatsService::forMany` بيجيب إحصائيات مجموعة إعلانات في query واحدة عشان القوايم ما تعملش N+1.
- `DashboardRepository` بيجمع أرقام لوحة الأدمن، و`AdVisitRepository` للزيارات.

المجموع: 13 ملف PHP.
