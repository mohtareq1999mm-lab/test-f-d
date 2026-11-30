<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Modules\Accounts\Http\Resources\UserResource;
use App\Modules\Accounts\Support\SessionTokens;
use App\Modules\Core\Models\User;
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
            'data' => new UserResource($user->loadMissing('roles')),
        ], $status);

        return $response->withCookie(cookie(
            name: config('accounts.auth.refresh_cookie'),
            value: $tokens->refreshToken,
            minutes: (int) config('accounts.auth.refresh_token_ttl_days') * 24 * 60,
            path: config('accounts.auth.refresh_cookie_path'),
            domain: config('accounts.auth.refresh_cookie_domain'),
            secure: (bool) config('accounts.auth.refresh_cookie_secure'),
            httpOnly: true,
            sameSite: config('accounts.auth.refresh_cookie_samesite'),
        ));
    }

    protected function forgetRefreshCookie(): Cookie
    {
        return cookie()->forget(
            config('accounts.auth.refresh_cookie'),
            config('accounts.auth.refresh_cookie_path'),
            config('accounts.auth.refresh_cookie_domain'),
        );
    }
}
