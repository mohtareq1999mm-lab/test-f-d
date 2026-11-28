<?php

namespace App\Services\Ads;

use App\Enums\AdFunding;
use App\Enums\AdStatus;
use App\Models\Ad;
use App\Models\Package;
use App\Models\PackageSlot;
use App\Models\User;
use App\Services\Settings\SettingService;
use App\Support\Time\BusinessClock;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * The free allowance: a number of ads per month, counted from the day the
 * account was created, and each free ad runs for a fixed number of days from
 * the moment the Admin approves it.
 *
 * The place an ad takes is written on the ad itself (`free_cycle_started_on`),
 * so an ad that expired in one month does not hand its place back inside that
 * same month, and a rejected ad returns its place straight away.
 */
class FreeAllowance
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly BusinessClock $clock,
    ) {}

    /**
     * The free package: one row with a price of zero that the Admin edits like
     * any other package. The settings below are only a fallback for a database
     * that has no free package yet.
     */
    public function freePackage(): ?Package
    {
        return Package::query()->where('is_free', true)->first();
    }

    public function quota(): int
    {
        return $this->freePackage()?->ads_count
            ?? (int) $this->settings->get('packages.free_ad_quota', 5);
    }

    public function durationDays(): int
    {
        return $this->freePackage()?->period_days
            ?? (int) $this->settings->get('packages.free_ad_days', 30);
    }

    /**
     * The free package slot a free ad is built on. The place it takes decides
     * the slot, so a package whose slots carry different media limits still
     * gives each free ad its own limits.
     */
    public function nextSlot(User $user, ?CarbonInterface $at = null): ?PackageSlot
    {
        $package = $this->freePackage();

        if ($package === null) {
            return null;
        }

        $slots = $package->slots()->orderBy('position')->get();

        if ($slots->isEmpty()) {
            return null;
        }

        $position = $this->used($user, $at) + 1;

        return $slots->firstWhere('position', $position) ?? $slots->last();
    }

    public function renewsMonthly(): bool
    {
        return (bool) $this->settings->get('packages.free_ads_renew_monthly', true);
    }

    /**
     * The first day of the cycle the given moment falls in: the monthly
     * anniversary of the account's creation, in the business timezone.
     */
    public function cycleStart(User $user, ?CarbonInterface $at = null): CarbonImmutable
    {
        $registered = $this->clock->businessNow($user->created_at)->startOfDay();
        $now = $this->clock->businessNow($at);

        $start = $registered;

        while ($start->addMonthNoOverflow()->lessThanOrEqualTo($now)) {
            $start = $start->addMonthNoOverflow();
        }

        return $start;
    }

    /**
     * Places already taken in the current cycle. A deleted ad keeps its place;
     * a rejected ad gives it back.
     */
    public function used(User $user, ?CarbonInterface $at = null): int
    {
        return Ad::query()
            ->withTrashed()
            ->where('user_id', $user->getKey())
            ->where('funding_source', AdFunding::Free)
            ->whereDate('free_cycle_started_on', $this->cycleStart($user, $at)->toDateString())
            ->where('status', '!=', AdStatus::Rejected)
            ->count();
    }

    public function remaining(User $user, ?CarbonInterface $at = null): int
    {
        return max(0, $this->quota() - $this->used($user, $at));
    }

    public function canTake(User $user, ?CarbonInterface $at = null): bool
    {
        return $this->renewsMonthly() ? $this->remaining($user, $at) > 0 : $this->used($user) < $this->quota();
    }

    /**
     * Writes the place on the ad. Called when the ad is created and again when a
     * free ad is sent again in a later cycle.
     */
    public function take(Ad $ad, ?CarbonInterface $at = null): void
    {
        $ad->forceFill([
            'free_cycle_started_on' => $this->cycleStart($ad->user, $at)->toDateString(),
        ])->save();
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user, ?CarbonInterface $at = null): array
    {
        $start = $this->cycleStart($user, $at);

        return [
            'quota' => $this->quota(),
            'used' => $this->used($user, $at),
            'remaining' => $this->remaining($user, $at),
            'cycle_started_on' => $start->toDateString(),
            'cycle_ends_on' => $start->addMonthNoOverflow()->subDay()->toDateString(),
            'duration_days' => $this->durationDays(),
            'renews_monthly' => $this->renewsMonthly(),
        ];
    }
}
