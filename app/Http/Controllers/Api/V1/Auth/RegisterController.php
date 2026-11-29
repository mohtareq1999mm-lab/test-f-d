<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendVerificationCodeRequest;
use App\Http\Requests\Auth\VerifyEmailRequest;
use App\Http\Resources\UserResource;
use App\Jobs\GrantFreeOnRegistration;
use App\Modules\Core\Enums\UserStatus;
use App\Modules\Core\Enums\VerificationPurpose;
use App\Modules\Core\Models\User;
use App\Services\Auth\VerificationCodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function __construct(private readonly VerificationCodeService $codes) {}

    public function store(RegisterRequest $request): JsonResponse
    {
        $user = DB::transaction(fn (): User => User::create([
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
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            throw ValidationException::withMessages(['email' => __('auth.account_not_found')]);
        }

        if ($user->isActive()) {
            throw ValidationException::withMessages(['email' => __('auth.already_verified')]);
        }

        return $user;
    }
}
