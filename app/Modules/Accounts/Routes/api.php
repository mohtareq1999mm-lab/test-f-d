<?php

use App\Modules\Accounts\Http\Controllers\Admin\FreeAllowanceController as AdminFreeAllowanceController;
use App\Modules\Accounts\Http\Controllers\Admin\RoleController;
use App\Modules\Accounts\Http\Controllers\Admin\UserController;
use App\Modules\Accounts\Http\Controllers\Auth\GoogleController;
use App\Modules\Accounts\Http\Controllers\Auth\LoginController;
use App\Modules\Accounts\Http\Controllers\Auth\MeController;
use App\Modules\Accounts\Http\Controllers\Auth\PasswordResetController;
use App\Modules\Accounts\Http\Controllers\Auth\RegisterController;
use App\Modules\Accounts\Http\Controllers\Auth\SessionController;
use App\Modules\Accounts\Http\Controllers\MyDashboardController;
use App\Modules\Accounts\Http\Controllers\NotificationController;
use App\Modules\Core\Support\AdminPermissions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Accounts module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::prefix('auth')->group(function (): void {
    Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:verification');
    Route::post('register/verify', [RegisterController::class, 'verify']);
    Route::post('register/resend', [RegisterController::class, 'resend'])->middleware('throttle:verification');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::post('google', [GoogleController::class, 'store']);
    Route::post('refresh', [SessionController::class, 'refresh']);
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:api');
    Route::post('password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:verification');
    Route::post('password/reset', [PasswordResetController::class, 'reset']);
});

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me/profile', [MeController::class, 'updateProfile']);
    Route::patch('me/locale', [MeController::class, 'updateLocale']);
    Route::patch('me/password', [MeController::class, 'changePassword']);
    Route::get('my/dashboard', [MyDashboardController::class, 'show']);
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read']);
});

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.manage');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
    Route::patch('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.manage');
    Route::get('permissions', fn () => response()->json(['data' => AdminPermissions::all()]))
        ->middleware('permission:roles.manage');
    Route::get('users', [UserController::class, 'index'])->middleware('permission:users.manage');
    Route::put('users/{user}/roles', [UserController::class, 'assignRoles'])->middleware('permission:users.manage');
    Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->middleware('permission:users.manage');
    Route::get('free-allowance', [AdminFreeAllowanceController::class, 'show'])->middleware('permission:settings.manage');
    Route::patch('free-allowance', [AdminFreeAllowanceController::class, 'update'])->middleware('permission:settings.manage');
    Route::post('free-allowance/renew', [AdminFreeAllowanceController::class, 'renew'])->middleware('permission:settings.manage');
});
