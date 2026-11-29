<?php

namespace App\Modules\Payments\Repositories\Eloquent;

use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Repositories\Contracts\InvoiceRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentInvoiceRepository implements InvoiceRepository
{
    public function forUser(int $userId): Collection
    {
        return Invoice::query()
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();
    }

    public function create(array $attributes): Invoice
    {
        return Invoice::create($attributes);
    }
}
