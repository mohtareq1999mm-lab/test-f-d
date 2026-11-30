<?php

namespace App\Modules\Accounts\Repositories\Eloquent;

use App\Modules\Accounts\Repositories\Contracts\RefreshTokenRepository;
use App\Modules\Core\Models\RefreshToken;

class EloquentRefreshTokenRepository implements RefreshTokenRepository
{
    public function findByHash(string $hash): ?RefreshToken
    {
        return RefreshToken::query()
            ->where('token_hash', $hash)
            ->first();
    }

    public function create(array $attributes): RefreshToken
    {
        return RefreshToken::create($attributes);
    }

    public function revokeByHash(string $hash): void
    {
        RefreshToken::query()
            ->where('token_hash', $hash)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function revokeSession(string $sessionId): void
    {
        RefreshToken::query()
            ->where('session_id', $sessionId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }

    public function revokeAllForUser(int|string $userId): void
    {
        RefreshToken::query()
            ->where('user_id', $userId)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);
    }
}
