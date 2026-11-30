<?php

use App\Modules\Placement\Http\Controllers\Admin\HomePlacementController as AdminHomePlacementController;
use App\Modules\Placement\Http\Controllers\Admin\HomeSectionController as AdminHomeSectionController;
use App\Modules\Placement\Http\Controllers\Admin\QueueController as AdminQueueController;
use App\Modules\Placement\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Placement module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

// The home page the Admin built, the pages he wrote, and what a search engine
// may crawl.
Route::get('home', [HomeController::class, 'index']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    // The category queue and the home page: what a paid ad gets beyond its page.
    Route::get('categories/{category}/queue', [AdminQueueController::class, 'index'])->middleware('permission:placement.manage');
    Route::patch('queue/{entry}', [AdminQueueController::class, 'update'])->middleware('permission:placement.manage');
    Route::patch('ads/{ad}/pin', [AdminQueueController::class, 'pin'])->middleware('permission:placement.manage');
    Route::get('home-sections', [AdminHomeSectionController::class, 'index'])->middleware('permission:placement.manage');
    Route::post('home-sections', [AdminHomeSectionController::class, 'store'])->middleware('permission:placement.manage');
    Route::post('home-sections/reorder', [AdminHomeSectionController::class, 'reorder'])->middleware('permission:placement.manage');
    Route::patch('home-sections/{section}', [AdminHomeSectionController::class, 'update'])->middleware('permission:placement.manage');
    Route::delete('home-sections/{section}', [AdminHomeSectionController::class, 'destroy'])->middleware('permission:placement.manage');
    Route::get('home-placements', [AdminHomePlacementController::class, 'index'])->middleware('permission:placement.manage');
    Route::get('home-placements/eligible', [AdminHomePlacementController::class, 'eligible'])->middleware('permission:placement.manage');
    Route::post('home-placements', [AdminHomePlacementController::class, 'store'])->middleware('permission:placement.manage');
    Route::patch('home-placements/{placement}', [AdminHomePlacementController::class, 'update'])->middleware('permission:placement.manage');
    Route::delete('home-placements/{placement}', [AdminHomePlacementController::class, 'destroy'])->middleware('permission:placement.manage');
});
