<?php

use App\Modules\Ads\Http\Controllers\AdContactController;
use App\Modules\Ads\Http\Controllers\AdController;
use App\Modules\Ads\Http\Controllers\Admin\AdController as AdminAdController;
use App\Modules\Ads\Http\Controllers\MyAdController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Ads module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    // Contact details are for logged-in users only; the numbers are never in the
    // ad's public body.
    Route::get('ads/{ad}/contact', [AdContactController::class, 'show']);
    Route::post('ads/{ad}/contact-events', [AdContactController::class, 'store']);
    Route::get('my/media-limits', [MyAdController::class, 'mediaLimits']);
    Route::get('my/ads/allowance', [MyAdController::class, 'allowance']);
    Route::get('my/ads/{ad}', [MyAdController::class, 'show'])->whereNumber('ad');
    Route::get('my/ads', [MyAdController::class, 'index']);
    Route::post('my/ads', [MyAdController::class, 'store']);
    Route::patch('my/ads/{ad}', [MyAdController::class, 'update']);
    Route::post('my/ads/{ad}/pause', [MyAdController::class, 'pause']);
    Route::post('my/ads/{ad}/resume', [MyAdController::class, 'resume']);
    Route::post('my/ads/{ad}/package', [MyAdController::class, 'moveToPackage']);
    Route::post('my/ads/{ad}/free', [MyAdController::class, 'moveToFreeAllowance']);
    Route::delete('my/ads/{ad}', [MyAdController::class, 'destroy']);
});

Route::get('ads', [AdController::class, 'index']);
Route::get('ads/{address}', [AdController::class, 'show'])->where('address', '[0-9][^/]*');

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('ads', [AdminAdController::class, 'index'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/approve', [AdminAdController::class, 'approve'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/reject', [AdminAdController::class, 'reject'])->middleware('permission:ads.manage');
    Route::patch('ads/{ad}/category', [AdminAdController::class, 'moveCategory'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/suspend', [AdminAdController::class, 'suspend'])->middleware('permission:ads.manage');
    Route::post('ads/{ad}/reinstate', [AdminAdController::class, 'reinstate'])->middleware('permission:ads.manage');
});
