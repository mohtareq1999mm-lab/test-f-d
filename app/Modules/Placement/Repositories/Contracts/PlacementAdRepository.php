<?php

namespace App\Modules\Placement\Repositories\Contracts;

use App\Modules\Ads\Models\Ad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The ads Placement asks about: which ones a package may put on the home page,
 * and which ones may sit under a similar ad. The ad belongs to Ads; the
 * question belongs to Placement, so the query lives here.
 */
interface PlacementAdRepository
{
    /**
     * A live paid ad under a subscription whose package allows home ads.
     */
    public function homeCandidates(): Builder;

    /**
     * The same list, ready for the Admin's screen, newest first.
     *
     * @return Collection<int, Ad>
     */
    public function homeAds(): Collection;

    /**
     * Ids that may appear under a similar ad in this category, newest first.
     *
     * @return array<int, int>
     */
    public function relatedCandidates(int $categoryId): array;

    /**
     * The ads of this list that still exist and may be shown, with what a card
     * needs.
     *
     * @param  array<int, int>  $adIds
     * @return Collection<int, Ad>
     */
    public function visibleWithContent(array $adIds): Collection;

    /**
     * Whether a visitor may see this ad right now.
     */
    public function isVisible(int $adId): bool;
}
