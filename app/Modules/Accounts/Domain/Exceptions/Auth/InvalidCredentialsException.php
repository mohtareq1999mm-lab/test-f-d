<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class InvalidCredentialsException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('auth.failed'));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => __('auth.failed'),
            'error' => class_basename($this),
        ], 401);
    }
}
