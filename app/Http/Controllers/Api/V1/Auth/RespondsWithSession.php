<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\Auth\SessionTokens;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Cookie;

trait RespondsWithSession
{
    /**
     * Every session response carries the access token in the body and the
     * refresh token only in an HttpOnly cookie, so scripts cannot read it.
     */
    protected function sessionResponse(SessionTokens $tokens, User $user, int $status = 200): JsonResponse
    {
        $response = response()->json([
            'token_type' => 'bearer',
            'access_token' => $tokens->accessToken,
            'expires_in' => $tokens->expiresInSeconds,
            'data' => new UserResource($user),
        ], $status);

        return $response->withCookie(cookie(
            name: config('ads.auth.refresh_cookie'),
            value: $tokens->refreshToken,
            minutes: (int) config('ads.auth.refresh_token_ttl_days') * 24 * 60,
            path: config('ads.auth.refresh_cookie_path'),
            secure: app()->isProduction(),
            httpOnly: true,
            sameSite: 'lax',
        ));
    }

    protected function forgetRefreshCookie(): Cookie
    {
        return cookie()->forget(config('ads.auth.refresh_cookie'), config('ads.auth.refresh_cookie_path'));
    }
}
