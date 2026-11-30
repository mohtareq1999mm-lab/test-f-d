<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Auth\ForgotPasswordRequest;
use App\Modules\Accounts\Http\Requests\Auth\ResetPasswordRequest;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Accounts\Services\TokenService;
use App\Modules\Accounts\Services\VerificationCodeService;
use App\Modules\Core\Domain\Enums\VerificationPurpose;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    public function __construct(
        private readonly VerificationCodeService $codes,
        private readonly TokenService $tokens,
        private readonly UserRepository $users,
    ) {}

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $user = $this->users->findByEmail($request->string('email')->toString());

        // The answer is the same whether or not the address is registered, so
        // the endpoint cannot be used to find out who has an account.
        if ($user !== null && $user->isActive()) {
            $this->codes->issue($user, VerificationPurpose::PasswordReset, $request->ip());
        }

        return response()->json(['message' => __('auth.password_reset_sent')]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $user = $this->users->findByEmail($request->string('email')->toString());

        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('auth.account_not_found')]);
        }

        $this->codes->verify($user, VerificationPurpose::PasswordReset, $request->string('code')->toString());

        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        $this->tokens->revokeEverySession($user);

        return response()->json(['message' => __('auth.password_reset')]);
    }
}
