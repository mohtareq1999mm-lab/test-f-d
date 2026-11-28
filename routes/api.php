<?php

use App\Http\Controllers\Api\V1\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes (v1)
|--------------------------------------------------------------------------
|
| The platform is API only. Every route here is versioned under /api/v1 and
| answers JSON; there is no Blade front end for these features.
|
*/

Route::prefix('auth')->group(function (): void {
    Route::post('register', [RegisterController::class, 'store']);
    Route::post('register/verify', [RegisterController::class, 'verify']);
    Route::post('register/resend', [RegisterController::class, 'resend']);
});
