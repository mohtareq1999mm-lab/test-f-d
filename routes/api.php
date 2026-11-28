<?php

use App\Http\Controllers\Api\V1\Auth\GoogleController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\PasswordResetController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Auth\SessionController;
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
    Route::post('login', [LoginController::class, 'store']);
    Route::post('google', [GoogleController::class, 'store']);
    Route::post('refresh', [SessionController::class, 'refresh']);
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth:api');
    Route::post('password/forgot', [PasswordResetController::class, 'forgot']);
    Route::post('password/reset', [PasswordResetController::class, 'reset']);
});

Route::middleware(['auth:api', 'active', 'session.current'])->group(function (): void {
    Route::get('me', [MeController::class, 'show']);
    Route::patch('me/profile', [MeController::class, 'updateProfile']);
    Route::patch('me/password', [MeController::class, 'changePassword']);
});
