<?php

namespace App\Modules\Reviews\Repositories\Contracts;

use App\Modules\Reviews\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ReviewRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Review;

    public function exists(int|string $adId, int|string $userId): bool;

    /**
     * Whether the user has contacted the advertiser through the ad.
     */
    public function hasContacted(int|string $adId, int|string $userId): bool;

    /**
     * @return LengthAwarePaginator<int, Review>
     */
    public function approvedForAd(int|string $adId, int $perPage): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Review>
     */
    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, Review>
     */
    public function pendingByIds(array $ids): Collection;
}
