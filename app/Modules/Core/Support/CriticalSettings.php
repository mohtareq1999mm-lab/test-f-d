<?php

namespace App\Modules\Core\Support;

use RuntimeException;

/**
 * The settings the platform cannot run without. A missing one stops startup
 * with a message that names it, instead of failing later inside a request.
 */
class CriticalSettings
{
    /** @var array<int, string> */
    public const REQUIRED = [
        'app.key',
        'app.url',
        'database.default',
        'jwt.secret',
        'core.timezone',
    ];

    /**
     * @return array<int, string>
     */
    public function missing(): array
    {
        $missing = [];

        foreach (self::REQUIRED as $key) {
            $value = config($key);

            if ($value === null || $value === '') {
                $missing[] = $key;
            }
        }

        return $missing;
    }

    public function assert(): void
    {
        $missing = $this->missing();

        if ($missing === []) {
            return;
        }

        throw new RuntimeException(
            'The application cannot start: missing settings: '.implode(', ', $missing)
            .'. Set them in the environment (see .env.example).'
        );
    }
}
