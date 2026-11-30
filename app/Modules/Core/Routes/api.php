<?php

use App\Modules\Core\Http\Controllers\AuditLogController;
use App\Modules\Core\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Core module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('settings', [SettingController::class, 'index'])->middleware('permission:settings.manage');
    Route::patch('settings/{setting}', [SettingController::class, 'update'])->middleware('permission:settings.manage');
    Route::get('audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view');
});
