<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Domain\Exceptions\Auth\AccountNotActiveException;
use App\Modules\Accounts\Domain\Exceptions\Auth\InvalidCredentialsException;
use App\Modules\Accounts\Http\Requests\Auth\LoginRequest;
use App\Modules\Accounts\Repositories\Contracts\UserRepository;
use App\Modules\Accounts\Services\TokenService;
use App\Modules\Core\Domain\Enums\UserStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    use RespondsWithSession;

    public function __construct(
        private readonly TokenService $tokens,
        private readonly UserRepository $users,
    ) {}

    public function store(LoginRequest $request): JsonResponse
    {
        $identifier = $request->string('identifier')->toString();

        $user = $this->users->findByColumn(filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'mobile', $identifier);

        $password = $request->string('password')->toString();

        if ($user === null || $user->password === null || ! Hash::check($password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        if ($user->status === UserStatus::Pending) {
            throw new AccountNotActiveException('auth.account_pending');
        }

        if ($user->status === UserStatus::Suspended) {
            throw new AccountNotActiveException('auth.account_suspended');
        }

        $tokens = $this->tokens->startSession($user, $request);

        $user->forceFill(['last_login_at' => now()])->save();

        return $this->sessionResponse($tokens, $user);
    }
}
