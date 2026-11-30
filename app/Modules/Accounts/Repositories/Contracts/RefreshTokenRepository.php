<?php

namespace App\Modules\Accounts\Repositories\Contracts;

use App\Modules\Core\Models\RefreshToken;

interface RefreshTokenRepository
{
    public function findByHash(string $hash): ?RefreshToken;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): RefreshToken;

    /**
     * Revoke the token with this hash if it is still active.
     */
    public function revokeByHash(string $hash): void;

    /**
     * Revoke every active token of one session family.
     */
    public function revokeSession(string $sessionId): void;

    /**
     * Revoke every active token of one user.
     */
    public function revokeAllForUser(int|string $userId): void;
}
