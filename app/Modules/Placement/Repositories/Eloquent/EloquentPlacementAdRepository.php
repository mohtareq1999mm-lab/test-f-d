<?php

namespace App\Modules\Placement\Repositories\Eloquent;

use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Placement\Repositories\Contracts\PlacementAdRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentPlacementAdRepository implements PlacementAdRepository
{
    public function homeCandidates(): Builder
    {
        return Ad::query()
            ->visible()
            ->whereNotNull('subscription_id')
            ->where('funding_source', AdFunding::Package)
            ->whereHas('subscription', fn (Builder $query) => $query->where('status', SubscriptionStatus::Active))
            ->whereHas('subscription.package', fn (Builder $query) => $query->where('home_ads_count', '>', 0));
    }

    public function homeAds(): Collection
    {
        return $this->homeCandidates()
            ->with(['approvedContent', 'subscription.package'])
            ->orderByDesc('published_at')
            ->get();
    }

    public function relatedCandidates(int $categoryId): array
    {
        return Ad::query()
            ->visible()
            ->where('category_id', $categoryId)
            ->where('funding_source', AdFunding::Package)
            ->whereHas('subscription', fn (Builder $query) => $query->where('status', SubscriptionStatus::Active))
            ->whereHas('subscription.package', fn (Builder $query) => $query->where('related_ads', true))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function visibleWithContent(array $adIds): Collection
    {
        return Ad::query()
            ->visible()
            ->with(['category', 'location', 'approvedContent'])
            ->whereIn('id', $adIds)
            ->get();
    }

    public function isVisible(int $adId): bool
    {
        return Ad::query()->visible()->whereKey($adId)->exists();
    }
}
