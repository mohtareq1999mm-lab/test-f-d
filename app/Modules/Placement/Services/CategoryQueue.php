<?php

namespace App\Modules\Placement\Services;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Placement\Actions\JoinCategoryQueue;
use App\Modules\Placement\Actions\MoveQueueEntry;
use App\Modules\Placement\Actions\PinAd;
use App\Modules\Placement\Actions\RenumberQueue;
use App\Modules\Placement\Actions\RotateCategoryQueues;
use App\Modules\Placement\Actions\SetQueueHoldHours;
use App\Modules\Placement\Models\AdQueueEntry;
use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The queue that takes turns at the top of a category. Only a live paid ad whose
 * package allows the top of the category and whose subscription still runs may
 * be in it; a new one enters right after the places the Admin arranged, and the
 * head of the queue holds the first place for the hours set for it.
 *
 * The tables are behind CategoryQueueRepository and each decision is an Action;
 * what stays here is the sync that ties them together.
 */
class CategoryQueue
{
    public function __construct(
        private readonly CategoryQueueRepository $repository,
        private readonly RenumberQueue $renumber,
        private readonly JoinCategoryQueue $joinQueue,
        private readonly RotateCategoryQueues $rotateQueues,
        private readonly MoveQueueEntry $moveEntry,
        private readonly SetQueueHoldHours $setHoldHours,
        private readonly PinAd $pinAd,
    ) {}

    /**
     * @return Builder<Ad>
     */
    public function eligible(): Builder
    {
        return $this->repository->eligible();
    }

    /**
     * The queue as the database says it should be: ads that stopped being
     * eligible leave, eligible ads that are missing enter.
     *
     * @return array{added: int, removed: int}
     */
    public function sync(): array
    {
        $eligibleIds = $this->eligible()->pluck('id')->all();

        $stale = $this->repository->staleEntries($eligibleIds);

        $categories = $stale->pluck('category_id')->unique()->all();

        foreach ($stale as $entry) {
            $this->repository->setQueueRank((int) $entry->ad_id, null);
            $entry->delete();
        }

        $newcomers = $this->repository->newcomers($eligibleIds, $this->repository->queuedAdIds());

        foreach ($newcomers as $ad) {
            $this->joinQueue->execute($ad);
            $categories[] = $ad->category_id;
        }

        foreach (array_unique($categories) as $categoryId) {
            $this->renumber->execute((int) $categoryId);
        }

        return ['added' => $newcomers->count(), 'removed' => $stale->count()];
    }

    /**
     * A new ad enters first among the automatic ads: right after the ones the
     * Admin arranged, and ahead of the ads already waiting their turn.
     */
    public function join(Ad $ad): AdQueueEntry
    {
        return $this->joinQueue->execute($ad);
    }

    /**
     * One turn of the clock: the head of each queue that used up its hours goes
     * to the end and the next ad takes the first place.
     */
    public function rotate(): int
    {
        return $this->rotateQueues->execute();
    }

    /**
     * The Admin sets the order himself: the ad takes the position he dropped it
     * in, and its place counts as arranged from now on.
     */
    public function move(AdQueueEntry $entry, int $position): AdQueueEntry
    {
        return $this->moveEntry->execute($entry, $position);
    }

    public function setHoldHours(AdQueueEntry $entry, int $hours): AdQueueEntry
    {
        return $this->setHoldHours->execute($entry, $hours);
    }

    public function pin(Ad $ad, bool $pinned, ?User $actor = null): Ad
    {
        return $this->pinAd->execute($ad, $pinned, $actor);
    }

    public function headFor(int $categoryId): ?AdQueueEntry
    {
        return $this->repository->head($categoryId);
    }

    public function entriesFor(int $categoryId): Collection
    {
        return $this->repository->entriesWithAd($categoryId);
    }
}
