<?php

namespace App\Modules\Payments\Repositories\Eloquent;

use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Repositories\Contracts\PaymentMethodRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPaymentMethodRepository implements PaymentMethodRepository
{
    public function ordered(): Collection
    {
        return PaymentMethod::query()->orderBy('position')->get();
    }

    public function enabled(): Collection
    {
        return PaymentMethod::query()->enabled()->orderBy('position')->get();
    }
}
