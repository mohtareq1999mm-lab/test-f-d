<?php

namespace App\Modules\Payments\Repositories\Contracts;

use App\Modules\Payments\Models\PaymentRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

/**
 * The payment request reads: what an advertiser sent, what the Admin's queue
 * shows, whether a second request is already waiting for the same package, and
 * the row lock a decision takes.
 */
interface PaymentRequestRepository
{
    /**
     * @return Collection<int, PaymentRequest>
     */
    public function forUser(int $userId): Collection;

    /**
     * The newest requests of one advertiser, for the dashboard summary.
     *
     * @return Collection<int, PaymentRequest>
     */
    public function recentForUser(int $userId, int $limit = 5): Collection;

    /**
     * @param  array{status?: string, package_id?: int, payment_method_id?: int, user_id?: int, from?: string, to?: string}  $filters
     */
    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator;

    /**
     * A request for the same package that is still waiting, locked so two
     * submissions cannot both pass.
     */
    public function hasPending(int $userId, int $packageId): bool;

    /**
     * The stored row, locked for the decision that follows.
     */
    public function lock(PaymentRequest $request): PaymentRequest;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): PaymentRequest;
}
