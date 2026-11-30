<?php

namespace App\Modules\Core\Repositories\Eloquent;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Repositories\Contracts\AuditLogRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;

class EloquentAuditLogRepository implements AuditLogRepository
{
    public function create(array $attributes): AuditLog
    {
        return AuditLog::create($attributes);
    }

    public function paginateFiltered(array $filters, int $perPage): LengthAwarePaginator
    {
        return AuditLog::query()
            ->when($filters['action'] ?? null, fn ($query, $action) => $query->where('action', $action))
            ->when($filters['actor_id'] ?? null, fn ($query, $actor) => $query->where('actor_id', $actor))
            ->when($filters['target_type'] ?? null, fn ($query, $type) => $query->where('target_type', $type))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', Carbon::parse($from)))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', Carbon::parse($to)))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }
}
