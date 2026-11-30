<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class InvalidGoogleTokenException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('auth.google_token_invalid'));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => __('auth.google_token_invalid'),
            'error' => class_basename($this),
        ], 401);
    }
}
