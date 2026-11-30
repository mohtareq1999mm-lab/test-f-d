<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Domain\Exceptions\Auth\InvalidRefreshTokenException;
use App\Modules\Accounts\Support\SessionTokens;
use App\Modules\Core\Models\RefreshToken;
use App\Modules\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Owns the two halves of a session: a fifteen minute access JWT and a thirty
 * day refresh token that is rotated on every use. Rotating leaves the old row
 * behind as a tripwire: if an old refresh token is ever presented again, the
 * whole session family is revoked.
 */
class TokenService
{
    public function startSession(User $user, Request $request): SessionTokens
    {
        return $this->issue($user, $request, (string) Str::uuid());
    }

    public function rotate(string $plainRefreshToken, Request $request): SessionTokens
    {
        $record = RefreshToken::query()
            ->where('token_hash', $this->hash($plainRefreshToken))
            ->first();

        if ($record === null) {
            throw new InvalidRefreshTokenException;
        }

        if ($record->revoked_at !== null) {
            // The token was already rotated or revoked: treat the replay as a
            // stolen token and end every session in the same family.
            $this->revokeFamily($record->session_id);

            throw new InvalidRefreshTokenException;
        }

        if ($record->expires_at->isPast() || ! $record->user->isActive()) {
            $record->forceFill(['revoked_at' => now()])->save();

            throw new InvalidRefreshTokenException;
        }

        $tokens = $this->issue($record->user, $request, $record->session_id);

        $record->forceFill(['revoked_at' => now()])->save();

        return $tokens;
    }

    public function endSession(string $plainRefreshToken): void
    {
        RefreshToken::query()
            ->where('token_hash', $this->hash($plainRefreshToken))
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    /**
     * Sign the account out everywhere: refresh tokens are revoked and the
     * token version is raised so access tokens stop being accepted at once.
     */
    public function revokeEverySession(User $user): void
    {
        RefreshToken::query()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $user->increment('token_version');
    }

    private function issue(User $user, Request $request, string $sessionId): SessionTokens
    {
        $accessToken = (string) auth('api')->login($user);
        $plain = Str::random(64);
        $expiresAt = now()->addDays((int) config('accounts.auth.refresh_token_ttl_days'));

        RefreshToken::create([
            'user_id' => $user->id,
            'session_id' => $sessionId,
            'token_hash' => $this->hash($plain),
            'expires_at' => $expiresAt,
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'ip' => $request->ip(),
        ]);

        return new SessionTokens(
            accessToken: $accessToken,
            expiresInSeconds: (int) config('accounts.auth.access_token_ttl_minutes') * 60,
            refreshToken: $plain,
            refreshExpiresAt: $expiresAt,
        );
    }

    private function revokeFamily(string $sessionId): void
    {
        RefreshToken::query()
            ->where('session_id', $sessionId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    private function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
