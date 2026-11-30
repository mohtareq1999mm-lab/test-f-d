<?php

namespace App\Modules\Placement\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Placement\Actions\PlaceHomePlacement;
use App\Modules\Placement\Actions\RemoveHomePlacement;
use App\Modules\Placement\Actions\UpdateHomePlacement;
use App\Modules\Placement\Models\HomePlacement;
use App\Modules\Placement\Repositories\Contracts\HomePlacementRepository;
use App\Modules\Placement\Repositories\Contracts\PlacementAdRepository;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The paid ads on the home page. A package says how many of its ads may be
 * there; a placement runs from an hour to an hour and ends with the
 * subscription that carried it, unless the Admin placed it as an override.
 */
class HomePlacements
{
    public function __construct(
        private readonly PlacementAdRepository $ads,
        private readonly HomePlacementRepository $repository,
        private readonly PlaceHomePlacement $placeAd,
        private readonly UpdateHomePlacement $updatePlacement,
        private readonly RemoveHomePlacement $removePlacement,
    ) {}

    /**
     * @return Builder<Ad>
     */
    public function eligibleQuery(): Builder
    {
        return $this->ads->homeCandidates();
    }

    /**
     * The ads the Admin may place from a package: live, paid, and under a
     * subscription whose package still has room on the home page.
     *
     * @return Collection<int, Ad>
     */
    public function eligible(): Collection
    {
        return $this->ads->homeAds()
            ->filter(fn (Ad $ad) => $ad->subscription !== null && $this->hasRoom($ad->subscription))
            ->values();
    }

    public function hasRoom(Subscription $subscription): bool
    {
        $limit = (int) ($subscription->package?->home_ads_count ?? 0);

        if ($limit <= 0) {
            return false;
        }

        return $this->repository->countActiveForSubscription((int) $subscription->getKey()) < $limit;
    }

    public function place(Ad $ad, CarbonInterface $startsAt, CarbonInterface $endsAt, User $admin, bool $override = false): HomePlacement
    {
        return $this->placeAd->execute($ad, $startsAt, $endsAt, $admin, $override);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(HomePlacement $placement, array $data, User $admin): HomePlacement
    {
        return $this->updatePlacement->execute($placement, $data, $admin);
    }

    public function remove(HomePlacement $placement, User $admin): void
    {
        $this->removePlacement->execute($placement, $admin);
    }

    /**
     * What the slider shows now, in the order the Admin set: newest first until
     * he drags one above another.
     *
     * @return Collection<int, HomePlacement>
     */
    public function slider(): Collection
    {
        return $this->repository->slider()
            ->filter(fn (HomePlacement $placement) => $placement->ad !== null && $placement->isShowing())
            ->values();
    }
}
