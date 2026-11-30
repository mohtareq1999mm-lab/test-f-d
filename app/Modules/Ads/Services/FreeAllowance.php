<?php

namespace App\Modules\Ads\Services;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\SettingService;
use App\Modules\Core\Support\BusinessClock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The free ads: a number of places the Admin sets, each with its own media
 * limits, a duration, and where they appear. They are not a package; a package
 * is the paid offer.
 *
 * A user has the free places once they are granted: at registration while the
 * Admin's activate switch is on, or by a renew run. The cycle runs monthly from
 * that day, and the place an ad takes is written on the ad itself
 * (`free_cycle_started_on`), so an ad that expired does not hand its place back
 * inside the same cycle, while a rejected ad returns it straight away.
 */
class FreeAllowance
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly BusinessClock $clock,
    ) {}

    /**
     * @return Collection<int, FreePlace>
     */
    public function places(): Collection
    {
        return FreePlace::query()->orderBy('position')->get();
    }

    public function quota(): int
    {
        return $this->places()->count();
    }

    public function durationDays(): int
    {
        return max(1, (int) $this->settings->get('free.duration_days', 30));
    }

    public function renewsMonthly(): bool
    {
        return (bool) $this->settings->get('free.renews_monthly', true);
    }

    /**
     * Where free ads appear: the placement the Admin gave them.
     *
     * @return array<string, mixed>
     */
    public function placement(): array
    {
        return [
            'home_ads_count' => max(0, (int) $this->settings->get('free.home_ads_count', 0)),
            'top_of_category' => (bool) $this->settings->get('free.top_of_category', false),
            'related_ads' => (bool) $this->settings->get('free.related_ads', false),
        ];
    }

    public function grantsAutomatically(): bool
    {
        return (bool) $this->settings->get('free.auto_grant', false);
    }

    public function granted(User $user): bool
    {
        return $user->free_granted_at !== null && $user->free_cycle_started_on !== null;
    }

    /**
     * The first day of the cycle the given moment falls in. Nothing is granted
     * yet, so there is no cycle.
     */
    public function cycleStart(User $user, ?CarbonInterface $at = null): ?CarbonImmutable
    {
        if (! $this->granted($user)) {
            return null;
        }

        $start = CarbonImmutable::parse($user->free_cycle_started_on->toDateString(), $this->clock->timezone());
        $now = $this->clock->businessNow($at);

        if (! $this->renewsMonthly()) {
            return $start;
        }

        while ($start->addMonthNoOverflow()->lessThanOrEqualTo($now)) {
            $start = $start->addMonthNoOverflow();
        }

        return $start;
    }

    /**
     * Places already taken in the current cycle. A deleted ad gives its place
     * back (a live one cannot be deleted, so it has to be paused first), and so
     * does a rejected ad.
     */
    public function used(User $user, ?CarbonInterface $at = null): int
    {
        $start = $this->cycleStart($user, $at);

        if ($start === null) {
            return 0;
        }

        return Ad::query()
            ->where('user_id', $user->getKey())
            ->where('funding_source', AdFunding::Free)
            ->whereDate('free_cycle_started_on', $start->toDateString())
            ->where('status', '!=', AdStatus::Rejected)
            ->count();
    }

    public function remaining(User $user, ?CarbonInterface $at = null): int
    {
        if (! $this->granted($user)) {
            return 0;
        }

        return max(0, $this->quota() - $this->used($user, $at));
    }

    public function canTake(User $user, ?CarbonInterface $at = null): bool
    {
        return $this->granted($user) && $this->remaining($user, $at) > 0;
    }

    /**
     * Writes the place on the ad. Called when the ad is created and again when a
     * free ad is sent again in a later cycle.
     */
    public function take(Ad $ad, ?CarbonInterface $at = null): void
    {
        $start = $this->cycleStart($ad->user, $at);

        $ad->forceFill([
            'free_cycle_started_on' => $start?->toDateString(),
        ])->save();
    }

    /**
     * The free place an ad is built on. The place it takes decides the row, so
     * a free place with different media limits still gives each ad its own.
     */
    public function nextPlace(User $user, ?CarbonInterface $at = null): ?FreePlace
    {
        $places = $this->places();

        if ($places->isEmpty()) {
            return null;
        }

        $position = $this->used($user, $at) + 1;

        return $places->firstWhere('position', $position) ?? $places->last();
    }

    /**
     * Gives the user the free places, or resets the cycle they are in. Nothing
     * changes when the cycle already started today, so a retried job and a
     * second press the same day are harmless.
     */
    public function grant(User $user, ?CarbonInterface $at = null): bool
    {
        $today = $this->clock->businessDate($at);

        if ($this->granted($user) && $user->free_cycle_started_on?->toDateString() === $today) {
            return false;
        }

        $user->forceFill([
            'free_granted_at' => $user->free_granted_at ?? now(),
            'free_cycle_started_on' => $today,
        ])->save();

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user, ?CarbonInterface $at = null): array
    {
        $start = $this->cycleStart($user, $at);

        return [
            'granted' => $this->granted($user),
            'quota' => $this->granted($user) ? $this->quota() : 0,
            'used' => $this->used($user, $at),
            'remaining' => $this->remaining($user, $at),
            'cycle_started_on' => $start?->toDateString(),
            'cycle_ends_on' => $start?->addMonthNoOverflow()->subDay()->toDateString(),
            'duration_days' => $this->durationDays(),
            'renews_monthly' => $this->renewsMonthly(),
            'placement' => $this->placement(),
        ];
    }
}
