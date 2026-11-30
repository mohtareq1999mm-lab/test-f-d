<?php

namespace App\Modules\Accounts\Domain\Exceptions\Auth;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Base class for the code-related failures that are part of normal use, so the
 * API can answer with a translated message and the right status code.
 */
abstract class VerificationException extends RuntimeException
{
    public function __construct(protected string $translationKey, protected int $status = 422)
    {
        parent::__construct(__($translationKey));
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => __($this->translationKey),
            'error' => class_basename($this),
        ], $this->status);
    }
}
