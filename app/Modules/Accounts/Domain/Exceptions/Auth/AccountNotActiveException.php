<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class AccountNotActiveException extends RuntimeException
{
    public function __construct(private readonly string $translationKey)
    {
        parent::__construct(__($translationKey));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => __($this->translationKey),
            'error' => class_basename($this),
        ], 403);
    }
}
