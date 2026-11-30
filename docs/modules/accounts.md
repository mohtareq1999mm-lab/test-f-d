# Accounts — الحسابات والدخول

`app/Modules/Accounts/`

## المسؤولية

التسجيل وتأكيد الإيميل بكود، الدخول والجلسات والريفريش، نسيت الباسورد،
دخول جوجل، الأدوار والصلاحيات وإدارة المستخدمين، والإشعارات. وكمان منح الإعلانات المجانية.

## الطبقات

**الـProvider** (1)

- `AccountsServiceProvider`

**الـRoutes** (1)

- `api`

**الكونفيج** (1)

- `accounts`

**الموديلز** (2)

- `FreeGrant`
- `FreePlace`

**Enums** (1)

- `GrantStatus`

**الاستثناءات** (9)

- `Auth/AccountNotActiveException`
- `Auth/CodeLockedException`
- `Auth/ExpiredCodeException`
- `Auth/InvalidCodeException`
- `Auth/InvalidCredentialsException`
- `Auth/InvalidGoogleTokenException`
- `Auth/InvalidRefreshTokenException`
- `Auth/TooManyCodeRequestsException`
- `Auth/VerificationException`

**الـActions** (3)

- `GrantOnRegistration`
- `RenewFreeGrant`
- `StartFreeGrant`

**الخدمات** (6)

- `FreeAllowanceService`
- `FreeGrantService`
- `GoogleAuthService`
- `GoogleTokenVerifier`
- `TokenService`
- `VerificationCodeService`

**Support** (2)

- `GoogleIdentity`
- `SessionTokens`

**عقود الـRepositories** (6)

- `FreeGrantRepository`
- `FreePlaceRepository`
- `RefreshTokenRepository`
- `RoleRepository`
- `UserRepository`
- `VerificationCodeRepository`

**تنفيذ الـRepositories** (6)

- `EloquentFreeGrantRepository`
- `EloquentFreePlaceRepository`
- `EloquentRefreshTokenRepository`
- `EloquentRoleRepository`
- `EloquentUserRepository`
- `EloquentVerificationCodeRepository`

**Controllers** (12)

- `Admin/FreeAllowanceController`
- `Admin/RoleController`
- `Admin/UserController`
- `Auth/GoogleController`
- `Auth/LoginController`
- `Auth/MeController`
- `Auth/PasswordResetController`
- `Auth/RegisterController`
- `Auth/RespondsWithSession`
- `Auth/SessionController`
- `MyDashboardController`
- `NotificationController`

**FormRequests** (17)

- `Admin/AssignRolesRequest`
- `Admin/FreeAllowanceRenewRequest`
- `Admin/FreeAllowanceUpdateRequest`
- `Admin/StoreRoleRequest`
- `Admin/UpdateRoleRequest`
- `Admin/UserIndexRequest`
- `Auth/ChangePasswordRequest`
- `Auth/ForgotPasswordRequest`
- `Auth/GoogleSignInRequest`
- `Auth/LoginRequest`
- `Auth/MeUpdateLocaleRequest`
- `Auth/RegisterRequest`
- `Auth/ResendVerificationCodeRequest`
- `Auth/ResetPasswordRequest`
- `Auth/UpdateProfileRequest`
- `Auth/VerifyEmailRequest`
- `NotificationIndexRequest`

**Resources** (2)

- `RoleResource`
- `UserResource`

**Middleware** (4)

- `EnsureSessionIsCurrent`
- `EnsureUserIsActive`
- `SetLocale`
- `UseUserLocale`

**الـJobs** (3)

- `GrantFreeOnRegistration`
- `RenewFreeForChunk`
- `RunFreeGrant`

**الإشعارات** (2)

- `ResetPasswordCode`
- `VerifyEmailCode`

**الـmigrations** (5)

- `0001_01_01_000000_create_users_table`
- `2026_11_28_203229_create_permission_tables`
- `2026_11_28_210000_create_verification_codes_table`
- `2026_11_28_220000_create_refresh_tokens_table`
- `2026_11_29_014000_create_notifications_table`

**الـseeders** (1)

- `RolesAndPermissionsSeeder`

**اختبارات Feature** (7)

- `GoogleSignInTest`
- `NotificationsTest`
- `RefreshCookieAndCorsTest`
- `RegistrationTest`
- `RemindersTest`
- `RolesAndPermissionsTest`
- `SessionTest`

## ملاحظات

- `TokenService` و`VerificationCodeService` لسه فيهم المنطق كامل ومش اتحولوا لـActions بشكل مقصود: عندهم دالة `issue` داخلية بنفس الاسم، والتحويل كان هيلمس أخطر جزء في المنصة (الكود والجلسات) من غير مكسب.
- `GoogleTokenVerifier` منفصل عن `GoogleAuthService` عشان التحقق من التوكن يتست بسهولة من غير شبكة.
- `FreeGrantService` و`FreeAllowanceService`: الأول بيقرر المنح، والتاني بيقرأ العداد. الإعلانات المجانية بتتاخد من هنا وبتتستهلك في Ads.
- `RolesAndPermissionsSeeder` و`permission_tables` هنا لأن Spatie جدوله بتاع الحسابات.

المجموع: 91 ملف PHP.
