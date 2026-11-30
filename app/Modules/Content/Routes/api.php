<?php

use App\Modules\Content\Http\Controllers\Admin\PageController as AdminPageController;
use App\Modules\Content\Http\Controllers\ConfigController;
use App\Modules\Content\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Content module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

Route::get('config', [ConfigController::class, 'show']);
Route::get('pages/{slug}', [PageController::class, 'show']);

Route::prefix('admin')->middleware(['auth:api', 'active', 'session.current', 'user.locale'])->group(function (): void {
    Route::get('pages', [AdminPageController::class, 'index'])->middleware('permission:content.manage');
    Route::post('pages', [AdminPageController::class, 'store'])->middleware('permission:content.manage');
    Route::patch('pages/{page}', [AdminPageController::class, 'update'])->middleware('permission:content.manage');
    Route::post('pages/{page}/publish', [AdminPageController::class, 'publish'])->middleware('permission:content.manage');
});
