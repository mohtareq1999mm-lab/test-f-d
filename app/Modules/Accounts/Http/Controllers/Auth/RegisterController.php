<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Auth\RegisterRequest;
use App\Modules\Accounts\Http\Requests\Auth\ResendVerificationCodeRequest;
use App\Modules\Accounts\Http\Requests\Auth\VerifyEmailRequest;
use App\Modules\Accounts\Http\Resources\UserResource;
use App\Modules\Accounts\Jobs\GrantFreeOnRegistration;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Accounts\Services\VerificationCodeService;
use App\Modules\Core\Domain\Enums\UserStatus;
use App\Modules\Core\Domain\Enums\VerificationPurpose;
use App\Modules\Core\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function __construct(
        private readonly VerificationCodeService $codes,
        private readonly UserRepository $users,
    ) {}

    public function store(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(fn (): User => $this->users->create([
            'email' => $request->string('email')->toString(),
            'mobile' => $request->string('mobile')->toString(),
            'password' => $request->string('password')->toString(),
            'area' => $request->string('area')->toString(),
            'status' => UserStatus::Pending,
            'locale' => app()->getLocale(),
            'terms_version' => $request->string('terms_version')->toString(),
            'terms_accepted_at' => now(),
        ]));

        // Free places that are switched on reach the new account without
        // holding up the signup.
        GrantFreeOnRegistration::dispatch($user->getKey());

        $this->codes->issue($user, VerificationPurpose::EmailVerification, $request->ip());

        return response()->json([
            'data' => new UserResource($user),
            'message' => __('auth.registered'),
        ], 201);
    }

    public function verify(VerifyEmailRequest $request): JsonResponse
    {
        $user = $this->pendingUser($request->string('email')->toString());

        $this->codes->verify($user, VerificationPurpose::EmailVerification, $request->string('code')->toString());

        $user->forceFill([
            'status' => UserStatus::Active,
            'email_verified_at' => now(),
        ])->save();

        return response()->json([
            'data' => new UserResource($user->refresh()),
            'message' => __('auth.verified'),
        ]);
    }

    public function resend(ResendVerificationCodeRequest $request): JsonResponse
    {
        $user = $this->pendingUser($request->string('email')->toString());

        $this->codes->issue($user, VerificationPurpose::EmailVerification, $request->ip());

        return response()->json(['message' => __('auth.code_resent')]);
    }

    private function pendingUser(string $email): User
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('auth.account_not_found')]);
        }

        if ($user->isActive()) {
            throw ValidationException::withMessages(['email' => __('auth.already_verified')]);
        }

        return $user;
    }
}
