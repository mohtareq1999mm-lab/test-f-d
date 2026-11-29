<?php

namespace App\Modules\Core\Support;

use Monolog\LogRecord;

/**
 * Logs are read by people and copied into tickets, so passwords, codes, tokens
 * and proof files must never reach them. The key names decide what is dropped.
 */
class RedactSecrets
{
    /** @var array<int, string> */
    private const KEYS = [
        'password', 'password_confirmation', 'code', 'otp', 'token',
        'authorization', 'secret', 'api_key', 'proof', 'cookie',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return new LogRecord(
            $record->datetime,
            $record->channel,
            $record->level,
            $record->message,
            $this->clean($record->context),
            $this->clean($record->extra),
            $record->formatted,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSecret($key)) {
                $data[$key] = '[redacted]';

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->clean($value);
            }
        }

        return $data;
    }

    private function isSecret(string $key): bool
    {
        $key = strtolower($key);

        foreach (self::KEYS as $secret) {
            if (str_contains($key, $secret)) {
                return true;
            }
        }

        return false;
    }
}
