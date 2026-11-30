<?php

namespace App\Modules\Coupons\Repositories\Contracts;

use App\Modules\Coupons\Models\Partner;
use Illuminate\Database\Eloquent\Collection;

/**
 * The partner list the Admin filters: each partner with how many batches it
 * has, narrowed by whether it is active.
 */
interface PartnerRepository
{
    /**
     * @return Collection<int, Partner>
     */
    public function index(?bool $isActive = null): Collection;
}
