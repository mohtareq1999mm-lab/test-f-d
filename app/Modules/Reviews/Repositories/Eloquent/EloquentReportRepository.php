<?php

namespace App\Modules\Reviews\Repositories\Eloquent;

use App\Modules\Reviews\Domain\Enums\ReportStatus;
use App\Modules\Reviews\Models\Report;
use App\Modules\Reviews\Repositories\Contracts\ReportRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentReportRepository implements ReportRepository
{
    public function create(array $attributes): Report
    {
        return Report::create($attributes);
    }

    public function hasOpen(int|string $adId, int|string $userId): bool
    {
        return Report::query()
            ->where('ad_id', $adId)
            ->where('user_id', $userId)
            ->where('status', ReportStatus::Open)
            ->exists();
    }

    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator
    {
        return Report::query()
            ->with(['reason', 'ad'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['ad_id'] ?? null, fn ($q, $adId) => $q->where('ad_id', $adId))
            ->latest()
            ->paginate($perPage);
    }
}
