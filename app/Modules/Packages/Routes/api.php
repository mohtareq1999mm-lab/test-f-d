<?php

use App\Modules\Packages\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Modules\Packages\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Modules\Packages\Http\Controllers\PackageController;
use App\Modules\Packages\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Packages module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('my/subscriptions', [SubscriptionController::class, 'index']);
});

Route::get('packages', [PackageController::class, 'index']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('packages', [AdminPackageController::class, 'index'])->middleware('permission:packages.manage');
    Route::post('packages', [AdminPackageController::class, 'store'])->middleware('permission:packages.manage');
    Route::patch('packages/{package}', [AdminPackageController::class, 'update'])->middleware('permission:packages.manage');
    Route::get('subscriptions', [AdminSubscriptionController::class, 'index'])->middleware('permission:packages.manage');
    Route::post('subscriptions', [AdminSubscriptionController::class, 'store'])->middleware('permission:packages.manage');
});
