<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Domain\Exceptions\Auth\InvalidRefreshTokenException;
use App\Modules\Accounts\Services\TokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    use RespondsWithSession;

    public function __construct(private readonly TokenService $tokens) {}

    public function refresh(Request $request): JsonResponse
    {
        $refresh = $request->cookie(config('accounts.auth.refresh_cookie'));

        if (! is_string($refresh) || $refresh === '') {
            throw new InvalidRefreshTokenException;
        }

        $tokens = $this->tokens->rotate($refresh, $request);

        return $this->sessionResponse($tokens, auth('api')->user());
    }

    public function destroy(Request $request): JsonResponse
    {
        $refresh = $request->cookie(config('accounts.auth.refresh_cookie'));

        if (is_string($refresh) && $refresh !== '') {
            $this->tokens->endSession($refresh);
        }

        auth('api')->logout();

        return response()
            ->json(['message' => __('auth.logged_out')])
            ->withCookie($this->forgetRefreshCookie());
    }
}
