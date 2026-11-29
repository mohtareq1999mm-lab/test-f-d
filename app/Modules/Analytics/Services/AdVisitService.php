<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Analytics\Models\AdVisit;
use App\Modules\Core\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * A visitor counts once per ad over all time: the first visit writes the row,
 * every later visit only moves the counter. The owner's own visits and known
 * bots never write a row at all.
 */
class AdVisitService
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|headless|phantom|curl|wget|python-requests|go-http-client|monitoring/i';

    public function record(Ad $ad, ?User $user, ?string $token, ?string $userAgent): ?AdVisit
    {
        if ($user !== null && (int) $ad->user_id === (int) $user->getKey()) {
            return null;
        }

        if ($this->isBot($userAgent)) {
            return null;
        }

        $key = $this->key($user, $token);

        if ($key === null) {
            return null;
        }

        $visit = AdVisit::query()
            ->where('ad_id', $ad->getKey())
            ->where('visitor_key', $key)
            ->first();

        if ($visit !== null) {
            $visit->forceFill([
                'views' => $visit->views + 1,
                'last_seen_at' => now(),
            ])->save();

            return $visit;
        }

        try {
            return AdVisit::create([
                'ad_id' => $ad->getKey(),
                'user_id' => $user?->getKey(),
                'visitor_key' => $key,
                'views' => 1,
                'first_seen_at' => now(),
                'last_seen_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two requests from the same new visitor at once: the other one
            // wrote the row, so this one only counts as a view.
            return AdVisit::query()
                ->where('ad_id', $ad->getKey())
                ->where('visitor_key', $key)
                ->first();
        }
    }

    public function isBot(?string $userAgent): bool
    {
        return $userAgent !== null && $userAgent !== '' && preg_match(self::BOT_PATTERN, $userAgent) === 1;
    }

    private function key(?User $user, ?string $token): ?string
    {
        if ($user !== null) {
            return 'u:'.$user->getKey();
        }

        $token = trim((string) $token);

        if ($token === '') {
            return null;
        }

        return 't:'.substr($token, 0, 64);
    }
}
