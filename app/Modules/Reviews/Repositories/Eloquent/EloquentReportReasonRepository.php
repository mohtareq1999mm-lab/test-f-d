<?php

namespace App\Modules\Reviews\Repositories\Eloquent;

use App\Modules\Reviews\Models\ReportReason;
use App\Modules\Reviews\Repositories\Contracts\ReportReasonRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentReportReasonRepository implements ReportReasonRepository
{
    public function ordered(): Collection
    {
        return ReportReason::query()->orderBy('position')->orderBy('id')->get();
    }

    public function activeOrdered(): Collection
    {
        return ReportReason::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get();
    }

    public function create(array $attributes): ReportReason
    {
        return ReportReason::create($attributes);
    }
}
