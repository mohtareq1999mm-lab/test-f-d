<?php

namespace App\Modules\Accounts\Support;

use Carbon\CarbonInterface;

/**
 * The pair handed to a client when a session starts or is refreshed. The
 * refresh token is the only value that is also written into the secure cookie.
 */
final readonly class SessionTokens
{
    public function __construct(
        public string $accessToken,
        public int $expiresInSeconds,
        public string $refreshToken,
        public CarbonInterface $refreshExpiresAt,
    ) {}
}
