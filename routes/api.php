<?php

use App\Http\Controllers\Api\V1\Admin\AuditLogController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\CategoryFieldController as AdminCategoryFieldController;
use App\Http\Controllers\Api\V1\Admin\FieldTypeController as AdminFieldTypeController;
use App\Http\Controllers\Api\V1\Admin\LocationController as AdminLocationController;
use App\Http\Controllers\Api\V1\Admin\RoleController;
use App\Http\Controllers\Api\V1\Admin\SettingController;
use App\Http\Controllers\Api\V1\Admin\UserController;
use App\Http\Controllers\Api\V1\Auth\GoogleController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Support\Admin\AdminPermissions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (v1)
|--------------------------------------------------------------------------
|
| The platform is API only. Every route here is versioned under /api/v1 and
| answers JSON; there is no Blade front end for these features.
|
*/

Route::prefix('auth')->group(function (): void {
    Route::post('register', [RegisterController::class, 'store']);
    Route::post('register/verify', [RegisterController::class, 'verify']);
    Route::post('register/resend', [RegisterController::class, 'resend']);
    Route::post('login', [LoginController::class, 'store']);
    Route::post('google', [GoogleController::class, 'store']);
    Route::post('refresh', [SessionController::class, 'refresh']);
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:api');
    Route::post('password/forgot', [PasswordResetController::class, 'forgot']);
    Route::post('password/reset', [PasswordResetController::class, 'reset']);
});

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me/profile', [MeController::class, 'updateProfile']);
    Route::patch('me/locale', [MeController::class, 'updateLocale']);
    Route::patch('me/password', [MeController::class, 'changePassword']);
});

Route::get('categories', [CategoryController::class, 'index']);
Route::get('categories/{category}/form', [CategoryController::class, 'form']);
Route::get('locations', [LocationController::class, 'index']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('roles', [RoleController::class, 'index'])->middleware('permission:roles.manage');
    Route::post('roles', [RoleController::class, 'store'])->middleware('permission:roles.manage');
    Route::patch('roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.manage');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('permission:roles.manage');

    Route::get('permissions', fn () => response()->json(['data' => AdminPermissions::all()]))
        ->middleware('permission:roles.manage');

    Route::put('users/{user}/roles', [UserController::class, 'assignRoles'])->middleware('permission:users.manage');
    Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->middleware('permission:users.manage');

    Route::get('settings', [SettingController::class, 'index'])->middleware('permission:settings.manage');
    Route::patch('settings/{setting}', [SettingController::class, 'update'])->middleware('permission:settings.manage');

    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');

    Route::get('categories', [AdminCategoryController::class, 'index'])->middleware('permission:content.manage');
    Route::post('categories', [AdminCategoryController::class, 'store'])->middleware('permission:content.manage');
    Route::post('categories/reorder', [AdminCategoryController::class, 'reorder'])->middleware('permission:content.manage');
    Route::patch('categories/{category}', [AdminCategoryController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->middleware('permission:content.manage');

    Route::get('field-types', [AdminFieldTypeController::class, 'index'])->middleware('permission:content.manage');
    Route::post('categories/{category}/fields', [AdminCategoryFieldController::class, 'store'])->middleware('permission:content.manage');
    Route::patch('category-fields/{field}', [AdminCategoryFieldController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('category-fields/{field}', [AdminCategoryFieldController::class, 'destroy'])->middleware('permission:content.manage');

    Route::get('locations', [AdminLocationController::class, 'index'])->middleware('permission:content.manage');
    Route::post('locations', [AdminLocationController::class, 'store'])->middleware('permission:content.manage');
    Route::post('locations/reorder', [AdminLocationController::class, 'reorder'])->middleware('permission:content.manage');
    Route::patch('locations/{location}', [AdminLocationController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('locations/{location}', [AdminLocationController::class, 'destroy'])->middleware('permission:content.manage');
});
