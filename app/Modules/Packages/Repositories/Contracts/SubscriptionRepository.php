<?php

namespace App\Modules\Packages\Repositories\Contracts;

use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * The subscription reads: what is running out, what a new paid ad may spend,
 * what an account owns, what the reminder job looks at, and the Admin's list.
 */
interface SubscriptionRepository
{
    /**
     * Running subscriptions whose period is over.
     *
     * @return Collection<int, Subscription>
     */
    public function dueToExpire(?CarbonInterface $at = null): Collection;

    /**
     * Approved or active subscriptions that have started, with the package
     * they carry. Whether one still has ads left and unlocks a category is a
     * decision the caller makes.
     *
     * @return Collection<int, Subscription>
     */
    public function usableFor(User $user): Collection;

    /**
     * @return Collection<int, Subscription>
     */
    public function forUser(User $user): Collection;

    /**
     * Subscriptions with an end date, for the reminder job.
     *
     * @return Collection<int, Subscription>
     */
    public function remindable(): Collection;

    /**
     * One of this account's subscriptions, by id. A subscription of someone
     * else is not found, not forbidden.
     */
    public function findForUserOrFail(User $user, int|string $id): Subscription;

    public function paginateForAdmin(?int $userId, int $perPage = 20): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Subscription;
}
