<?php

namespace App\Modules\Reviews\Repositories\Contracts;

use App\Modules\Reviews\Models\Report;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReportRepository
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Report;

    public function hasOpen(int|string $adId, int|string $userId): bool;

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Report>
     */
    public function paginateForAdmin(array $filters, int $perPage): LengthAwarePaginator;
}
