<?php

namespace App\Modules\Core\Support;

/**
 * Which store leads, and which queue connections are tried in order. A platform
 * with a Redis server leads with Redis and falls back to the database; one
 * without a server starts on the database instead of failing every call first.
 */
final class CachePlan
{
    public static function primary(?string $redisHost): string
    {
        return $redisHost === null || trim($redisHost) === '' ? 'database' : 'redis';
    }

    /**
     * @return array<int, string>
     */
    public static function queueConnections(?string $redisHost): array
    {
        return self::primary($redisHost) === 'redis'
            ? ['redis', 'database']
            : ['database'];
    }
}
