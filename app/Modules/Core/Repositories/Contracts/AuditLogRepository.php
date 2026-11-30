<?php

namespace App\Modules\Core\Repositories\Contracts;

use App\Modules\Core\Models\AuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface AuditLogRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): AuditLog;

    /**
     * @param  array{action?: mixed, actor_id?: mixed, target_type?: mixed, from?: mixed, to?: mixed}  $filters
     * @return LengthAwarePaginator<int, AuditLog>
     */
    public function paginateFiltered(array $filters, int $perPage): LengthAwarePaginator;
}
