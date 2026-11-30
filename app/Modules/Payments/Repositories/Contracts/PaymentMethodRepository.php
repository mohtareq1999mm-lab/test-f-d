<?php

namespace App\Modules\Payments\Repositories\Contracts;

use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Collection;

/**
 * The payment methods as a list: all of them for the Admin, the enabled ones in
 * the Admin's order for the user who is about to pay.
 */
interface PaymentMethodRepository
{
    /**
     * @return Collection<int, PaymentMethod>
     */
    public function ordered(): Collection;

    /**
     * @return Collection<int, PaymentMethod>
     */
    public function enabled(): Collection;
}
