<?php

namespace App\Modules\Ads\Repositories\Eloquent;

use App\Modules\Ads\Domain\Enums\AdStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Repositories\Contracts\AdRepository;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentAdRepository implements AdRepository
{
    public function visible(): Builder
    {
        return Ad::query()->visible();
    }

    public function findVisibleByAddress(string $address): Ad
    {
        // The id in front of the slug is the identity; a changed slug still
        // lands on the ad.
        $id = (int) strtok($address, '-');

        return $this->visible()
            ->with(['category', 'location', 'approvedContent'])
            ->findOrFail($id);
    }

    public function paginateOwned(int $userId, int $perPage = 20): LengthAwarePaginator
    {
        return Ad::query()
            ->ownedBy($userId)
            ->with(['category', 'location', 'approvedContent', 'pendingContent'])
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function ownedWithContent(int $userId): Collection
    {
        return Ad::query()
            ->ownedBy($userId)
            ->with(['approvedContent', 'pendingContent', 'category'])
            ->latest()
            ->get();
    }

    public function findOrFail(int|string $id): Ad
    {
        return Ad::query()->findOrFail($id);
    }

    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Ad::query()->with(['user', 'category', 'location', 'approvedContent', 'pendingContent']);

        if (! empty($filters['pending_edits'])) {
            // The queue also carries ads whose owner sent an edit: the live ad
            // stays up while the new version waits here.
            $query->whereHas('pendingContent');
        } elseif (($filters['status'] ?? null) === 'all') {
            // No status filter: every ad, whatever its state.
        } elseif (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        } else {
            $query->where('status', AdStatus::Pending);
        }

        if (! empty($filters['category_ids'])) {
            $query->whereIn('category_id', $filters['category_ids']);
        }

        if (isset($filters['q']) && $filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';

            $query->whereHas('contents', fn ($content) => $content
                ->where('title->ar', 'like', $term)
                ->orWhere('title->en', 'like', $term));
        }

        return $query->orderBy('id')->paginate($perPage);
    }

    public function create(array $attributes): Ad
    {
        return Ad::create($attributes);
    }

    public function dueToExpire(): Collection
    {
        return Ad::query()
            ->where('status', AdStatus::Live)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();
    }

    public function deletedBefore(DateTimeInterface $moment): Collection
    {
        return Ad::onlyTrashed()->where('deleted_at', '<=', $moment)->get();
    }
}
