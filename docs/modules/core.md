# Core — الأساس المشترك

`app/Modules/Core/`

## المسؤولية

كل اللي أكتر من وحدة بتستخدمه: جدول المستخدم، الإعدادات، سجل التغييرات،
الوسائط، جداول الكاش والطوابير، والساعة والسيركت بريكر. مفيش دومين بيزنس هنا.

## الطبقات

**الـProvider** (1)

- `CoreServiceProvider`

**الـRoutes** (1)

- `api`

**الكونفيج** (1)

- `core`

**الموديلز** (5)

- `AuditLog`
- `RefreshToken`
- `Setting`
- `User`
- `VerificationCode`

**Enums** (2)

- `UserStatus`
- `VerificationPurpose`

**الخدمات** (2)

- `AuditLogger`
- `SettingService`

**Support** (9)

- `AdminPermissions`
- `BusinessClock`
- `CachePlan`
- `CircuitBreaker`
- `CriticalSettings`
- `FailoverRepository`
- `HasTranslations`
- `LoadsModuleRoutes`
- `RedactSecrets`

**عقود الـRepositories** (2)

- `AuditLogRepository`
- `SettingRepository`

**تنفيذ الـRepositories** (2)

- `EloquentAuditLogRepository`
- `EloquentSettingRepository`

**Controllers** (2)

- `AuditLogController`
- `SettingController`

**FormRequests** (2)

- `Admin/UpdateSettingRequest`
- `AuditLogIndexRequest`

**Resources** (2)

- `AuditLogResource`
- `SettingResource`

**أوامر الكونسول** (1)

- `CheckConfiguration`

**الـmigrations** (5)

- `0001_01_01_000001_create_cache_table`
- `0001_01_01_000002_create_jobs_table`
- `2026_11_28_230000_create_audit_logs_table`
- `2026_11_28_231733_create_media_table`
- `2026_11_28_235000_create_settings_table`

**الـseeders** (1)

- `SettingsSeeder`

**الـfactories** (1)

- `UserFactory`

**اختبارات Feature** (4)

- `AuditLogTest`
- `LocalizationTest`
- `SettingsCacheTest`
- `SettingsTest`

**اختبارات Unit** (5)

- `BusinessClockTest`
- `CachePlanTest`
- `CircuitBreakerTest`
- `CriticalSettingsTest`
- `RedactSecretsTest`

## ملاحظات

- `User` هنا مش في Accounts: الوحدات كلها بتشاور على المستخدم، فالمكان اللي مفيش عليه خلاف هو الأساس المشترك.
- `LoadsModuleRoutes` هو اللي كل وحدة بتستخدمه في `Routes/api.php` بتاعتها، فمفيش تسجيل routes في مكان واحد كبير.
- `BusinessClock` و`CriticalSettings` و`CachePlan` و`CircuitBreaker` و`FailoverRepository` و`RedactSecrets` كلهم Support مستقلين ومتغطيين بـunit tests.
- جداول `cache` و`jobs` و`media` هنا لأنها بنية تحتية مش بتاعة دومين.

المجموع: 48 ملف PHP.
