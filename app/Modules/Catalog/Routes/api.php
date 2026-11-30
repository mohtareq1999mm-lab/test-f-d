<?php

use App\Modules\Catalog\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Modules\Catalog\Http\Controllers\Admin\CategoryFieldController as AdminCategoryFieldController;
use App\Modules\Catalog\Http\Controllers\Admin\FieldTypeController as AdminFieldTypeController;
use App\Modules\Catalog\Http\Controllers\Admin\LocationController as AdminLocationController;
use App\Modules\Catalog\Http\Controllers\CategoryController;
use App\Modules\Catalog\Http\Controllers\LocationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Catalog module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::get('categories', [CategoryController::class, 'index']);
Route::get('categories/{category}/form', [CategoryController::class, 'form']);
Route::get('locations', [LocationController::class, 'index']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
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
