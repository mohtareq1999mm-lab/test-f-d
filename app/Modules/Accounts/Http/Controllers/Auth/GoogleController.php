<?php

namespace App\Modules\Accounts\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Http\Requests\Auth\GoogleSignInRequest;
use App\Modules\Accounts\Services\GoogleAuthService;
use App\Modules\Accounts\Services\GoogleTokenVerifier;
use App\Modules\Accounts\Services\TokenService;
use Illuminate\Http\JsonResponse;

class GoogleController extends Controller
{
    use RespondsWithSession;

    public function __construct(
        private readonly GoogleTokenVerifier $verifier,
        private readonly GoogleAuthService $accounts,
        private readonly TokenService $tokens,
    ) {}

    public function store(GoogleSignInRequest $request): JsonResponse
    {
        $identity = $this->verifier->verify($request->string('id_token')->toString());

        $user = $this->accounts->findOrCreate($identity);

        $tokens = $this->tokens->startSession($user, $request);

        $user->forceFill(['last_login_at' => now()])->save();

        return $this->sessionResponse($tokens, $user);
    }
}
