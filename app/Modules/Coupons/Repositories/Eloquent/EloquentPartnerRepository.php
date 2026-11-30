<?php

namespace App\Modules\Coupons\Repositories\Eloquent;

use App\Modules\Coupons\Models\Partner;
use App\Modules\Coupons\Repositories\Contracts\PartnerRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPartnerRepository implements PartnerRepository
{
    public function index(?bool $isActive = null): Collection
    {
        return Partner::query()
            ->withCount('batches')
            ->when($isActive !== null, fn ($query) => $query->where('is_active', $isActive))
            ->orderBy('id')
            ->get();
    }
}
