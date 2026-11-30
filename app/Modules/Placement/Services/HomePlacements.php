<?php

namespace App\Modules\Placement\Services;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Placement\Models\HomePlacement;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * The paid ads on the home page. A package says how many of its ads may be
 * there; a placement runs from an hour to an hour and ends with the
 * subscription that carried it, unless the Admin placed it as an override.
 */
class HomePlacements
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return Builder<Ad>
     */
    public function eligibleQuery(): Builder
    {
        return Ad::query()
            ->visible()
            ->whereNotNull('subscription_id')
            ->where('funding_source', AdFunding::Package)
            ->whereHas('subscription', fn (Builder $query) => $query->where('status', SubscriptionStatus::Active))
            ->whereHas('subscription.package', fn (Builder $query) => $query->where('home_ads_count', '>', 0));
    }

    /**
     * The ads the Admin may place from a package: live, paid, and under a
     * subscription whose package still has room on the home page.
     *
     * @return Collection<int, Ad>
     */
    public function eligible(): Collection
    {
        return $this->eligibleQuery()
            ->with(['approvedContent', 'subscription.package'])
            ->orderByDesc('published_at')
            ->get()
            ->filter(fn (Ad $ad) => $ad->subscription !== null && $this->hasRoom($ad->subscription))
            ->values();
    }

    public function hasRoom(Subscription $subscription): bool
    {
        $limit = (int) ($subscription->package?->home_ads_count ?? 0);

        if ($limit <= 0) {
            return false;
        }

        $used = HomePlacement::query()
            ->where('subscription_id', $subscription->getKey())
            ->where('is_override', false)
            ->where('ends_at', '>', now())
            ->count();

        return $used < $limit;
    }

    public function place(Ad $ad, CarbonInterface $startsAt, CarbonInterface $endsAt, User $admin, bool $override = false): HomePlacement
    {
        $startsAt = $startsAt->copy()->startOfHour();
        $endsAt = $endsAt->copy()->startOfHour();

        if ($endsAt->lessThanOrEqualTo($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => __('home.end_after_start')]);
        }

        if ($override) {
            // An override can promote any ad, but only one a visitor may see.
            if (! Ad::query()->visible()->whereKey($ad->getKey())->exists()) {
                throw ValidationException::withMessages(['ad_id' => __('home.not_live')]);
            }
        }

        if (! $override) {
            $subscription = $ad->subscription;

            if ($ad->funding_source !== AdFunding::Package || $subscription === null || ! $subscription->isRunning()) {
                throw ValidationException::withMessages(['ad_id' => __('home.not_eligible')]);
            }

            if (! $this->hasRoom($subscription)) {
                throw ValidationException::withMessages(['ad_id' => __('home.no_room')]);
            }
        }

        $placement = HomePlacement::query()->create([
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
     * @param  array<string, mixed>  $data
     */
    public function update(HomePlacement $placement, array $data, User $admin): HomePlacement
    {
        $old = [
            'starts_at' => $placement->starts_at->toIso8601String(),
            'ends_at' => $placement->ends_at->toIso8601String(),
            'position' => $placement->position,
        ];

        if (array_key_exists('starts_at', $data)) {
            $placement->starts_at = $data['starts_at']->copy()->startOfHour();
        }

        if (array_key_exists('ends_at', $data)) {
            $placement->ends_at = $data['ends_at']->copy()->startOfHour();
        }

        if ($placement->ends_at->lessThanOrEqualTo($placement->starts_at)) {
            throw ValidationException::withMessages(['ends_at' => __('home.end_after_start')]);
        }

        if (array_key_exists('position', $data)) {
            $placement->position = (int) $data['position'];
        }

        $placement->save();

        $this->audit->record('home.placement_updated', $placement, $old, [
            'starts_at' => $placement->starts_at->toIso8601String(),
            'ends_at' => $placement->ends_at->toIso8601String(),
            'position' => $placement->position,
        ], $admin);

        return $placement->refresh();
    }

    public function remove(HomePlacement $placement, User $admin): void
    {
        $old = ['ad_id' => $placement->ad_id, 'ends_at' => $placement->ends_at->toIso8601String()];

        $placement->delete();

        $this->audit->record('home.placement_removed', $placement, $old, [], $admin);
    }

    /**
     * What the slider shows now, in the order the Admin set: newest first until
     * he drags one above another.
     *
     * @return Collection<int, HomePlacement>
     */
    public function slider(): Collection
    {
        return HomePlacement::query()
            ->running()
            ->with(['ad.approvedContent', 'ad.location', 'subscription'])
            // A placement the Admin dragged has a position and comes first in
            // that order; the rest stay newest first.
            ->orderByRaw('case when position = 0 then 1 else 0 end')
            ->orderBy('position')
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (HomePlacement $placement) => $placement->ad !== null && $placement->isShowing())
            ->values();
    }
}
