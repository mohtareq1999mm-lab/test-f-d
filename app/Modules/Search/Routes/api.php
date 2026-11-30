<?php

use App\Modules\Search\Http\Controllers\SearchController;
use App\Modules\Search\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Search module: API routes (v1)
|--------------------------------------------------------------------------
|
| Loaded by the module provider under the api/v1 prefix and the api middleware.
|
*/

// Visitors browse without an account, and only ever see approved, live ads.
Route::get('search', [SearchController::class, 'index']);
Route::get('search/filters', [SearchController::class, 'filters']);
Route::get('sitemap', [SitemapController::class, 'index']);
