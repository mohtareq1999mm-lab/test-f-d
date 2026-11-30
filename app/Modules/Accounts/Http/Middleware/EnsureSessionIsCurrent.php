<?php

namespace App\Modules\Accounts\Http\Middleware;

use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Core\Models\User;
use Closure;
use Illuminate\Http\Request;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use Symfony\Component\HttpFoundation\Response;

/**
 * An access token carries the account's token version. Raising that version
 * (password change, suspension) makes every token issued before it stale, which
 * is how those events sign the account out everywhere immediately.
 *
 * The version is read from the database rather than from the authenticated
 * model, because a long lived process can still hold an older instance of the
 * same user and must not accept a token the database has already retired.
 */
class EnsureSessionIsCurrent
{
    public function __construct(private readonly UserRepository $users) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return response()->json(['message' => __('auth.unauthenticated')], 401);
        }

        try {
            $tokenVersion = (int) JWTAuth::setToken($request->bearerToken())->getPayload()->get('ver');
        } catch (JWTException) {
            return response()->json(['message' => __('auth.unauthenticated')], 401);
        }

        $currentVersion = $this->users->tokenVersion($user->getKey());

        if ($tokenVersion !== $currentVersion) {
            return response()->json(['message' => __('auth.session_ended')], 401);
        }

        return $next($request);
    }
}
