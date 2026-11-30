<?php

namespace App\Modules\Payments\Repositories\Contracts;

use App\Modules\Payments\Models\Invoice;
use Illuminate\Database\Eloquent\Collection;

/**
 * The invoice reads: what an advertiser may download, and the row an issued
 * invoice is written to.
 */
interface InvoiceRepository
{
    /**
     * @return Collection<int, Invoice>
     */
    public function forUser(int $userId): Collection;

    /**
     * The newest invoices of one advertiser, for the dashboard summary.
     *
     * @return Collection<int, Invoice>
     */
    public function recentForUser(int $userId, int $limit = 5): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Invoice;
}
