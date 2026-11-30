<?php

use App\Modules\Reviews\Http\Controllers\Admin\AdminReportController;
use App\Modules\Reviews\Http\Controllers\Admin\AdminReportReasonController;
use App\Modules\Reviews\Http\Controllers\Admin\AdminReviewController;
use App\Modules\Reviews\Http\Controllers\ReportController;
use App\Modules\Reviews\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Reviews module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::post('ads/{ad}/reviews', [ReviewController::class, 'store']);
    Route::patch('reviews/{review}', [ReviewController::class, 'update']);
    Route::post('ads/{ad}/reports', [ReportController::class, 'store']);
});

Route::get('ads/{ad}/reviews', [ReviewController::class, 'index']);
Route::get('report-reasons', [ReportController::class, 'reasons']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('reviews', [AdminReviewController::class, 'index'])->middleware('permission:ads.manage');
    Route::post('reviews/bulk-approve', [AdminReviewController::class, 'bulkApprove'])->middleware('permission:ads.manage');
    Route::post('reviews/bulk-reject', [AdminReviewController::class, 'bulkReject'])->middleware('permission:ads.manage');
    Route::post('reviews/{review}/approve', [AdminReviewController::class, 'approve'])->middleware('permission:ads.manage');
    Route::post('reviews/{review}/reject', [AdminReviewController::class, 'reject'])->middleware('permission:ads.manage');
    Route::get('reports', [AdminReportController::class, 'index'])->middleware('permission:ads.manage');
    Route::post('reports/{report}/handle', [AdminReportController::class, 'handle'])->middleware('permission:ads.manage');
    Route::post('reports/{report}/suspend', [AdminReportController::class, 'suspend'])->middleware('permission:ads.manage');
    Route::get('report-reasons', [AdminReportReasonController::class, 'index'])->middleware('permission:content.manage');
    Route::post('report-reasons', [AdminReportReasonController::class, 'store'])->middleware('permission:content.manage');
    Route::patch('report-reasons/{reportReason}', [AdminReportReasonController::class, 'update'])->middleware('permission:content.manage');
    Route::delete('report-reasons/{reportReason}', [AdminReportReasonController::class, 'destroy'])->middleware('permission:content.manage');
});
