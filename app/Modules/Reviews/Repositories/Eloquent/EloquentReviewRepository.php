<?php

namespace App\Modules\Reviews\Repositories\Eloquent;

use App\Modules\Ads\Models\AdContactEvent;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use App\Modules\Reviews\Models\Review;
use App\Modules\Reviews\Repositories\Contracts\ReviewRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentReviewRepository implements ReviewRepository
{
    public function create(array $attributes): Review
    {
        return Review::create($attributes);
    }

    public function exists(int|string $adId, int|string $userId): bool
    {
        return Review::query()
            ->where('ad_id', $adId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function hasContacted(int|string $adId, int|string $userId): bool
    {
        return AdContactEvent::query()
            ->where('ad_id', $adId)
            ->where('user_id', $userId)
            ->exists();
    }

    public function approvedForAd(int|string $adId, int $perPage): LengthAwarePaginator
    {
        return Review::query()
            ->with('user')
            ->where('ad_id', $adId)
            ->where('status', 'approved')
            ->latest()
            ->paginate($perPage);
    }

    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator
    {
        return Review::query()
            ->with('user')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['ad_id'] ?? null, fn ($q, $adId) => $q->where('ad_id', $adId))
            ->latest()
            ->paginate($perPage);
    }

    public function pendingByIds(array $ids): Collection
    {
        return Review::query()->whereIn('id', $ids)->where('status', ReviewStatus::Pending)->get();
    }
}
