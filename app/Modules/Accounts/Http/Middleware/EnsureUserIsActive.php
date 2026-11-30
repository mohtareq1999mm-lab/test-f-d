<?php

namespace App\Modules\Accounts\Http\Middleware;

use App\Modules\Core\Domain\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->status === UserStatus::Suspended) {
            return response()->json(['message' => __('auth.account_suspended')], 401);
        }

        if ($user !== null && $user->status === UserStatus::Pending) {
            return response()->json(['message' => __('auth.account_pending')], 401);
        }

        return $next($request);
    }
}
