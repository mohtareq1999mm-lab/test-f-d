<?php

namespace App\Modules\Placement\Repositories\Eloquent;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Placement\Models\AdQueueEntry;
use App\Modules\Placement\Repositories\Contracts\CategoryQueueRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentCategoryQueueRepository implements CategoryQueueRepository
{
    public function eligible(): Builder
    {
        return Ad::query()
            ->visible()
            ->whereNotNull('category_id')
            ->whereNotNull('subscription_id')
            ->where('funding_source', AdFunding::Package)
            ->whereHas('subscription', fn (Builder $query) => $query->where('status', SubscriptionStatus::Active))
            ->whereHas('subscription.package', fn (Builder $query) => $query->where('top_of_category', true));
    }

    public function staleEntries(array $eligibleAdIds): Collection
    {
        return AdQueueEntry::query()
            ->when($eligibleAdIds === [], fn (Builder $query) => $query, fn (Builder $query) => $query->whereNotIn('ad_id', $eligibleAdIds))
            ->get();
    }

    public function queuedAdIds(): array
    {
        return AdQueueEntry::query()->pluck('ad_id')->all();
    }

    public function newcomers(array $eligibleAdIds, array $queuedAdIds): Collection
    {
        return Ad::query()
            ->whereIn('id', $eligibleAdIds === [] ? [0] : $eligibleAdIds)
            ->when($queuedAdIds !== [], fn (Builder $query) => $query->whereNotIn('id', $queuedAdIds))
            ->with('subscription.package')
            // Oldest first, so the newest of a batch ends up at the top of the
            // automatic part: each new ad enters first.
            ->orderBy('published_at')
            ->orderBy('id')
            ->get();
    }

    public function visibleIdsAmong(array $adIds): array
    {
        return Ad::query()->visible()->whereIn('id', $adIds)->pluck('id')->all();
    }

    public function categoryIds(): array
    {
        return AdQueueEntry::query()->distinct()->pluck('category_id')->all();
    }

    public function orderedForCategory(int $categoryId): Collection
    {
        return AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->get();
    }

    public function entriesWithAd(int $categoryId): Collection
    {
        return AdQueueEntry::query()
            ->where('category_id', $categoryId)
            ->ordered()
            ->with(['ad.approvedContent'])
            ->get();
    }

    public function arrangedMaxPosition(int $categoryId): int
    {
        return (int) AdQueueEntry::query()
            ->where('category_id', $categoryId)
            ->where('arranged', true)
            ->max('position');
    }

    public function shiftFrom(int $categoryId, int $position): void
    {
        AdQueueEntry::query()
            ->where('category_id', $categoryId)
            ->where('position', '>=', $position)
            ->increment('position');
    }

    public function createEntry(array $attributes): AdQueueEntry
    {
        return AdQueueEntry::query()->create($attributes);
    }

    public function maxPosition(int $categoryId): int
    {
        return (int) AdQueueEntry::query()->where('category_id', $categoryId)->max('position');
    }

    public function head(int $categoryId): ?AdQueueEntry
    {
        return AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->first();
    }

    public function setQueueRank(int $adId, ?int $rank): void
    {
        Ad::query()->whereKey($adId)->update(['queue_rank' => $rank]);
    }

    public function clearQueueRanksExcept(int $categoryId, array $keptAdIds): void
    {
        Ad::query()
            ->where('category_id', $categoryId)
            ->when($keptAdIds !== [], fn (Builder $query) => $query->whereNotIn('id', $keptAdIds))
            ->update(['queue_rank' => null]);
    }
}
