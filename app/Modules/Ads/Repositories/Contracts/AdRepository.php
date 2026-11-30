<?php

namespace App\Modules\Ads\Repositories\Contracts;

use App\Modules\Ads\Models\Ad;
use DateTimeInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * The queries that decide which ads exist for a caller: what a visitor may
 * see, what an owner may list, what the review queue shows, and the two sweeps
 * that expire and purge.
 *
 * Anything that is not one of those reads the model directly.
 */
interface AdRepository
{
    /**
     * Live and not expired. Other modules build their own lists on top of this
     * so the definition of "a visitor may see it" lives in one place.
     */
    public function visible(): Builder;

    /**
     * The ad behind a public address (id, optionally followed by the slug).
     * A missing, expired or suspended ad is a 404, not an empty result.
     */
    public function findVisibleByAddress(string $address): Ad;

    public function paginateOwned(int $userId, int $perPage = 20): LengthAwarePaginator;

    /**
     * The ad behind an id, whatever its state: for the Admin screens that act
     * on an ad before it is live.
     */
    public function findOrFail(int|string $id): Ad;

    /**
     * Every ad an owner has, newest first, with the versions the dashboard
     * reads. Not paginated: the dashboard shows them all.
     *
     * @return Collection<int, Ad>
     */
    public function ownedWithContent(int $userId): Collection;

    /**
     * @param  array{status?: string, pending_edits?: bool, category_ids?: array<int, int>, q?: string}  $filters
     */
    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Ad;

    /**
     * Ads whose time is up but whose status still says live.
     *
     * @return Collection<int, Ad>
     */
    public function dueToExpire(): Collection;

    /**
     * Deleted ads old enough to be removed for good.
     *
     * @return Collection<int, Ad>
     */
    public function deletedBefore(DateTimeInterface $moment): Collection;
}
