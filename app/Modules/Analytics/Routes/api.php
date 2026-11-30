<?php

use App\Modules\Analytics\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Analytics module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('dashboard', [AdminDashboardController::class, 'index'])->middleware('permission:ads.manage');
});
