<?php

namespace App\Modules\Payments\Repositories\Eloquent;

use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentPaymentRequestRepository implements PaymentRequestRepository
{
    public function forUser(int $userId): Collection
    {
        return PaymentRequest::query()
            ->forUser($userId)
            ->with(['paymentMethod', 'invoice'])
            ->orderByDesc('id')
            ->get();
    }

    public function recentForUser(int $userId, int $limit = 5): Collection
    {
        return PaymentRequest::query()
            ->where('user_id', $userId)
            ->latest()
            ->limit($limit)
            ->get();
    }

    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $status = $filters['status'] ?? PaymentRequestStatus::Pending->value;

        return PaymentRequest::query()
            ->with(['user', 'paymentMethod', 'invoice'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($filters['package_id'] ?? null, fn ($query, $id) => $query->where('package_id', $id))
            ->when($filters['payment_method_id'] ?? null, fn ($query, $id) => $query->where('payment_method_id', $id))
            ->when($filters['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', $to))
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function hasPending(int $userId, int $packageId): bool
    {
        return PaymentRequest::query()
            ->forUser($userId)
            ->where('package_id', $packageId)
            ->pending()
            ->lockForUpdate()
            ->exists();
    }

    public function lock(PaymentRequest $request): PaymentRequest
    {
        return PaymentRequest::query()->lockForUpdate()->findOrFail($request->getKey());
    }

    public function create(array $attributes): PaymentRequest
    {
        return PaymentRequest::create($attributes);
    }
}
