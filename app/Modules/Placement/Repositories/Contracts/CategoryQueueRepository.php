<?php

namespace App\Modules\Placement\Repositories\Contracts;

use App\Modules\Ads\Models\Ad;
use App\Modules\Placement\Models\AdQueueEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The two tables a category's top queue spans: the ads that may be in it, and
 * the entries that give each one its turn. The rules live in the service; this
 * is where the reading and writing happens.
 */
interface CategoryQueueRepository
{
    /**
     * A live paid ad whose package opens the top of the category and whose
     * subscription still runs.
     */
    public function eligible(): Builder;

    /**
     * The entries whose ad is no longer eligible.
     *
     * @param  array<int, int>  $eligibleAdIds
     * @return Collection<int, AdQueueEntry>
     */
    public function staleEntries(array $eligibleAdIds): Collection;

    /**
     * @return array<int, int>
     */
    public function queuedAdIds(): array;

    /**
     * Eligible ads that are not in the queue yet, oldest first.
     *
     * @param  array<int, int>  $eligibleAdIds
     * @param  array<int, int>  $queuedAdIds
     * @return Collection<int, Ad>
     */
    public function newcomers(array $eligibleAdIds, array $queuedAdIds): Collection;

    /**
     * Which of these ads a visitor may still see.
     *
     * @param  array<int, int>  $adIds
     * @return array<int, int>
     */
    public function visibleIdsAmong(array $adIds): array;

    /**
     * Every category that has a queue.
     *
     * @return array<int, int>
     */
    public function categoryIds(): array;

    /**
     * @return Collection<int, AdQueueEntry>
     */
    public function orderedForCategory(int $categoryId): Collection;

    /**
     * The same list with each ad's approved content, for the Admin's screen.
     *
     * @return Collection<int, AdQueueEntry>
     */
    public function entriesWithAd(int $categoryId): Collection;

    /**
     * The last position the Admin arranged by hand.
     */
    public function arrangedMaxPosition(int $categoryId): int;

    /**
     * Make room at a position by pushing everything from there down.
     */
    public function shiftFrom(int $categoryId, int $position): void;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createEntry(array $attributes): AdQueueEntry;

    public function maxPosition(int $categoryId): int;

    public function head(int $categoryId): ?AdQueueEntry;

    /**
     * The ad carries its place in the queue, so a category page orders by one
     * column.
     */
    public function setQueueRank(int $adId, ?int $rank): void;

    /**
     * Ads of this category that left the queue lose their rank.
     *
     * @param  array<int, int>  $keptAdIds
     */
    public function clearQueueRanksExcept(int $categoryId, array $keptAdIds): void;
}
