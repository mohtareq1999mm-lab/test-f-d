<?php

use App\Modules\Coupons\Http\Controllers\Admin\CouponBatchController as AdminCouponBatchController;
use App\Modules\Coupons\Http\Controllers\Admin\CouponController as AdminCouponController;
use App\Modules\Coupons\Http\Controllers\Admin\PartnerController as AdminPartnerController;
use App\Modules\Coupons\Http\Controllers\My\CouponPreviewController as MyCouponPreviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Coupons module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    // What a coupon does to a price, before the user pays.
    Route::post('my/coupons/preview', [MyCouponPreviewController::class, 'store'])->middleware('throttle:coupon');
});

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('partners', [AdminPartnerController::class, 'index'])->middleware('permission:coupons.manage');
    Route::post('partners', [AdminPartnerController::class, 'store'])->middleware('permission:coupons.manage');
    Route::patch('partners/{partner}', [AdminPartnerController::class, 'update'])->middleware('permission:coupons.manage');
    Route::get('coupon-batches', [AdminCouponBatchController::class, 'index'])->middleware('permission:coupons.manage');
    Route::post('coupon-batches', [AdminCouponBatchController::class, 'store'])->middleware('permission:coupons.manage');
    Route::get('coupon-batches/{couponBatch}', [AdminCouponBatchController::class, 'show'])->middleware('permission:coupons.manage');
    Route::get('coupons', [AdminCouponController::class, 'index'])->middleware('permission:coupons.manage');
    Route::get('coupons/{coupon}', [AdminCouponController::class, 'show'])->middleware('permission:coupons.manage');
});
