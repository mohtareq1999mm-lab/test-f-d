<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class InvalidRefreshTokenException extends RuntimeException
{
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => __('auth.session_ended'),
            'error' => class_basename($this),
        ], 401);
    }
}
