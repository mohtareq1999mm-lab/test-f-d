<?php

namespace App\Modules\Placement\Actions;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Models\HomePlacement;
use App\Modules\Placement\Repositories\Contracts\HomePlacementRepository;
use App\Modules\Placement\Repositories\Contracts\PlacementAdRepository;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

/**
 * Putting an ad on the home page. A package placement needs a running
 * subscription with room left; an override may promote any ad a visitor can see
 * and does not count against the package.
 */
class PlaceHomePlacement
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly PlacementAdRepository $ads,
        private readonly HomePlacementRepository $repository,
    ) {}

    public function execute(Ad $ad, CarbonInterface $startsAt, CarbonInterface $endsAt, User $admin, bool $override = false): HomePlacement
    {
        $startsAt = $startsAt->copy()->startOfHour();
        $endsAt = $endsAt->copy()->startOfHour();

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => __('home.end_after_start')]);
        }

        if ($override) {
            // An override can promote any ad, but only one a visitor may see.
            if (! $this->ads->isVisible((int) $ad->getKey())) {
                throw ValidationException::withMessages(['ad_id' => __('home.not_live')]);
            }
        }

        if (! $override) {
            $subscription = $ad->subscription;

            if ($ad->funding_source !== AdFunding::Package || $subscription === null || ! $subscription->isRunning()) {
                throw ValidationException::withMessages(['ad_id' => __('home.not_eligible')]);
            }

            if (! $this->hasRoom($ad)) {
                throw ValidationException::withMessages(['ad_id' => __('home.no_room')]);
            }
        }

        $placement = $this->repository->create([
            'ad_id' => $ad->getKey(),
            'subscription_id' => $override ? null : $ad->subscription_id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'position' => 0,
            'is_override' => $override,
            'created_by' => $admin->getKey(),
        ]);

        $this->audit->record($override ? 'home.override_placed' : 'home.placement_placed', $placement, [], [
            'ad_id' => $ad->getKey(),
            'starts_at' => $startsAt->toIso8601String(),
            'ends_at' => $endsAt->toIso8601String(),
            'is_override' => $override,
        ], $admin);

        return $placement->refresh();
    }

    /**
     * Whether the ad's subscription still has room on the home page.
     */
    private function hasRoom(Ad $ad): bool
    {
        $subscription = $ad->subscription;
        $limit = (int) ($subscription?->package?->home_ads_count ?? 0);

        if ($subscription === null || $limit <= 0) {
            return false;
        }

        return $this->repository->countActiveForSubscription((int) $subscription->getKey()) < $limit;
    }
}
