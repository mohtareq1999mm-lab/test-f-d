# MOD-ACC-02 — وحدة Accounts (issue #162)

## المطلوب

كل اللي بيدور حول الحساب نفسه: التسجيل والدخول والجلسة، البروفايل، الأماكن المجانية
اللي الحساب بيبدأ بيها، وإشعاراته.

## اللي اتعمل بالظبط

الملفات اللي اتنقلت لـ`app/Modules/Accounts/` (52 ملف):

| المجموعة | الملفات |
| --- | --- |
| Models | `FreeGrant`, `FreePlace` |
| Services | `TokenService`, `VerificationCodeService`, `GoogleAuthService`, `GoogleTokenVerifier`, `FreeAllowanceService`, `FreeGrantService` |
| Exceptions | `Auth/*` (9 استثناءات: كود غلط، كود منتهي، حساب مش مفعّل، ...) |
| Requests | `Auth/*` (9) + `Admin/{AssignRoles,StoreRole,UpdateRole}Request` |
| Resources | `UserResource`, `RoleResource` |
| Notifications | `VerifyEmailCode`, `ResetPasswordCode` |
| Jobs | `GrantFreeOnRegistration`, `RenewFreeForChunk`, `RunFreeGrant` |
| Middleware | `EnsureSessionIsCurrent`, `EnsureUserIsActive`, `SetLocale`, `UseUserLocale` |
| Controllers | `Auth/*` (7)، `NotificationController`, `MyDashboardController`, `Admin/UserController`, `Admin/RoleController`, `Admin/FreeAllowanceController` |

`App\Modules\Accounts\Providers\AccountsServiceProvider` اتسجّل في
`bootstrap/providers.php`.

## القرارات وليه، والبدائل

### 1. الـAuth جوه Accounts مش وحدة لوحدها

**القرار:** التسجيل والدخول والجلسة وكود التحقق كلهم في Accounts.

**ليه:** الـAuth هو دورة حياة الحساب: التسجيل بينشئ الحساب، الدخول بيفتح جلسة عليه،
وكود التحقق بيثبت إن الإيميل بتاعه. وحدة Auth منفصلة كانت هتخلي `User` في Core،
والتسجيل في Auth، والبروفايل في Accounts: تلات وحدات بيتكلموا عن نفس الحاجة.

**البدائل:** وحدة `Auth` منفصلة عن `Accounts` — أنضف لو الـAuth هيبقى فيه Google
وOAuth وMFA كتير بعدين، بس دلوقتي هي مجرد خطوات على نفس الحساب.

### 2. الأماكن المجانية في Accounts

**القرار:** `FreePlace`, `FreeGrant` وخدماتهم في Accounts.

**ليه:** الأماكن المجانية رصيد بيخص الحساب (كل حساب بياخد عدد إعلانات مجانية في
الدورة)، مش حاجة بتملكها الباقات ولا الإعلانات. الخدمة اللي بتصرف منها
(`FreeAllowanceService`) بتتنادى وقت إنشاء الإعلان، لكن الملكية للحساب.

**البدائل:** في Packages (لأنها بتتشبه بالاشتراك) — بس ساعتها إنشاء إعلان مجاني
كان هيحتاج Accounts → Packages، وده اعتماد في اتجاه غلط. أو في Ads — بس الرصيد
بيخص الحساب مش الإعلان.

### 3. الـmiddleware في Accounts

**القرار:** `EnsureSessionIsCurrent`, `EnsureUserIsActive`, `SetLocale`,
`UseUserLocale` في `Accounts/Http/Middleware`.

**ليه:** الأربعة بيتكلموا عن الطلب بتاع المستخدم: هل الجلسة لسه صالحة، هل الحساب
شغال، وبأي لغة نرد عليه. مفيش دومين تاني بيملكهم.

**البدائل:** في Core مع باقي الـsupport المشترك. اخترنا Accounts لأنهم مربوطين
بالجلسة والحساب، والـCore خلصناه خلاص ومش عايزين نرجعلها في كل وحدة.

### 4. إدارة المستخدمين والـroles في Accounts

**القرار:** `Admin/UserController`, `Admin/RoleController` وطلباتهم و`RoleResource`
في Accounts.

**ليه:** الأدوار والصلاحيات حاجة بتملكها الحسابات. `AdminPermissions` (لستة
الصلاحيات) سايبينها في Core لأنها تعريف ثابت بيستخدمه كل الدومينات.

## التحقق

- `php artisan test` → 426 اختبار ناجح.
- Pint نظيف.
- نفس الـroutes ونفس أسماء الـcontrollers زي قبل النقل.
