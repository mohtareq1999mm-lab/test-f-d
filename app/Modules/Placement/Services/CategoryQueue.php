<?php

namespace App\Modules\Placement\Services;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\SettingService;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Package;
use App\Modules\Placement\Models\AdQueueEntry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The queue that takes turns at the top of a category. Only a live paid ad whose
 * package allows the top of the category and whose subscription still runs may
 * be in it; a new one enters right after the places the Admin arranged, and the
 * head of the queue holds the first place for the hours set for it.
 */
class CategoryQueue
{
    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return Builder<Ad>
     */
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

    /**
     * The queue as the database says it should be: ads that stopped being
     * eligible leave, eligible ads that are missing enter.
     *
     * @return array{added: int, removed: int}
     */
    public function sync(): array
    {
        $eligibleIds = $this->eligible()->pluck('id')->all();

        $stale = AdQueueEntry::query()
            ->when($eligibleIds === [], fn (Builder $query) => $query, fn (Builder $query) => $query->whereNotIn('ad_id', $eligibleIds))
            ->get();

        $categories = $stale->pluck('category_id')->unique()->all();

        foreach ($stale as $entry) {
            Ad::query()->whereKey($entry->ad_id)->update(['queue_rank' => null]);
            $entry->delete();
        }

        $queued = AdQueueEntry::query()->pluck('ad_id')->all();

        $newcomers = Ad::query()
            ->whereIn('id', $eligibleIds === [] ? [0] : $eligibleIds)
            ->when($queued !== [], fn (Builder $query) => $query->whereNotIn('id', $queued))
            ->with('subscription.package')
            // Oldest first, so the newest of a batch ends up at the top of the
            // automatic part: each new ad enters first.
            ->orderBy('published_at')
            ->orderBy('id')
            ->get();

        foreach ($newcomers as $ad) {
            $this->join($ad);
            $categories[] = $ad->category_id;
        }

        foreach (array_unique($categories) as $categoryId) {
            $this->renumber((int) $categoryId);
        }

        return ['added' => $newcomers->count(), 'removed' => $stale->count()];
    }

    /**
     * A new ad enters first among the automatic ads: right after the ones the
     * Admin arranged, and ahead of the ads already waiting their turn.
     */
    public function join(Ad $ad): AdQueueEntry
    {
        $categoryId = (int) $ad->category_id;

        $arranged = (int) AdQueueEntry::query()
            ->where('category_id', $categoryId)
            ->where('arranged', true)
            ->max('position');

        $position = $arranged + 1;

        AdQueueEntry::query()
            ->where('category_id', $categoryId)
            ->where('position', '>=', $position)
            ->increment('position');

        $entry = AdQueueEntry::query()->create([
            'category_id' => $categoryId,
            'ad_id' => $ad->getKey(),
            'position' => $position,
            'hold_hours' => null,
            'arranged' => false,
        ]);

        $this->renumber($categoryId);

        $this->audit->record('queue.entered', $entry, [], ['ad_id' => $ad->getKey(), 'category_id' => $categoryId]);

        return $entry->refresh();
    }

    /**
     * One turn of the clock: the head of each queue that used up its hours goes
     * to the end and the next ad takes the first place. Running it twice in a
     * row does nothing the second time, because the new head already holds the
     * place until a future hour.
     */
    public function rotate(): int
    {
        $rotated = 0;

        foreach (AdQueueEntry::query()->distinct()->pluck('category_id') as $categoryId) {
            $entries = AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->get();

            $visible = Ad::query()->visible()->whereIn('id', $entries->pluck('ad_id'))->pluck('id')->all();
            $entries = $entries->filter(fn (AdQueueEntry $entry) => in_array($entry->ad_id, $visible, true))->values();

            $head = $entries->first();

            if ($head === null) {
                continue;
            }

            $hours = $this->hoursFor($head);

            if ($head->holds_until === null) {
                $head->forceFill(['holds_until' => now()->addHours($hours)])->save();

                continue;
            }

            if ($head->holds_until->isFuture()) {
                continue;
            }

            $end = (int) AdQueueEntry::query()->where('category_id', $categoryId)->max('position');

            $head->forceFill(['position' => $end + 1, 'holds_until' => null])->save();

            $this->renumber((int) $categoryId);

            $next = AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->first();

            if ($next !== null) {
                $next->forceFill(['holds_until' => now()->addHours($this->hoursFor($next))])->save();
            }

            $rotated++;

            $this->audit->record('queue.rotated', $head, ['position' => $head->position], [
                'category_id' => (int) $categoryId,
                'ad_id' => $head->ad_id,
                'next_ad_id' => $next?->ad_id,
            ]);
        }

        return $rotated;
    }

    /**
     * The Admin sets the order himself: the ad takes the position he dropped it
     * in, and its place counts as arranged from now on.
     */
    public function move(AdQueueEntry $entry, int $position): AdQueueEntry
    {
        $categoryId = (int) $entry->category_id;

        $entries = AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->get()->values();
        $entries = $entries->reject(fn (AdQueueEntry $other) => $other->getKey() === $entry->getKey())->values();

        $position = max(1, min($position, $entries->count() + 1));

        $entries->splice($position - 1, 0, [$entry]);

        $old = ['position' => $entry->position];

        foreach ($entries as $index => $queued) {
            $queued->forceFill([
                'position' => $index + 1,
                'arranged' => $queued->getKey() === $entry->getKey() ? true : $queued->arranged,
            ])->save();
        }

        $this->renumber($categoryId);

        $this->audit->record('queue.reordered', $entry, $old, ['position' => $position]);

        return $entry->refresh();
    }

    public function setHoldHours(AdQueueEntry $entry, int $hours): AdQueueEntry
    {
        $old = ['hold_hours' => $entry->hold_hours];

        $entry->forceFill(['hold_hours' => $hours])->save();

        $this->audit->record('queue.hold_changed', $entry, $old, ['hold_hours' => $hours]);

        return $entry->refresh();
    }

    public function pin(Ad $ad, bool $pinned, ?User $actor = null): Ad
    {
        $old = ['is_pinned' => (bool) $ad->is_pinned];

        $ad->forceFill(['is_pinned' => $pinned])->save();

        $this->audit->record($pinned ? 'ad.pinned' : 'ad.unpinned', $ad, $old, ['is_pinned' => $pinned], $actor);

        return $ad->refresh();
    }

    private function hoursFor(AdQueueEntry $entry): int
    {
        $hours = (int) ($entry->hold_hours ?? $this->settings->get('placement.category_top_hours', 24));

        return max(1, $hours);
    }

    /**
     * Positions are contiguous per category, and the ad carries its place so a
     * category page can order by one column.
     */
    private function renumber(int $categoryId): void
    {
        $entries = AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->get();

        foreach ($entries as $index => $entry) {
            $position = $index + 1;

            if ((int) $entry->position !== $position) {
                $entry->forceFill(['position' => $position])->save();
            }

            Ad::query()->whereKey($entry->ad_id)->update(['queue_rank' => $position]);
        }

        $kept = $entries->pluck('ad_id')->all();

        Ad::query()
            ->where('category_id', $categoryId)
            ->when($kept !== [], fn (Builder $query) => $query->whereNotIn('id', $kept))
            ->update(['queue_rank' => null]);
    }

    public function headFor(int $categoryId): ?AdQueueEntry
    {
        return AdQueueEntry::query()->where('category_id', $categoryId)->ordered()->first();
    }

    public function entriesFor(int $categoryId): Collection
    {
        return AdQueueEntry::query()
            ->where('category_id', $categoryId)
            ->ordered()
            ->with(['ad.approvedContent'])
            ->get();
    }
}
