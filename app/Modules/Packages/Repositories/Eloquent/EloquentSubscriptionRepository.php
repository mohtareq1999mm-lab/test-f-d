<?php

namespace App\Modules\Packages\Repositories\Eloquent;

use App\Modules\Core\Models\User;
use App\Modules\Packages\Domain\Enums\SubscriptionStatus;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Packages\Repositories\Contracts\SubscriptionRepository;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentSubscriptionRepository implements SubscriptionRepository
{
    public function dueToExpire(?CarbonInterface $at = null): Collection
    {
        return Subscription::query()
            ->where('status', SubscriptionStatus::Active)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $at ?? now())
            ->get();
    }

    public function usableFor(User $user): Collection
    {
        return Subscription::query()
            ->forUser($user->getKey())
            ->whereIn('status', [SubscriptionStatus::Approved, SubscriptionStatus::Active])
            // A gift the Admin dated in the future is not spendable yet.
            ->where(fn ($query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->with(['package.slots', 'package.categories'])
            ->orderBy('id')
            ->get();
    }

    public function forUser(User $user): Collection
    {
        return Subscription::query()
            ->forUser($user->getKey())
            ->with('package')
            ->orderByDesc('id')
            ->get();
    }

    public function remindable(): Collection
    {
        return Subscription::query()
            ->whereNotNull('ends_at')
            ->whereIn('status', [SubscriptionStatus::Active, SubscriptionStatus::Ended])
            ->with(['package', 'user'])
            ->get();
    }

    public function findForUserOrFail(User $user, int|string $id): Subscription
    {
        return Subscription::query()->forUser($user->getKey())->findOrFail($id);
    }

    public function paginateForAdmin(?int $userId, int $perPage = 20): LengthAwarePaginator
    {
        return Subscription::query()
            ->with('package')
            ->when($userId, fn ($query, $id) => $query->forUser((int) $id))
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function create(array $attributes): Subscription
    {
        return Subscription::create($attributes);
    }
}
