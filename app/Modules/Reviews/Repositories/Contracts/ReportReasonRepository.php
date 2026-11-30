<?php

namespace App\Modules\Reviews\Repositories\Contracts;

use App\Modules\Reviews\Models\ReportReason;
use Illuminate\Database\Eloquent\Collection;

interface ReportReasonRepository
{
    /**
     * @return Collection<int, ReportReason>
     */
    public function ordered(): Collection;

    /**
     * @return Collection<int, ReportReason>
     */
    public function activeOrdered(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ReportReason;
}
